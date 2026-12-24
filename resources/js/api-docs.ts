import { createApiReference } from '@scalar/api-reference';
import '@scalar/api-reference/style.css';

/** API-Beschreibung mit Scalar, selbst ausgeliefert: keine Abrufe bei fremden Servern, keine Telemetrie. */
createApiReference('#api-reference', {
    url: '/openapi/shop-v1.json',
    // Wahl von Hell und Dunkel aus der Anwendung (partials/app-head.blade.php setzt die Klasse)
    forceDarkModeState: document.documentElement.classList.contains('dark')
        ? 'dark'
        : 'light',
    hideDarkModeToggle: true,
    withDefaultFonts: false,
    telemetry: false,
    // kein KI-Chat und kein Client bei Scalar: Anfragen dieser Seite verlassen die Instanz nie
    agent: { disabled: true },
    hideClientButton: true,
    hideDownloadButton: false,
    showDeveloperTools: 'never',
    defaultHttpClient: { targetKey: 'shell', clientKey: 'curl' },
    metaData: { title: 'API – EduKSX-Shop' },
});
