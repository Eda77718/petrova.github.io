import { readdir, stat } from "node:fs/promises";
import { extname, join } from "node:path";
import sharp from "sharp";

const roots = ["assets/img/listings", "assets/img/breeds", "assets/img"];
const sourceExtensions = new Set([".png", ".jpg", ".jpeg"]);
const minBytes = 1024 * 1024;
const maxWidth = 1600;

async function walk(dir) {
  const rows = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name).replaceAll("\\", "/");
    if (entry.isDirectory()) rows.push(...await walk(path));
    else if (sourceExtensions.has(extname(entry.name).toLowerCase())) rows.push(path);
  }
  return rows;
}

const files = [];
for (const root of roots) {
  try {
    files.push(...await walk(root));
  } catch {
    // klasör yoksa atla
  }
}

let built = 0;
let skipped = 0;
for (const source of files) {
  const size = (await stat(source)).size;
  if (size < minBytes) {
    skipped++;
    continue;
  }

  const webp = source.replace(/\.(png|jpe?g)$/i, ".webp");
  const sourceStat = await stat(source);
  const webpStat = await stat(webp).catch(() => null);
  if (webpStat && webpStat.mtimeMs >= sourceStat.mtimeMs) continue;

  await sharp(source)
    .rotate()
    .resize({ width: maxWidth, fit: "inside", withoutEnlargement: true })
    .webp({ quality: 82, effort: 6 })
    .toFile(webp);
  built++;
}

console.log(`1 MB üzeri kaynak: ${files.length - skipped} dosya tarandı, ${skipped} küçük dosya atlandı, ${built} WebP üretildi.`);
