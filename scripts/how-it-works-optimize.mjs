// Converts the phone screenshots used by /kako-radi to WebP (360 px wide, as captured) into
// platform/public/brand/how-it-works/. Usage (from the repo root, needs `npm i sharp`):
//   node scripts/how-it-works-optimize.mjs
// Edit SOURCES to add or replace a screenshot (optional `crop`: keep only the top N px of a long page);
// see docs/HOW-IT-WORKS.md.
import sharp from 'sharp';
import { mkdirSync } from 'node:fs';

const SRC = 'marketing/screenshots/';
const OUT = 'platform/public/brand/how-it-works/';
const SOURCES = {
    'student-directory': { file: 'ekran-public-skole-360-svijetlo.png', crop: 1010 },
    'student-learning': { file: 'ekran-student-student-ucenje-360-svijetlo.png' },
    'student-tests': { file: 'ekran-student-student-testovi-360-svijetlo.png', crop: 1000 },
    'student-simulator': { file: 'ekran-student-student-simulator-360-svijetlo.png', crop: 1000 },
    'student-booking': { file: 'ekran-student-student-zakazivanje-360-svijetlo.png' },
    'school-candidates': { file: 'ekran-practice-practice-students-360-svijetlo.png' },
    'school-series': { file: 'ekran-practice-practice-serije-termina-360-svijetlo.png' },
};

mkdirSync(OUT, { recursive: true });
for (const [name, { file, crop }] of Object.entries(SOURCES)) {
    let img = sharp(SRC + file);
    if (crop) { img = img.extract({ left: 0, top: 0, width: 360, height: crop }); }
    const info = await img.webp({ quality: 82 }).toFile(`${OUT}${name}-360.webp`);
    console.log(`${name}-360.webp ${info.width}x${info.height} ${info.size}B`);
}
