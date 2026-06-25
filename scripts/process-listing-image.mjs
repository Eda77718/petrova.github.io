import { rename, stat, unlink } from "node:fs/promises";
import sharp from "sharp";

const targetPath = process.argv[2];
if (!targetPath) {
  console.error("Usage: node scripts/process-listing-image.mjs <image-path>");
  process.exit(1);
}

const width = 1200;
const height = 900;

try {
  await stat(targetPath);
} catch {
  console.error(`File not found: ${targetPath}`);
  process.exit(1);
}

const extension = targetPath.split(".").pop()?.toLowerCase() ?? "";
const tempPath = `${targetPath}.processing`;
const pipeline = sharp(targetPath)
  .rotate()
  .resize(width, height, { fit: "cover", position: "centre" });

if (extension === "png") {
  await pipeline.png({ compressionLevel: 9, palette: true, effort: 10 }).toFile(tempPath);
} else if (extension === "webp") {
  await pipeline.webp({ quality: 82, effort: 6 }).toFile(tempPath);
} else {
  await pipeline.jpeg({ quality: 85, mozjpeg: true }).toFile(tempPath);
}

await rename(tempPath, targetPath);

const webpPath = targetPath.replace(/\.(png|jpe?g)$/i, ".webp");
if (/\.(png|jpe?g)$/i.test(targetPath)) {
  const webpTemp = `${webpPath}.processing`;
  try {
    await sharp(targetPath).webp({ quality: 82, effort: 6 }).toFile(webpTemp);
    await rename(webpTemp, webpPath);
  } catch (error) {
    await unlink(webpTemp).catch(() => {});
    throw error;
  }
}
