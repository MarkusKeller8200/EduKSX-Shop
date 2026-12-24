/**
 * Bildschirmfotos für /hilfe neu aufnehmen, nur mit erfundenen Konten auf einer lokalen Instanz.
 * Aufruf: node scripts/hilfe-bilder.mjs <Aktivierungslink eines Kontos der Administration>
 * `playwright` gehört nicht zu den Abhängigkeiten: vorher `npm install --no-save playwright`.
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { chromium } from 'playwright';
import { newContext, signIn } from './lib/passkey-browser.mjs';

const link = process.argv[2];
if (!link) {
    throw new Error('Aktivierungslink fehlt (php artisan shop:konto-anlegen)');
}
const base = new URL(link).origin;
const folder = new URL('../public/bilder/hilfe/', import.meta.url);
mkdirSync(folder, { recursive: true });

async function shoot(page, name, path) {
    await page.goto(base + path, { waitUntil: 'networkidle' });
    const png = (await page.screenshot()).toString('base64');
    // Playwright kennt kein WebP: im Browser umwandeln, auf einer leeren Seite ohne Schutzkopfzeilen
    const blank = await page.context().newPage();
    const webp = await blank.evaluate(async (data) => {
        const image = new Image();
        image.src = `data:image/png;base64,${data}`;
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = image.width;
        canvas.height = image.height;
        canvas.getContext('2d').drawImage(image, 0, 0);

        return canvas.toDataURL('image/webp', 0.8).split(',')[1];
    }, png);
    await blank.close();
    writeFileSync(new URL(`${name}.webp`, folder), Buffer.from(webp, 'base64'));
    console.log(`${name}.webp`);
}

const options = {
    viewport: { width: 1200, height: 750 },
    deviceScaleFactor: 1.5,
    colorScheme: 'light',
};
const browser = await chromium.launch();
try {
    const guest = await newContext(browser, options);
    await shoot(guest.page, 'anmelden', '/anmelden');
    const admin = await newContext(browser, options);
    await signIn(admin.page, link);
    await shoot(admin.page, 'konto', '/konto');
    await shoot(admin.page, 'benutzer', '/admin/benutzer');
} finally {
    await browser.close();
}
