import {
    Button,
    Checkbox,
    Field,
    Input,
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
import AppLayout from '@/layouts/app-layout';

type Supplier = {
    id: string;
    name: string;
    website_url: string | null;
    customer_number: string | null;
    order_email: string | null;
    is_active: boolean;
    lock_version: number;
};

export default function SuppliersPage({
    suppliers,
}: {
    suppliers: Supplier[];
}) {
    const [editing, setEditing] = useState<Supplier | 'new' | null>(null);

    return (
        <AppLayout
            title="Lieferanten"
            lead="Firmen, bei denen Ihre Schule bestellt."
        >
            <Button
                className="self-start"
                icon={<Plus />}
                onClick={() => setEditing('new')}
            >
                Lieferant anlegen
            </Button>
            <Table scrollLabel="Lieferanten">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Kundennummer</TableHead>
                        <TableHead>E-Mail für Bestellungen</TableHead>
                        <TableHead>Stand</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {suppliers.length === 0 ? (
                        <TableEmpty colSpan={5}>
                            Noch keine Lieferanten.
                        </TableEmpty>
                    ) : null}
                    {suppliers.map((supplier) => (
                        <TableRow key={supplier.id}>
                            <TableCell>
                                {supplier.website_url ? (
                                    <a
                                        href={supplier.website_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="underline underline-offset-4"
                                    >
                                        {supplier.name}
                                    </a>
                                ) : (
                                    supplier.name
                                )}
                            </TableCell>
                            <TableCell>{supplier.customer_number}</TableCell>
                            <TableCell>{supplier.order_email}</TableCell>
                            <TableCell>
                                {supplier.is_active ? 'Aktiv' : 'Inaktiv'}
                            </TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${supplier.name} ändern`}
                                    onClick={() => setEditing(supplier)}
                                >
                                    Ändern
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {editing ? (
                <SupplierDialog
                    supplier={editing === 'new' ? undefined : editing}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function SupplierDialog({
    supplier,
    onClose,
}: {
    supplier?: Supplier;
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={supplier ? 'Lieferant ändern' : 'Lieferant anlegen'}
            url="/einkauf/lieferanten"
            id={supplier?.id}
            onClose={onClose}
            initial={{
                name: supplier?.name ?? '',
                website_url: supplier?.website_url ?? '',
                customer_number: supplier?.customer_number ?? '',
                order_email: supplier?.order_email ?? '',
                is_active: supplier?.is_active ?? true,
                lock_version: supplier?.lock_version ?? 0,
            }}
        >
            {({ data, errors, set }) => (
                <>
                    <Field label="Name" error={errors.name} required>
                        <Input
                            maxLength={120}
                            value={data.name}
                            onChange={(e) => set('name', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Website"
                        hint="Mit https:// am Anfang."
                        error={errors.website_url}
                    >
                        <Input
                            type="url"
                            maxLength={255}
                            value={data.website_url}
                            onChange={(e) => set('website_url', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Kundennummer"
                        hint="Nummer Ihrer Schule bei diesem Lieferanten."
                        error={errors.customer_number}
                    >
                        <Input
                            maxLength={60}
                            value={data.customer_number}
                            onChange={(e) =>
                                set('customer_number', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="E-Mail für Bestellungen"
                        hint="Allgemeine Adresse der Firma, nicht die einer Person."
                        error={errors.order_email}
                    >
                        <Input
                            type="email"
                            autoComplete="off"
                            maxLength={254}
                            value={data.order_email}
                            onChange={(e) => set('order_email', e.target.value)}
                        />
                    </Field>
                    <Checkbox
                        label="Aktiv"
                        hint="Artikel inaktiver Lieferanten erscheinen nicht im Katalog."
                        error={errors.is_active}
                        checked={data.is_active}
                        onChange={(e) => set('is_active', e.target.checked)}
                    />
                </>
            )}
        </FormDialog>
    );
}
