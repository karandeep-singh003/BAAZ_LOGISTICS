// Downloads the CC0 (public domain) source assets from Poly Haven.
//   node tools/fetch-assets.mjs
// - textures + HDRI used directly by the website  -> public/assets/...
// - tree / shrub models used only by Blender to render tree sprites -> tools/.cache/models/...
// Every file is checked against Poly Haven's md5 so a broken download is re-fetched.

import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const API = 'https://api.polyhaven.com/files/';

// texture id -> { res, maps } ; map keys are Poly Haven names
const TEXTURES = {
  clean_asphalt: { res: '2k', maps: ['Diffuse', 'nor_gl'] },
  asphalt_02: { res: '1k', maps: ['Diffuse', 'nor_gl', 'Rough'] },
  concrete_floor_02: { res: '2k', maps: ['Diffuse', 'nor_gl', 'Rough'] },
  leafy_grass: { res: '1k', maps: ['Diffuse', 'nor_gl'] },
  forest_ground_04: { res: '1k', maps: ['Diffuse', 'nor_gl'] },
  box_profile_metal_sheet: { res: '1k', maps: ['nor_gl', 'Rough'] },
  painted_metal_shutter: { res: '1k', maps: ['nor_gl', 'Rough'] },
};
const HDRI = 'evening_road_01_puresky';
const MODELS = ['jacaranda_tree', 'island_tree_01', 'island_tree_02', 'tree_small_02', 'searsia_lucida', 'searsia_burchellii'];

async function getJson(url) {
  const r = await fetch(url, { headers: { 'User-Agent': 'baaz-3d-asset-fetch' } });
  if (!r.ok) throw new Error(`${r.status} ${url}`);
  return r.json();
}
async function download(url, dest, md5) {
  if (fs.existsSync(dest) && md5) {
    const have = crypto.createHash('md5').update(fs.readFileSync(dest)).digest('hex');
    if (have === md5) return 'cached';
  }
  fs.mkdirSync(path.dirname(dest), { recursive: true });
  const r = await fetch(url, { headers: { 'User-Agent': 'baaz-3d-asset-fetch' } });
  if (!r.ok) throw new Error(`${r.status} ${url}`);
  const buf = Buffer.from(await r.arrayBuffer());
  if (md5 && crypto.createHash('md5').update(buf).digest('hex') !== md5) throw new Error(`md5 mismatch ${url}`);
  fs.writeFileSync(dest, buf);
  return `${(buf.length / 1e6).toFixed(1)} MB`;
}

const credits = [];
for (const [id, { res, maps }] of Object.entries(TEXTURES)) {
  const f = await getJson(API + id);
  for (const m of maps) {
    const file = f[m][res].jpg;
    const short = { Diffuse: 'diff', nor_gl: 'nor', Rough: 'rough' }[m];
    console.log(id, m, await download(file.url, path.join(ROOT, 'public/assets/textures', id, `${short}.jpg`), file.md5));
  }
  credits.push(`texture ${id} - https://polyhaven.com/a/${id}`);
}
{
  const f = await getJson(API + HDRI);
  console.log('hdri 1k', await download(f.hdri['1k'].hdr.url, path.join(ROOT, 'tools/.cache', `${HDRI}_1k.hdr`), f.hdri['1k'].hdr.md5));
  console.log('hdri tonemapped', await download(f.tonemapped.url, path.join(ROOT, 'tools/.cache', `${HDRI}_tonemapped.jpg`), f.tonemapped.md5));
  credits.push(`hdri ${HDRI} - https://polyhaven.com/a/${HDRI}`);
}
for (const id of MODELS) {
  const f = await getJson(API + id);
  const g = f.gltf['1k'].gltf;
  const dir = path.join(ROOT, 'tools/.cache/models', id);
  console.log(id, 'gltf', await download(g.url, path.join(dir, `${id}.gltf`), g.md5));
  for (const [rel, inc] of Object.entries(g.include)) await download(inc.url, path.join(dir, rel), inc.md5);
  credits.push(`model ${id} (rendered into tree sprites) - https://polyhaven.com/a/${id}`);
}
fs.writeFileSync(path.join(ROOT, 'public/assets/CREDITS.txt'),
  'Third-party assets used in this website. All are CC0 (public domain) from Poly Haven - https://polyhaven.com/license\n\n' + credits.join('\n') + '\n');
console.log('done - now run: blender -b --factory-startup --python tools/blender/optimize_textures.py');
