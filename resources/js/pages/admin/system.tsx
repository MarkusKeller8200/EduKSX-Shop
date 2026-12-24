import { useForm, usePage } from '@inertiajs/react';
import { Button, Field, Textarea } from '@eduksx/ui';
import type { FormEvent } from 'react';
import AppLayout from '@/layouts/app-layout';
import type { Imprint, SharedProps } from '@/types/shared';

type Props = {
    version: { version: string; stage: string; build: string | null };
    core: string;
    php: string;
    openJobs: number;
    failedJobs: number;
    imprint: Imprint;
    labels: Imprint;
    maxLength: number;
};

/** Steckbrief der Instanz und Impressum; nie Rohprotokolle (MV3). */
export default function SystemPage(props: Props) {
    const { user } = usePage<SharedProps>().props;
    const { version, stage, build } = props.version;
    const facts: [string, string][] = [
        ['Version', `${version} (${stage}${build ? `, ${build}` : ''})`],
        ['EduKSX-Core', props.core],
        ['PHP', props.php],
        ['Offene Aufträge', String(props.openJobs)],
        ['Gescheiterte Aufträge', String(props.failedJobs)],
    ];

    return (
        <AppLayout
            title="System"
            lead="Stand der Anwendung und Angaben für das Impressum."
        >
            <section className="flex max-w-2xl flex-col gap-3">
                <h2 className="text-lg font-semibold">Steckbrief</h2>
                <dl className="divide-y divide-border rounded-lg border border-border">
                    {facts.map(([label, value]) => (
                        <div
                            key={label}
                            className="flex flex-wrap justify-between gap-2 px-4 py-2.5"
                        >
                            <dt className="text-muted-foreground">{label}</dt>
                            <dd className="font-medium">{value}</dd>
                        </div>
                    ))}
                </dl>
            </section>
            <section className="flex max-w-2xl flex-col gap-3">
                <h2 className="text-lg font-semibold">Impressum</h2>
                <p>
                    Diese Angaben sind öffentlich. Bitte nur Adressen der Schule
                    eintragen, keine privaten.
                </p>
                <ImprintForm
                    {...props}
                    canWrite={user?.can['system.write'] ?? false}
                />
            </section>
        </AppLayout>
    );
}

function ImprintForm({
    imprint,
    labels,
    maxLength,
    canWrite,
}: Pick<Props, 'imprint' | 'labels' | 'maxLength'> & { canWrite: boolean }) {
    const form = useForm<Imprint>(imprint);
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put('/admin/system/impressum', { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-4" noValidate>
            {(Object.keys(labels) as (keyof Imprint)[]).map((field) => (
                <Field
                    key={field}
                    label={labels[field]}
                    error={form.errors[field]}
                >
                    <Textarea
                        rows={field === 'address' ? 3 : 1}
                        maxLength={maxLength}
                        readOnly={!canWrite}
                        value={form.data[field]}
                        onChange={(event) =>
                            form.setData(field, event.target.value)
                        }
                    />
                </Field>
            ))}
            {canWrite ? (
                <Button
                    type="submit"
                    className="self-start"
                    loading={form.processing}
                >
                    Speichern
                </Button>
            ) : null}
        </form>
    );
}
