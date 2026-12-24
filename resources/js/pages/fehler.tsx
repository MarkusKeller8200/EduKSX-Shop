import { buttonClasses } from '@eduksx/ui';
import InfoLayout from '@/layouts/info-layout';

const TEXTS: Record<number, [string, string]> = {
    403: [
        'Kein Zugriff',
        'Für diese Seite fehlt Ihnen das Recht, oder der Link ist abgelaufen.',
    ],
    404: [
        'Seite nicht gefunden',
        'Diese Adresse gibt es nicht oder nicht mehr.',
    ],
    429: ['Zu viele Anfragen', 'Bitte einen Moment warten und dann neu laden.'],
    503: ['Kurze Wartung', 'EduKSX-Shop ist gleich zurück.'],
};

export default function ErrorPage({ status }: { status: number }) {
    const [title, text] = TEXTS[status] ?? [
        'Das hat nicht geklappt',
        'Auf dem Server ist ein Fehler aufgetreten. Bitte später nochmals versuchen.',
    ];

    return (
        <InfoLayout title={title} lead={text}>
            <p>
                <a href="/" className={buttonClasses({})}>
                    Zur Startseite
                </a>
            </p>
            <p className="text-sm text-muted-foreground">Fehler {status}</p>
        </InfoLayout>
    );
}
