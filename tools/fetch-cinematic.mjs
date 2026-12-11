// Downloads the full-quality CC0 source assets used by the Blender (Cycles) cinematic renders.
// Everything goes to tools/.cache/cinematic (not shipped with the website).
//   node tools/fetch-cinematic.mjs
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const OUT = path.join(ROOT, 'tools/.cache/cinematic');
const API = 'https://api.polyhaven.com/files/';
const UA = { headers: { 'User-Agent': 'baaz-3d-asset-fetch' } };

const TEXTURES = {   // id -> resolution (all maps: diff, nor_gl, rough, disp where available)
  clean_asphalt: '4k', asphalt_02: '4k', asphalt_01: '2k', tarred_gravel: '2k', concrete_floor_02: '2k', leafy_grass: '2k', forest_ground_04: '2k',
  forest_leaves_02: '2k', brown_mud_leaves_01: '2k', box_profile_metal_sheet: '2k', painted_metal_shutter: '2k', gravel_road: '2k',
  brushed_concrete_03: '2k', concrete_wall_008: '2k',   // step 2: yard concrete, plinth + cabin walls
  blue_metal_plate: '2k', rusty_painted_metal: '2k', rust_coarse_01: '2k', metal_plate: '2k', brown_mud_dry: '2k',   // step 3: truck wear
};
const MODELS = ['grass_medium_01', 'grass_medium_02', 'grass_bermuda_01', 'fern_02', 'weed_plant_02', 'nettle_plant',
  'jacaranda_tree', 'island_tree_01', 'island_tree_02', 'tree_small_02', 'searsia_lucida', 'searsia_burchellii', 'shrub_04'];
const HDRI = 'evening_road_01_puresky';

const md5 = (b) => crypto.createHash('md5').update(b).digest('hex');
async function dl(url, dest, sum) {
  if (fs.existsSync(dest) && (!sum || md5(fs.readFileSync(dest)) === sum)) return 'cached';
  fs.mkdirSync(path.dirname(dest), { recursive: true });
  const r = await fetch(url, UA); if (!r.ok) throw new Error(`${r.status} ${url}`);
  const b = Buffer.from(await r.arrayBuffer());
  if (sum && md5(b) !== sum) throw new Error('md5 mismatch ' + url);
  fs.writeFileSync(dest, b); return `${(b.length / 1e6).toFixed(1)} MB`;
}
const files = async (id) => { const r = await fetch(API + id, UA); if (!r.ok) throw new Error(`${r.status} ${id}`); return r.json(); };

for (const [id, res] of Object.entries(TEXTURES)) {
  const f = await files(id);
  for (const [map, short] of [['Diffuse', 'diff'], ['nor_gl', 'nor'], ['Rough', 'rough'], ['Displacement', 'disp']]) {
    const e = f[map]?.[res]?.jpg ?? f[map]?.[res]?.png; if (!e) continue;
    console.log(id, short, await dl(e.url, path.join(OUT, 'textures', id, `${short}.${e.url.split('.').pop()}`), e.md5));
  }
}
for (const id of MODELS) {
  const g = (await files(id)).gltf['1k'].gltf;
  const dir = path.join(OUT, 'models', id);
  console.log(id, await dl(g.url, path.join(dir, `${id}.gltf`), g.md5));
  for (const [rel, inc] of Object.entries(g.include)) await dl(inc.url, path.join(dir, rel), inc.md5);
}
{
  const h = await files(HDRI);
  console.log('hdri 8k', await dl(h.hdri['8k'].hdr.url, path.join(OUT, `${HDRI}_8k.hdr`), h.hdri['8k'].hdr.md5));
}
console.log('done');
