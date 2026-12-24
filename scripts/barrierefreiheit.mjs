/**
 * WCAG 2.1 AA mit axe-core auf allen Seiten einer laufenden lokalen Instanz, hell und dunkel, Handy und Bildschirm.
 * Aufruf: node scripts/barrierefreiheit.mjs <Aktivierungslink eines Kontos der Administration>
 * `playwright` und `@axe-core/playwright` gehören nicht zu den Abhängigkeiten (npm install --no-save, siehe ci.yml).
 */
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';
import { newContext, signIn } from './lib/passkey-browser.mjs';

const link = process.argv[2];
if (!link) {
    throw new Error('Aktivierungslink fehlt (php artisan shop:konto-anlegen)');
}
const base = new URL(link).origin;
const INFO = [
    '/',
    '/hilfe',
    '/datenschutz',
    '/rechtliches',
    '/impressum',
    '/ki',
    '/versionen',
    '/entwickler',
    '/sitemap',
];
const ACCOUNT = [
    '/konto',
    '/bestaetigen',
    '/admin',
    '/admin/benutzer',
    '/admin/system',
];
let failures = 0;

const fail = (text) => {
    failures++;
    console.log(`✗ ${text}`);
};

async function checkPage(page, path, where) {
    const response = await page.goto(base + path, { waitUntil: 'networkidle' });
    if (!response?.ok() || new URL(page.url()).pathname !== path) {
        fail(`${where}: nicht erreicht, ${page.url()}`);

        return;
    }
    const { violations } = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        // Wortmarken sind vom Kontrast ausgenommen (WCAG 1.4.3 «Logotypes»)
        .exclude('[data-tone]')
        .analyze();
    for (const { id, nodes } of violations) {
        fail(`${where}: ${id} – ${nodes[0].target}`);
    }
    if (
        await page.evaluate(
            () => document.documentElement.scrollWidth > innerWidth,
        )
    ) {
        fail(`${where}: breiter als das Fenster`);
    }
}

/** Alle Seiten in allen Ansichten; hell und dunkel laufen gleichzeitig in zwei Tabs. */
async function check(context, who, paths) {
    await Promise.all(
        ['light', 'dark'].map(async (colorScheme) => {
            const page = await context.newPage();
            await page.emulateMedia({ colorScheme });
            for (const width of [390, 1280]) {
                await page.setViewportSize({ width, height: 900 });
                for (const path of paths) {
                    await checkPage(
                        page,
                        path,
                        `${path} (${who}, ${colorScheme}, ${width})`,
                    );
                }
            }
        }),
    );
}

const browser = await chromium.launch();
try {
    const guest = await newContext(browser);
    const admin = await newContext(browser);
    await signIn(admin.page, link);
    await Promise.all([
        check(guest.context, 'ohne Anmeldung', [...INFO, '/anmelden']),
        check(admin.context, 'Administration', [...INFO, ...ACCOUNT]),
    ]);
} finally {
    await browser.close();
}
console.log(failures ? `${failures} Befunde` : '✓ keine Befunde');
process.exitCode = failures ? 1 : 0;
