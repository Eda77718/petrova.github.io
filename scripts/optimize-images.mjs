import { readdir, rename, stat, unlink } from "node:fs/promises";
import { extname, join } from "node:path";
import sharp from "sharp";

const roots = [
  "assets/img",
  "assets"
];
const allowed = new Set([".png", ".jpg", ".jpeg", ".webp"]);
const skip = new Set(["assets/img/no-image.png"]);
const seen = new Set();
const maxWidth = 1600;
const maxHeight = 1600;

async function walk(dir) {
  const rows = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name).replaceAll("\\", "/");
    if (entry.isDirectory()) rows.push(...await walk(path));
    else if (allowed.has(extname(entry.name).toLowerCase()) && !skip.has(path)) rows.push(path);
  }
  return rows;
}

async function optimize(path) {
  if (seen.has(path)) return null;
  seen.add(path);
  const before = (await stat(path)).size;
  const extension = extname(path).toLowerCase();
  const image = sharp(path).rotate().resize({ width: maxWidth, height: maxHeight, fit: "inside", withoutEnlargement: true });
  const temp = `${path}.opt-${Date.now()}`;

  if (extension === ".png") await image.png({ compressionLevel: 9, palette: true, effort: 10 }).toFile(temp);
  else if (extension === ".webp") await image.webp({ quality: 82, effort: 6 }).toFile(temp);
  else await image.jpeg({ quality: 84, mozjpeg: true }).toFile(temp);

  const after = (await stat(temp)).size;
  if (after >= before) {
    await unlink(temp);
    return { path, before, after: before, saved: 0 };
  }

  await rename(temp, path);
  return { path, before, after, saved: before - after };
}

const files = [];
for (const root of roots) files.push(...await walk(root));
const results = (await Promise.all(files.map(optimize))).filter(Boolean);
const totalBefore = results.reduce((sum, row) => sum + row.before, 0);
const totalAfter = results.reduce((sum, row) => sum + row.after, 0);
const changed = results.filter((row) => row.saved > 0);

console.log(`Scanned ${results.length} images; optimized ${changed.length}.`);
console.log(`Before ${(totalBefore / 1048576).toFixed(2)} MB; after ${(totalAfter / 1048576).toFixed(2)} MB; saved ${((totalBefore - totalAfter) / 1048576).toFixed(2)} MB.`);
for (const row of changed.sort((a, b) => b.saved - a.saved).slice(0, 12)) {
  console.log(`${row.path}: saved ${(row.saved / 1048576).toFixed(2)} MB`);
}
