import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Badge,
    type BadgeVariant,
    Button,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus } from '@eduksx/ui/lucide';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import InertiaLinks from '@/components/inertia-links';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';

type Budget = {
    id: string;
    name: string;
    unit_id: string;
    account_code: string | null;
    valid_from: string;
    valid_until: string;
    amount: string;
    lock_version: number;
};

type State = 'current' | 'planned' | 'locked' | 'over';

type Approver = {
    id: string;
    name: string;
    level: string;
    valid_from: string;
    valid_until: string;
    state: State;
};

type Props = {
    /** null: neues Budget */
    budget: Budget | null;
    period: [string, string];
    today: string;
    isInvolved: boolean;
    approvers: Approver[];
    activeCount: number;
    minApprovers: number;
    units: Option[];
    people: Option[];
    levels: Option[];
};

const STATES: Record<State, [string, BadgeVariant]> = {
    current: ['Zuständig', 'success'],
    planned: ['Beginnt später', 'info'],
    locked: ['Konto gesperrt', 'warning'],
    over: ['Beendet', 'outline'],
};

export default function BudgetPage(props: Props) {
    const { budget, isInvolved, units } = props;

    return (
        <AppLayout
            title={budget ? budget.name : 'Budget anlegen'}
            lead="Kredit und Zuständigkeiten pflegen die Finanzen."
        >
            {isInvolved ? (
                <Alert variant="info" title="Nur lesen">
                    Sie sind für dieses Budget selbst zuständig. Kredit und
                    Zuständigkeiten ändert darum eine andere Person der
                    Finanzen.
                </Alert>
            ) : null}
            {units.length === 0 ? (
                <InertiaLinks>
                    <Alert variant="info" title="Zuerst die Grundlagen">
                        Ein Budget gehört zu einem Schulhaus oder einer
                        Fachschaft.{' '}
                        <a className="underline" href="/budgets/einheiten">
                            Jetzt anlegen
                        </a>
                    </Alert>
                </InertiaLinks>
            ) : (
                // neuer Schlüssel nach dem Speichern: Das Formular übernimmt den neuen Stand
                <BudgetForm key={budget?.lock_version ?? 0} {...props} />
            )}
            {budget ? <Approvers {...props} budget={budget} /> : null}
        </AppLayout>
    );
}

function BudgetForm({ budget, period, isInvolved, units }: Props) {
    const form = useForm({
        unit_id: budget?.unit_id ?? '',
        name: budget?.name ?? '',
        account_code: budget?.account_code ?? '',
        valid_from: budget?.valid_from ?? period[0],
        valid_until: budget?.valid_until ?? period[1],
        amount: budget?.amount ?? '',
        lock_version: budget?.lock_version ?? 0,
    });
    const { data, setData } = form;
    const errors: Partial<Record<string, string>> = form.errors;
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.submit(
            budget ? 'put' : 'post',
            budget ? `/budgets/${budget.id}` : '/budgets',
            { preserveScroll: true },
        );
    };

    return (
        <section className="flex max-w-2xl flex-col gap-4">
            <h2 className="text-lg font-semibold">Kredit</h2>
            {errors.lock_version ? (
                <Alert variant="destructive" announce>
                    {errors.lock_version}
                </Alert>
            ) : null}
            <form
                onSubmit={submit}
                className="grid items-start gap-4 sm:grid-cols-2"
                noValidate
            >
                <Field
                    label="Name"
                    hint="Zum Beispiel ICT-Geräte. Keine Namen von Personen."
                    error={errors.name}
                    disabled={isInvolved}
                    required
                >
                    <Input
                        maxLength={120}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>
                <Field
                    label="Schulhaus oder Fachschaft"
                    error={errors.unit_id}
                    disabled={isInvolved}
                    required
                >
                    <NativeSelect
                        placeholder="Bitte wählen"
                        value={data.unit_id}
                        onChange={(e) => setData('unit_id', e.target.value)}
                    >
                        <Options items={units} />
                    </NativeSelect>
                </Field>
                <Field
                    label="Kredit in CHF"
                    error={errors.amount}
                    disabled={isInvolved}
                    required
                >
                    <Input
                        inputMode="decimal"
                        maxLength={20}
                        value={data.amount}
                        onChange={(e) => setData('amount', e.target.value)}
                    />
                </Field>
                <Field
                    label="Konto in der Buchhaltung"
                    error={errors.account_code}
                    disabled={isInvolved}
                >
                    <Input
                        maxLength={40}
                        value={data.account_code}
                        onChange={(e) =>
                            setData('account_code', e.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Gültig ab"
                    error={errors.valid_from}
                    disabled={isInvolved}
                    required
                >
                    <Input
                        type="date"
                        value={data.valid_from}
                        onChange={(e) => setData('valid_from', e.target.value)}
                    />
                </Field>
                <Field
                    label="Gültig bis"
                    error={errors.valid_until}
                    disabled={isInvolved}
                    required
                >
                    <Input
                        type="date"
                        value={data.valid_until}
                        onChange={(e) => setData('valid_until', e.target.value)}
                    />
                </Field>
                {isInvolved ? null : (
                    <Button
                        type="submit"
                        className="justify-self-start"
                        loading={form.processing}
                    >
                        Speichern
                    </Button>
                )}
            </form>
        </section>
    );
}

function Approvers({
    budget,
    today,
    isInvolved,
    approvers,
    activeCount,
    minApprovers,
    people,
    levels,
}: Props & { budget: Budget }) {
    const [isAdding, setIsAdding] = useState(false);
    const [ending, setEnding] = useState<Approver | null>(null);
    const url = `/budgets/${budget.id}/zustaendige`;

    return (
        <section className="flex flex-col gap-4">
            <h2 className="text-lg font-semibold">Zuständigkeiten</h2>
            <p className="max-w-prose">
                Diese Personen geben Bestellungen frei, die dieses Budget
                belasten. Für eine Stellvertretung ordnen Sie eine weitere
                Person mit Beginn und Ende zu.
            </p>
            {activeCount < minApprovers ? (
                <Alert variant="warning" title="Zu wenige Personen">
                    Heute {activeCount === 1 ? 'ist' : 'sind'} {activeCount} von
                    mindestens {minApprovers} Personen zuständig. Niemand gibt
                    die eigene Bestellung frei, darum braucht es mehr als eine
                    Person.
                </Alert>
            ) : null}
            {isInvolved ? null : (
                <Button
                    className="self-start"
                    icon={<Plus />}
                    onClick={() => setIsAdding(true)}
                >
                    Person zuordnen
                </Button>
            )}
            <Table scrollLabel="Zuständigkeiten">
                <TableHeader>
                    <TableRow>
                        <TableHead>Person</TableHead>
                        <TableHead>Stufe</TableHead>
                        <TableHead>Von</TableHead>
                        <TableHead>Bis</TableHead>
                        <TableHead>Stand</TableHead>
                        {isInvolved ? null : <TableHead>Aktion</TableHead>}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {approvers.length === 0 ? (
                        <TableEmpty colSpan={isInvolved ? 5 : 6}>
                            Noch niemand zugeordnet.
                        </TableEmpty>
                    ) : null}
                    {approvers.map((approver) => (
                        <TableRow key={approver.id}>
                            <TableCell>{approver.name}</TableCell>
                            <TableCell>{approver.level}</TableCell>
                            <TableCell>{day(approver.valid_from)}</TableCell>
                            <TableCell>{day(approver.valid_until)}</TableCell>
                            <TableCell>
                                <Badge variant={STATES[approver.state][1]}>
                                    {STATES[approver.state][0]}
                                </Badge>
                            </TableCell>
                            {isInvolved ? null : (
                                <TableCell>
                                    {approver.state === 'over' ? null : (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            aria-label={`Zuständigkeit von ${approver.name} beenden, ${approver.level}`}
                                            onClick={() => setEnding(approver)}
                                        >
                                            Beenden
                                        </Button>
                                    )}
                                </TableCell>
                            )}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {isAdding ? (
                <FormDialog
                    title="Person zuordnen"
                    description="Sich selbst können Sie nicht zuordnen."
                    url={url}
                    onClose={() => setIsAdding(false)}
                    initial={{
                        user_id: '',
                        level: levels[0]?.value ?? '',
                        valid_from: today,
                        // Vorschlag: bis zum Ende der Periode
                        valid_until:
                            budget && budget.valid_until >= today
                                ? budget.valid_until
                                : '',
                    }}
                >
                    {({ data, errors, set }) => (
                        <>
                            <Field
                                label="Person"
                                error={errors.user_id}
                                required
                            >
                                <NativeSelect
                                    placeholder="Bitte wählen"
                                    value={data.user_id}
                                    onChange={(e) =>
                                        set('user_id', e.target.value)
                                    }
                                >
                                    <Options items={people} />
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Stufe"
                                hint="Die zweite Freigabe braucht es bei hohen Beträgen."
                                error={errors.level}
                                required
                            >
                                <NativeSelect
                                    value={data.level}
                                    onChange={(e) =>
                                        set('level', e.target.value)
                                    }
                                >
                                    <Options items={levels} />
                                </NativeSelect>
                            </Field>
                            <Field
                                label="Zuständig ab"
                                error={errors.valid_from}
                                required
                            >
                                <Input
                                    type="date"
                                    min={today}
                                    value={data.valid_from}
                                    onChange={(e) =>
                                        set('valid_from', e.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Zuständig bis"
                                hint="Vorgeschlagen ist das Ende der Periode."
                                error={errors.valid_until}
                                required
                            >
                                <Input
                                    type="date"
                                    min={data.valid_from}
                                    value={data.valid_until}
                                    onChange={(e) =>
                                        set('valid_until', e.target.value)
                                    }
                                />
                            </Field>
                        </>
                    )}
                </FormDialog>
            ) : null}
            <AlertDialog
                open={ending !== null}
                onOpenChange={(open) => (open ? undefined : setEnding(null))}
                title="Zuständigkeit beenden?"
                description={
                    ending
                        ? `${ending.name} gibt ab sofort keine Bestellungen dieses Budgets mehr frei (${ending.level}).`
                        : undefined
                }
                confirmLabel="Beenden"
                onConfirm={() => {
                    if (ending) {
                        router.delete(`${url}/${ending.id}`, {
                            preserveScroll: true,
                        });
                    }
                    setEnding(null);
                }}
            />
        </section>
    );
}
