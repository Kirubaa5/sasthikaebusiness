import sharp from 'sharp';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import path from 'node:path';
const root = path.resolve(import.meta.dirname, '..');
const source = path.join(root, 'assets');
const output = path.join(root, 'public', 'media');
await mkdir(output, { recursive: true });
const assets = [
 ['WhatsApp Image 2026-11-29 at 12.06.23 PM.jpeg', 'logo', {left:70,top:280,width:1165,height:675}],
 ['WhatsApp Image 2026-11-29 at 12.06.20 PM.jpeg', 'mixed-seeds'],
 ['WhatsApp Image 2026-11-29 at 12.06.24 PM (1).jpeg', 'red-millet'],
 ['WhatsApp Image 2026-11-29 at 12.06.24 PM (2).jpeg', 'canary-seed'],
 ['WhatsApp Image 2026-11-29 at 12.06.25 PM.jpeg', 'niger-seed'],
];
const manifest = [];
for (const [filename, name, crop] of assets) {
 const bytes = await readFile(path.join(source, filename));
 let image = sharp(bytes).rotate();
 if (crop) image = image.extract(crop);
 await image.resize({ width: name === 'logo' ? 420 : 900, withoutEnlargement:true }).webp({ quality:86 }).toFile(path.join(output, `${name}.webp`));
 manifest.push({ source:filename, sha256:createHash('sha256').update(bytes).digest('hex'), derivative:`media/${name}.webp`, crop:crop ?? null });
}
await writeFile(path.join(root,'docs','asset-derivatives.json'),JSON.stringify(manifest,null,2)+'\n');
console.log('Prepared five WebP derivatives; originals unchanged.');
