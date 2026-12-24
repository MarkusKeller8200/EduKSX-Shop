// Icon von EduKSX-Shop aus @eduksx/ui übernehmen – dieses Repo hält keine eigenen
// Kopien (KONZEPT-MARKE §6 in EduKSX-UI). Erzeugt die Dateien mit festen Pfaden (Favicon); sie stehen in
// .gitignore. Aufruf: node scripts/eduksx-icons.mjs (läuft vor «build» und «dev»). Vorbild: EduKSX-Glossary.
import { copyFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const icons = resolve(root, 'node_modules/@eduksx/ui/icons');

// Kachel dunkel: auf hellen und dunklen Tab-Leisten gut sichtbar (wie Glossary)
const dateien = [
    ['ico/eduksx-shop.ico', 'public/favicon.ico'],
    ['svg/eduksx-shop-tile-dark.svg', 'public/favicon.svg'],
    ['png/192/eduksx-shop-tile-dark.png', 'public/apple-touch-icon.png'],
];

for (const [quelle, ziel] of dateien) {
    const pfad = resolve(root, ziel);
    mkdirSync(dirname(pfad), { recursive: true });
    copyFileSync(resolve(icons, quelle), pfad);
}
console.log(
    `EduKSX-Icons aus @eduksx/ui → ${dateien.map(([, ziel]) => ziel).join(', ')}`,
);
