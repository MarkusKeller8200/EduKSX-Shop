import { router } from '@inertiajs/react';
import {
    Alert,
    Button,
    Checkbox,
    Field,
    Input,
    NativeSelect,
    Pagination,
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
    Textarea,
} from '@eduksx/ui';
import { Plus, Search } from '@eduksx/ui/lucide';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormDialog from '@/components/form-dialog';
import InertiaLinks from '@/components/inertia-links';
import Options, { type Option } from '@/components/options';
import AppLayout from '@/layouts/app-layout';
import { chf } from '@/lib/format';

type Product = {
    id: string;
    supplier_id: string;
    category_id: string;
    article_number: string;
    name: string;
    description: string | null;
    product_type: string;
    price: string;
    price_cents: number;
    vat_code: string;
    price_checked_on: string | null;
    is_active: boolean;
    lock_version: number;
    supplier: string;
    category: string;
};

type Lists = {
    categories: Option[];
    suppliers: Option[];
    types: Option[];
    vatCodes: Option[];
    today: string;
};

type Props = Lists & {
    products: Product[];
    search: string;
    total: number;
    page: number;
    pageCount: number;
};

const open = (search: string, page = 1): void =>
    router.get(
        '/einkauf/artikel',
        {
            ...(search ? { suche: search } : {}),
            ...(page > 1 ? { seite: page } : {}),
        },
        { preserveState: true },
    );

export default function ProductsPage(props: Props) {
    const { products, search, total, page, pageCount } = props;
    const [editing, setEditing] = useState<Product | 'new' | null>(null);
    const [term, setTerm] = useState(search);
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        open(term);
    };
    const isReady = props.categories.length > 0 && props.suppliers.length > 0;

    return (
        <AppLayout
            title="Artikel"
            lead="Alle Artikel, auch inaktive. Aktive erscheinen im Katalog."
        >
            {isReady ? (
                <Button
                    className="self-start"
                    icon={<Plus />}
                    onClick={() => setEditing('new')}
                >
                    Artikel anlegen
                </Button>
            ) : (
                <InertiaLinks>
                    <Alert variant="info" title="Zuerst die Grundlagen">
                        Ein Artikel braucht einen{' '}
                        <a className="underline" href="/einkauf/lieferanten">
                            Lieferanten
                        </a>{' '}
                        und eine{' '}
                        <a className="underline" href="/einkauf/kategorien">
                            Kategorie
                        </a>
                        . Haben Sie eine Liste?{' '}
                        <a className="underline" href="/einkauf/import">
                            Der Import
                        </a>{' '}
                        legt beides mit an.
                    </Alert>
                </InertiaLinks>
            )}
            <form
                role="search"
                onSubmit={submit}
                className="flex max-w-xl flex-wrap items-end gap-2"
            >
                <Field
                    label="Suche nach Name oder Artikelnummer"
                    className="min-w-56 flex-1"
                >
                    <Input
                        type="search"
                        maxLength={100}
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                    />
                </Field>
                <Button type="submit" variant="outline" icon={<Search />}>
                    Suchen
                </Button>
            </form>
            <p role="status">
                {total === 1 ? '1 Artikel' : `${total} Artikel`}
            </p>
            <Table scrollLabel="Artikel">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Artikelnummer</TableHead>
                        <TableHead>Lieferant</TableHead>
                        <TableHead>Kategorie</TableHead>
                        <TableHead numeric>Preis inkl. MWST</TableHead>
                        <TableHead>Stand</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {products.length === 0 ? (
                        <TableEmpty colSpan={7}>Keine Artikel.</TableEmpty>
                    ) : null}
                    {products.map((product) => (
                        <TableRow key={product.id}>
                            <TableCell>{product.name}</TableCell>
                            <TableCell>{product.article_number}</TableCell>
                            <TableCell>{product.supplier}</TableCell>
                            <TableCell>{product.category}</TableCell>
                            <TableCell numeric>
                                {chf(product.price_cents)}
                            </TableCell>
                            <TableCell>
                                {product.is_active ? 'Aktiv' : 'Inaktiv'}
                            </TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${product.name} ändern`}
                                    onClick={() => setEditing(product)}
                                >
                                    Ändern
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <Pagination
                page={page}
                pageCount={pageCount}
                onPageChange={(next) => open(search, next)}
                label="Seiten der Artikel"
            />
            {editing ? (
                <ProductDialog
                    {...props}
                    product={editing === 'new' ? undefined : editing}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function ProductDialog({
    product,
    categories,
    suppliers,
    types,
    vatCodes,
    today,
    onClose,
}: Lists & { product?: Product; onClose: () => void }) {
    return (
        <FormDialog
            title={product ? 'Artikel ändern' : 'Artikel anlegen'}
            url="/einkauf/artikel"
            id={product?.id}
            onClose={onClose}
            initial={{
                name: product?.name ?? '',
                supplier_id: product?.supplier_id ?? '',
                article_number: product?.article_number ?? '',
                category_id: product?.category_id ?? '',
                product_type: product?.product_type ?? '',
                price: product?.price ?? '',
                vat_code: product?.vat_code ?? vatCodes[0]?.value ?? '',
                price_checked_on: product
                    ? (product.price_checked_on ?? '')
                    : today,
                description: product?.description ?? '',
                is_active: product?.is_active ?? true,
                lock_version: product?.lock_version ?? 0,
            }}
        >
            {({ data, errors, set }) => {
                const select = (
                    key:
                        | 'supplier_id'
                        | 'category_id'
                        | 'product_type'
                        | 'vat_code',
                    label: string,
                    items: Option[],
                ) => (
                    <Field label={label} error={errors[key]} required>
                        <NativeSelect
                            placeholder="Bitte wählen"
                            value={data[key]}
                            onChange={(e) => set(key, e.target.value)}
                        >
                            <Options items={items} />
                        </NativeSelect>
                    </Field>
                );

                return (
                    <>
                        <Field label="Name" error={errors.name} required>
                            <Input
                                maxLength={160}
                                value={data.name}
                                onChange={(e) => set('name', e.target.value)}
                            />
                        </Field>
                        <div className="grid items-start gap-4 sm:grid-cols-2">
                            {select('supplier_id', 'Lieferant', suppliers)}
                            <Field
                                label="Artikelnummer"
                                error={errors.article_number}
                                required
                            >
                                <Input
                                    maxLength={60}
                                    value={data.article_number}
                                    onChange={(e) =>
                                        set('article_number', e.target.value)
                                    }
                                />
                            </Field>
                            {select('category_id', 'Kategorie', categories)}
                            {select('product_type', 'Art', types)}
                            <Field
                                label="Preis in CHF, inkl. MWST"
                                error={errors.price}
                                required
                            >
                                <Input
                                    inputMode="decimal"
                                    maxLength={20}
                                    value={data.price}
                                    onChange={(e) =>
                                        set('price', e.target.value)
                                    }
                                />
                            </Field>
                            {select('vat_code', 'MWST', vatCodes)}
                            <Field
                                label="Preis geprüft am"
                                error={errors.price_checked_on}
                            >
                                <Input
                                    type="date"
                                    value={data.price_checked_on}
                                    onChange={(e) =>
                                        set('price_checked_on', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                        <Field
                            label="Beschreibung"
                            hint="Alle mit einem Konto lesen sie. Bitte keine Namen von Personen."
                            error={errors.description}
                        >
                            <Textarea
                                rows={3}
                                maxLength={1000}
                                value={data.description}
                                onChange={(e) =>
                                    set('description', e.target.value)
                                }
                            />
                        </Field>
                        <Checkbox
                            label="Aktiv"
                            hint="Inaktive Artikel erscheinen nicht im Katalog."
                            error={errors.is_active}
                            checked={data.is_active}
                            onChange={(e) => set('is_active', e.target.checked)}
                        />
                    </>
                );
            }}
        </FormDialog>
    );
}
