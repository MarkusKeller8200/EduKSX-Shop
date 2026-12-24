/**
 * Browser mit virtuellem Passkey für die Prüfungen im Browser. Richtet ein Konto über seinen Aktivierungslink ein und meldet
 * es an. Nur für lokale Instanzen mit erfundenen Konten.
 */
export async function newContext(browser, options = {}) {
    const context = await browser.newContext({
        locale: 'de-CH',
        timezoneId: 'Europe/Zurich',
        ...options,
    });

    return { context, page: await context.newPage() };
}

export async function signIn(page, link) {
    const { hostname } = new URL(link);
    if (hostname !== 'localhost') {
        throw new Error(`Nur für localhost gedacht, nicht für ${hostname}`);
    }
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('WebAuthn.enable');
    await cdp.send('WebAuthn.addVirtualAuthenticator', {
        options: {
            protocol: 'ctap2',
            transport: 'internal',
            hasResidentKey: true,
            hasUserVerification: true,
            isUserVerified: true,
            automaticPresenceSimulation: true,
        },
    });
    // erfundenes Passwort, gilt nur für dieses Konto auf der lokalen Instanz
    const password = 'vier erfundene Worte hier';
    await page.goto(link);
    await page.getByLabel('Neues Passwort').fill(password);
    await page.getByLabel('Passwort wiederholen').fill(password);
    await page.getByRole('button', { name: 'Passwort speichern' }).click();
    await page.getByLabel('Bezeichnung').fill('Schulnotebook');
    await page.getByRole('button', { name: 'Passkey einrichten' }).click();
    await page.getByRole('link', { name: /weiter zur Anmeldung/ }).click();
    await page.getByRole('button', { name: 'Mit Passkey anmelden' }).click();
    await page.getByRole('heading', { name: 'Shop im Aufbau' }).waitFor();
}
