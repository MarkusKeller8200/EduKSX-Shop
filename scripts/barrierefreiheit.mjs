/**
 * WCAG 2.1 AA mit axe-core auf allen Seiten einer laufenden lokalen Instanz, hell und dunkel, Handy und Bildschirm.
 * Aufruf: node scripts/barrierefreiheit.mjs <Aktivierungslink eines Kontos der Administration>
 * `playwright` und `@axe-core/playwright` gehören nicht zu den Abhängigkeiten (npm install --no-save, siehe ci.yml).
 */
import { AxeBuilder } from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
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
    '/katalog',
    '/einkauf/artikel',
    '/einkauf/kategorien',
    '/einkauf/lieferanten',
    '/einkauf/mwst',
    '/einkauf/import',
    '/admin',
    '/admin/benutzer',
    '/admin/system',
];
/** Seite → Taste, die ihren Dialog öffnet */
const DIALOGS = {
    '/einkauf/artikel': 'Artikel anlegen',
    '/einkauf/kategorien': 'Kategorie anlegen',
    '/einkauf/lieferanten': 'Lieferant anlegen',
    '/einkauf/mwst': 'Neuen Satz anlegen',
    '/budgets/einheiten': 'Eintrag anlegen',
};
/** Erfundene Artikel: einer ist fehlerhaft, damit die Vorschau beides zeigt */
const CATALOG = [
    'Artikelnummer;Name;Lieferant;Kategorie;Art;Preis inkl. MWST;MWST',
    'NB-14;Notebook 14 Zoll;Muster Informatik AG;Notebooks;Hardware;1299.90;Normalsatz',
    'MA-1;Maus ohne Kabel;Beispiel Technik GmbH;Eingabegeräte;Zubehör;24.50;Normalsatz',
    'X-1;Ohne Preis;Beispiel Technik GmbH;Eingabegeräte;Zubehör;;Normalsatz',
].join('\n');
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
    await analyse(page, where);
    if (DIALOGS[path]) {
        await page.getByRole('button', { name: DIALOGS[path] }).click();
        await page.getByRole('dialog').waitFor();
        await analyse(page, `${where}, Dialog`);
    }
}

async function analyse(page, where) {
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

/** Import von der Datei bis in den Katalog; füllt zugleich die Seiten für die Prüfung. */
async function importCatalog(page) {
    await page.goto(`${base}/einkauf/import`);
    await page.locator('input[type=file]').setInputFiles({
        name: 'artikel.csv',
        mimeType: 'text/csv',
        buffer: Buffer.from(CATALOG),
    });
    await page.getByRole('button', { name: 'Datei prüfen' }).click();
    await page.getByRole('tab', { name: 'Fehlerhaft (1)' }).click();
    await analyse(page, '/einkauf/import (Vorschau)');
    await page.getByRole('button', { name: '2 Artikel übernehmen' }).click();
    await page.getByText('Import übernommen: 2 neu').waitFor();
    await page.goto(`${base}/katalog?suche=notebook`);
    await page.getByRole('heading', { name: 'Notebook 14 Zoll' }).waitFor();
}

/** Zweites Konto mit der Rolle Finanzen, weil die Administration keine Budgets sieht. */
function financeLink() {
    const output = execFileSync(
        process.env.PHP ?? 'php',
        [
            'artisan',
            'shop:konto-anlegen',
            'finanzen@schule.example',
            'Fiona Beispiel',
            '--rolle=finance',
        ],
        { encoding: 'utf8' },
    );

    return output.match(/http:\/\/localhost\S*/)[0];
}

/** Vom Schulhaus bis zur Zuständigkeit; gibt die Adresse des Budgets zurück. */
async function createBudget(page) {
    await page.goto(`${base}/budgets/einheiten`);
    await page.getByRole('button', { name: 'Eintrag anlegen' }).click();
    await page.getByLabel('Name').fill('Dorf');
    await page.getByRole('button', { name: 'Speichern' }).click();
    await page.getByRole('cell', { name: 'Dorf', exact: true }).waitFor();
    await page.goto(`${base}/budgets/neu`);
    await page.getByLabel('Name').fill('ICT-Geräte');
    await page.getByLabel('Schulhaus oder').selectOption('Schulhaus Dorf');
    await page.getByLabel('Kredit in CHF').fill("25'000");
    await page.getByRole('button', { name: 'Speichern' }).click();
    await page.getByRole('button', { name: 'Person zuordnen' }).click();
    await analyse(page, '/budgets/… (Dialog)');
    await page
        .getByRole('combobox', { name: /^Person/ })
        .selectOption('Adele Muster');
    await page.getByRole('button', { name: 'Speichern' }).last().click();
    await page.getByText('Heute ist 1 von mindestens 2').waitFor();

    return new URL(page.url()).pathname;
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
    await importCatalog(admin.page);
    const finance = await newContext(browser);
    await signIn(finance.page, financeLink());
    const budget = await createBudget(finance.page);
    await Promise.all([
        check(guest.context, 'ohne Anmeldung', [...INFO, '/anmelden']),
        check(admin.context, 'Administration', [...INFO, ...ACCOUNT]),
        check(finance.context, 'Finanzen', [
            '/budgets',
            '/budgets/neu',
            '/budgets/einheiten',
            budget,
        ]),
    ]);
} finally {
    await browser.close();
}
console.log(failures ? `${failures} Befunde` : '✓ keine Befunde');
process.exitCode = failures ? 1 : 0;
