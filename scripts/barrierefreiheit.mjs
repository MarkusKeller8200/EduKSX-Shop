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
    '/freigaben',
    '/katalog',
    '/warenkorb',
    '/bestellungen',
    '/einkauf/bestellungen',
    '/einkauf/wuensche',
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
    '/freigaben': 'Text entfernen',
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
        fail(`${where}: ${id} – ${String(nodes[0].target)}`);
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
    await page.getByRole('button', { name: 'Eintrag anlegen' }).click();
    await page.getByLabel('Art').selectOption('Klasse');
    await page.getByLabel('Name').fill('5a');
    await page.getByLabel('Schuljahr').fill('2026/27');
    await page.getByRole('button', { name: 'Speichern' }).click();
    await page.getByRole('cell', { name: '5a', exact: true }).waitFor();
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

/** Vom Katalog bis zum Einkauf: Artikel und freier Wunsch, eingereicht; danach wieder etwas im Warenkorb. */
async function createOrder(page) {
    const addProduct = async () => {
        await page.goto(`${base}/katalog?suche=notebook`);
        await page
            .getByRole('button', { name: 'Notebook 14 Zoll in den Warenkorb' })
            .click();
        await analyse(page, '/katalog (Dialog)');
        await page.getByRole('button', { name: 'Hinzufügen' }).click();
        await page.getByText('In den Warenkorb gelegt.').waitFor();
    };
    await addProduct();
    await page.goto(`${base}/warenkorb`);
    await page.getByRole('button', { name: 'Freier Wunsch' }).click();
    await page.getByLabel('Was brauchen Sie?').fill('Mikroskop mit Kamera');
    await page.getByLabel('Geschätzter Preis').fill('400');
    await analyse(page, '/warenkorb (Dialog)');
    await page.getByRole('button', { name: 'Speichern', exact: true }).click();
    await page.getByRole('dialog').waitFor({ state: 'detached' });
    await page
        .getByLabel('Klasse', { exact: true })
        .selectOption('5a (2026/27)');
    await page.getByLabel('Anzahl Kinder').fill('22');
    await page.getByRole('button', { name: 'Mengen rechnen' }).click();
    await page.getByText('Mengen angepasst.').waitFor();
    await page.getByLabel('Budget').selectOption('ICT-Geräte (Schulhaus Dorf)');
    await page.getByLabel('Begründung').fill('Für den Unterricht');
    await page.getByRole('button', { name: 'Einreichen' }).click();
    await page.getByText('ergänzt zuerst Ihren freien Wunsch').waitFor();
    const { pathname } = new URL(page.url());
    await addProduct();
    const request = pathname.replace('/bestellungen/', '/einkauf/wuensche/');
    await page.goto(base + request);
    await page
        .getByRole('button', { name: 'Mikroskop mit Kamera ergänzen' })
        .click();
    await analyse(page, '/einkauf/wuensche/… (Dialog)');

    return [pathname, request];
}

/** Die Finanzen bestellen, die Administration ist zuständig und an der Reihe; gibt die Adresse der Freigabe zurück. */
async function createApproval(finance, admin) {
    await finance.goto(`${base}/katalog?suche=maus`);
    await finance
        .getByRole('button', { name: 'Maus ohne Kabel in den Warenkorb' })
        .click();
    await finance.getByRole('button', { name: 'Hinzufügen' }).click();
    await finance.getByText('In den Warenkorb gelegt.').waitFor();
    await finance.goto(`${base}/warenkorb`);
    await finance
        .getByLabel('Budget')
        .selectOption('ICT-Geräte (Schulhaus Dorf)');
    await finance.getByLabel('Begründung').fill('Für den Unterricht');
    await finance.getByRole('button', { name: 'Einreichen' }).click();
    await finance.getByText('Wartet auf Freigabe').waitFor();
    const path = new URL(finance.url()).pathname.replace(
        '/bestellungen/',
        '/freigaben/',
    );
    await admin.goto(base + path);
    await admin.getByRole('button', { name: 'Freigeben', exact: true }).click();
    await analyse(admin, '/freigaben/… (Dialog)');
    await admin
        .getByRole('dialog')
        .getByRole('button', { name: 'Freigeben' })
        .click();
    await admin.getByText('freigegeben.').waitFor();

    return path;
}

/** Vom Bestellen beim Lieferanten bis zur Lieferung; gibt die Adresse der Sammelbestellung zurück. */
async function createPurchase(page) {
    await page.goto(`${base}/einkauf/bestellungen`);
    await analyse(page, '/einkauf/bestellungen (offen)');
    await page.getByRole('button', { name: 'Positionen wählen' }).click();
    await page.getByLabel(/^Preis je Stück/).fill('1999');
    await page.getByText('braucht eine neue Freigabe').waitFor();
    await analyse(page, '/einkauf/bestellungen/neu');
    await page.getByLabel(/^Preis je Stück/).fill('26');
    await page.getByRole('button', { name: 'Bestellung erfassen' }).click();
    await page.getByText('erfasst. Laden Sie').waitFor();
    const { pathname } = new URL(page.url());
    await page.getByRole('button', { name: 'Lieferung erfassen' }).click();
    await analyse(page, '/einkauf/bestellungen/… (Lieferung)');
    await page.getByRole('button', { name: 'Bestätigen' }).click();
    await page.getByText('Lieferung erfasst.').waitFor();

    return pathname;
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
    const orders = await createOrder(admin.page);
    const approval = await createApproval(finance.page, admin.page);
    const purchase = await createPurchase(admin.page);
    await Promise.all([
        check(guest.context, 'ohne Anmeldung', [...INFO, '/anmelden']),
        check(admin.context, 'Administration', [
            ...INFO,
            ...ACCOUNT,
            ...orders,
            approval,
            purchase,
        ]),
        check(finance.context, 'Finanzen', [
            '/budgets',
            '/budgets/belege',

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
