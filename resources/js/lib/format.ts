/** Rappen als Betrag, z. B. «CHF 1’299.90». */
export const chf = (cents: number): string =>
    new Intl.NumberFormat('de-CH', {
        style: 'currency',
        currency: 'CHF',
    }).format(cents / 100);

/** Basispunkte als Prozent, z. B. 810 → «8.1 %». */
export const percent = (basisPoints: number): string =>
    `${(basisPoints / 100).toLocaleString('de-CH')} %`;

/** Kalendertag aus der Datenbank (2026-12-24) als «24.12.2026». */
export const day = (iso: string): string =>
    iso.slice(0, 10).split('-').reverse().join('.');
