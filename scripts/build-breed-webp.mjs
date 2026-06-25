import { readdir, stat } from "node:fs/promises";
import { extname, join } from "node:path";
import sharp from "sharp";

const breedDir = "assets/img/breeds";
const sourceExtensions = new Set([".png", ".jpg", ".jpeg"]);
const cardWidth = 720;

const entries = await readdir(breedDir, { withFileTypes: true });
const sources = entries
  .filter((entry) => entry.isFile() && sourceExtensions.has(extname(entry.name).toLowerCase()))
  .map((entry) => join(breedDir, entry.name).replaceAll("\\", "/"));

let built = 0;
for (const source of sources) {
  const webp = source.replace(/\.(png|jpe?g)$/i, ".webp");
  const sourceStat = await stat(source);
  const webpStat = await stat(webp).catch(() => null);
  if (webpStat && webpStat.mtimeMs >= sourceStat.mtimeMs) continue;

  await sharp(source)
    .rotate()
    .resize({ width: cardWidth, fit: "inside", withoutEnlargement: true })
    .webp({ quality: 82, effort: 6 })
    .toFile(webp);
  built++;
}

console.log(`Breed WebP cards ready: built ${built}, available ${sources.length}.`);
