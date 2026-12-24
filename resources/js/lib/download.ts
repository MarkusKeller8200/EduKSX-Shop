import { postJson } from '@/lib/passkey';

/** Daten vom Server holen und als Datei speichern; die Datei entsteht erst im Browser. */
export async function downloadJson(
    url: string,
    filename: string,
): Promise<void> {
    const data = await postJson<unknown>(url);
    const href = URL.createObjectURL(
        new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' }),
    );
    const link = document.createElement('a');
    link.href = href;
    link.download = filename;
    link.click();
    // Der Download beginnt nach dem Klick; danach die Kopie im Speicher freigeben
    setTimeout(() => URL.revokeObjectURL(href), 10_000);
}
