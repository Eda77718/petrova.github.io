import { readdir, stat } from "node:fs/promises";
import { extname, join } from "node:path";
import { spawn } from "node:child_process";
import { fileURLToPath } from "node:url";

const root = "assets/img/listings";
const allowed = new Set([".jpg", ".jpeg", ".png", ".webp"]);
const script = fileURLToPath(new URL("./process-listing-image.mjs", import.meta.url));

async function walk(dir) {
  const rows = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const path = join(dir, entry.name).replaceAll("\\", "/");
    if (entry.isDirectory()) rows.push(...await walk(path));
    else if (allowed.has(extname(entry.name).toLowerCase())) rows.push(path);
  }
  return rows;
}

function processOne(path) {
  return new Promise((resolve, reject) => {
    const child = spawn(process.execPath, [script, path], { stdio: "pipe" });
    child.on("error", reject);
    child.on("close", (code) => (code === 0 ? resolve() : reject(new Error(`${path} failed (${code})`))));
  });
}

let files = [];
try {
  files = await walk(root);
} catch {
  console.log(`Klasör bulunamadı: ${root}`);
  process.exit(0);
}

let done = 0;
for (const path of files) {
  try {
    await processOne(path);
    done++;
  } catch (error) {
    console.error(error.message);
  }
}

console.log(`İşlendi: ${done} / ${files.length} dosya.`);
