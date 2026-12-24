import { router, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    buttonClasses,
    FileDrop,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Tabs,
} from '@eduksx/ui';
import { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import type { SharedProps } from '@/types/shared';

type Row = {
    number: number;
    article_number: string;
    name: string;
    changes?: { field: string; old: string; new: string }[];
    errors?: string[];
};

type Kind = 'created' | 'updated' | 'invalid';

type Preview = Record<Kind, Row[]> & {
    fingerprint: string;
    counts: Record<Kind | 'unchanged', number>;
    newSuppliers: string[];
    newCategories: string[];
};

type Props = {
    preview: Preview | null;
    required: string[];
    optional: string[];
    types: string[];
    vatCodes: string[];
    maxRows: number;
    maxBytes: number;
};

const KINDS: [Kind, string][] = [
    ['created', 'Neu'],
    ['updated', 'Geändert'],
    ['invalid', 'Fehlerhaft'],
];

/** Die Datei bleibt im Browser und geht beim Übernehmen nochmals an den Server, dort wird sie nie gespeichert. */
export default function ImportPage(props: Props) {
    const { errors } = usePage<SharedProps>().props;
    const [files, setFiles] = useState<File[]>([]);
    const [running, setRunning] = useState(false);
    // Eine Vorschau gilt nur für die Datei, zu der sie gehört
    const [checked, setChecked] = useState<File | null>(null);
    const file = files[0];
    const preview = file && checked === file ? props.preview : null;

    const send = (url: string, fingerprint?: string): void =>
        router.post(
            url,
            { file, ...(fingerprint ? { fingerprint } : {}) },
            {
                forceFormData: true,
                preserveState: true,
                preserveScroll: true,
                onStart: () => setRunning(true),
                onFinish: () => setRunning(false),
                onSuccess: () => setChecked(file),
                onError: () => setChecked(null),
            },
        );

    return (
        <AppLayout
            title="Import"
            lead="Artikel aus einer CSV- oder Excel-Datei übernehmen. Zuerst sehen Sie, was sich ändert."
        >
            <Instructions {...props} />
            <section className="flex max-w-2xl flex-col gap-4">
                <h2 className="text-lg font-semibold">Datei prüfen</h2>
                <FileDrop
                    files={files}
                    onFilesChange={(next) => setFiles(next.slice(-1))}
                    label="Datei mit Artikeln"
                    accept=".csv,.xlsx"
                    typeLabel="CSV oder Excel"
                    maxSize={props.maxBytes}
                />
                {errors.file && !running ? (
                    <Alert variant="destructive" announce>
                        {errors.file}
                    </Alert>
                ) : null}
                <Button
                    className="self-start"
                    variant={preview ? 'outline' : 'default'}
                    disabled={!file}
                    loading={running}
                    onClick={() => send('/einkauf/import')}
                >
                    Datei prüfen
                </Button>
            </section>
            {preview ? (
                <PreviewSection
                    preview={preview}
                    running={running}
                    onApply={() =>
                        send('/einkauf/import/uebernehmen', preview.fingerprint)
                    }
                />
            ) : null}
        </AppLayout>
    );
}

function Instructions({ required, optional, types, vatCodes, maxRows }: Props) {
    return (
        <section className="flex max-w-2xl flex-col gap-3">
            <h2 className="text-lg font-semibold">So sieht die Datei aus</h2>
            <ul className="list-disc space-y-1 pl-5">
                <li>
                    Die erste Zeile enthält die Spaltennamen:{' '}
                    {required.join(', ')}.
                </li>
                <li>Freiwillig sind: {optional.join(', ')}.</li>
                <li>
                    «Art» ist {types.join(', ')}. «MWST» ist{' '}
                    {vatCodes.join(' oder ')}. «Aktiv» ist ja oder nein.
                </li>
                <li>
                    Gleicher Lieferant und gleiche Artikelnummer: Der Artikel
                    wird geändert. Sonst entsteht ein neuer.
                </li>
                <li>
                    Höchstens {maxRows} Artikel. Andere Spalten liest der Shop
                    nicht. Bitte keine Namen von Personen.
                </li>
            </ul>
            <a
                href="/einkauf/import/vorlage"
                download
                className={buttonClasses({
                    variant: 'outline',
                    className: 'self-start',
                })}
            >
                Leere Vorlage herunterladen
            </a>
        </section>
    );
}

function PreviewSection({
    preview,
    running,
    onApply,
}: {
    preview: Preview;
    running: boolean;
    onApply: () => void;
}) {
    const { counts } = preview;
    const total = counts.created + counts.updated;

    return (
        <section className="flex flex-col gap-4">
            <h2 className="text-lg font-semibold">Vorschau</h2>
            <p role="status">
                {counts.created} neu, {counts.updated} geändert,{' '}
                {counts.unchanged} unverändert, {counts.invalid} fehlerhaft.
                Noch ist nichts gespeichert.
            </p>
            {counts.invalid > 0 ? (
                <Alert variant="warning">
                    Fehlerhafte Artikel werden nicht übernommen. Berichtigen Sie
                    die Datei und prüfen Sie sie nochmals, oder übernehmen Sie
                    nur die übrigen.
                </Alert>
            ) : null}
            {preview.newSuppliers.length > 0 ? (
                <p>
                    Neue Lieferanten, die angelegt werden:{' '}
                    {preview.newSuppliers.join(', ')}
                </p>
            ) : null}
            {preview.newCategories.length > 0 ? (
                <p>
                    Neue Kategorien, die angelegt werden:{' '}
                    {preview.newCategories.join(', ')}
                </p>
            ) : null}
            <Tabs
                key={preview.fingerprint}
                label="Ergebnis der Prüfung"
                defaultValue={
                    KINDS.find(([kind]) => counts[kind] > 0)?.[0] ?? 'created'
                }
                tabs={KINDS.map(([kind, label]) => ({
                    id: kind,
                    title: `${label} (${counts[kind]})`,
                    content: (
                        <Rows
                            label={label}
                            rows={preview[kind]}
                            total={counts[kind]}
                        />
                    ),
                }))}
            />
            <Button
                className="self-start"
                disabled={total === 0}
                loading={running}
                onClick={onApply}
            >
                {total === 1 ? '1 Artikel' : `${total} Artikel`} übernehmen
            </Button>
        </section>
    );
}

function Rows({
    label,
    rows,
    total,
}: {
    label: string;
    rows: Row[];
    total: number;
}) {
    if (rows.length === 0) {
        return <p>Keine Artikel.</p>;
    }
    const hasDetails = rows.some((row) => row.errors ?? row.changes?.length);

    return (
        <div className="flex flex-col gap-2">
            <Table scrollLabel={label}>
                <TableHeader>
                    <TableRow>
                        <TableHead numeric>Nr.</TableHead>
                        <TableHead>Artikelnummer</TableHead>
                        <TableHead>Name</TableHead>
                        {hasDetails ? <TableHead>Was</TableHead> : null}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((row) => (
                        <TableRow key={row.number}>
                            <TableCell numeric>{row.number}</TableCell>
                            <TableCell>{row.article_number}</TableCell>
                            <TableCell>{row.name}</TableCell>
                            {hasDetails ? (
                                <TableCell>
                                    <ul>
                                        {(
                                            row.errors ??
                                            (row.changes ?? []).map(
                                                (change) =>
                                                    `${change.field}: ${change.old}, neu ${change.new}`,
                                            )
                                        ).map((text) => (
                                            <li key={text}>{text}</li>
                                        ))}
                                    </ul>
                                </TableCell>
                            ) : null}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {total > rows.length ? (
                <p>und {total - rows.length} weitere</p>
            ) : null}
        </div>
    );
}
