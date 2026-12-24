import {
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
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';

type Unit = {
    id: string;
    unit_type: string;
    type: string;
    name: string;
    school_year: string | null;
    lock_version: number;
};

export default function UnitsPage({
    units,
    types,
}: {
    units: Unit[];
    types: Option[];
}) {
    const [editing, setEditing] = useState<Unit | 'new' | null>(null);

    return (
        <AppLayout
            title="Schulhäuser und Klassen"
            lead="Schulhäuser und Fachschaften haben Budgets. Klassen dienen später den Klassenbestellungen."
        >
            <Button
                className="self-start"
                icon={<Plus />}
                onClick={() => setEditing('new')}
            >
                Eintrag anlegen
            </Button>
            <Table scrollLabel="Schulhäuser, Fachschaften und Klassen">
                <TableHeader>
                    <TableRow>
                        <TableHead>Art</TableHead>
                        <TableHead>Name</TableHead>
                        <TableHead>Schuljahr</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {units.length === 0 ? (
                        <TableEmpty colSpan={4}>
                            Noch keine Einträge.
                        </TableEmpty>
                    ) : null}
                    {units.map((unit) => (
                        <TableRow key={unit.id}>
                            <TableCell>{unit.type}</TableCell>
                            <TableCell>{unit.name}</TableCell>
                            <TableCell>{unit.school_year}</TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${unit.type} ${unit.name} ändern`}
                                    onClick={() => setEditing(unit)}
                                >
                                    Ändern
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {editing ? (
                <UnitDialog
                    unit={editing === 'new' ? undefined : editing}
                    types={types}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function UnitDialog({
    unit,
    types,
    onClose,
}: {
    unit?: Unit;
    types: Option[];
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={unit ? `${unit.type} ändern` : 'Eintrag anlegen'}
            url="/budgets/einheiten"
            id={unit?.id}
            onClose={onClose}
            initial={{
                unit_type: unit?.unit_type ?? types[0]?.value ?? '',
                name: unit?.name ?? '',
                school_year: unit?.school_year ?? '',
                lock_version: unit?.lock_version ?? 0,
            }}
        >
            {({ data, errors, set }) => (
                <>
                    {unit ? null : (
                        <Field label="Art" error={errors.unit_type} required>
                            <NativeSelect
                                value={data.unit_type}
                                onChange={(e) =>
                                    set('unit_type', e.target.value)
                                }
                            >
                                <Options items={types} />
                            </NativeSelect>
                        </Field>
                    )}
                    <Field
                        label="Name"
                        hint="Zum Beispiel Dorf, Informatik oder 5a. Bitte keine Namen von Personen."
                        error={errors.name}
                        required
                    >
                        <Input
                            maxLength={120}
                            value={data.name}
                            onChange={(e) => set('name', e.target.value)}
                        />
                    </Field>
                    {data.unit_type === 'class' ? (
                        <Field
                            label="Schuljahr"
                            hint="Zum Beispiel 2026/27"
                            error={errors.school_year}
                            required
                        >
                            <Input
                                maxLength={7}
                                value={data.school_year}
                                onChange={(e) =>
                                    set('school_year', e.target.value)
                                }
                            />
                        </Field>
                    ) : null}
                </>
            )}
        </FormDialog>
    );
}
