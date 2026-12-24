import { router } from '@inertiajs/react';
import {
    Badge,
    Button,
    Card,
    EmptyState,
    Field,
    Input,
    NativeSelect,
    Pagination,
} from '@eduksx/ui';
import { PackageSearch, Search, ShoppingBasket } from '@eduksx/ui/lucide';
import type { FormEvent } from 'react';
import { useState } from 'react';
import Options, { type Option } from '@/components/options';
import { AmountFields, amountValues } from '@/components/amount-fields';
import FormDialog from '@/components/form-dialog';
import AppLayout from '@/layouts/app-layout';
import { chf, day, percent } from '@/lib/format';

type Product = {
    id: string;
    name: string;
    article_number: string;
    description: string | null;
    type: string;
    category: string;
    supplier: string;
    price_cents: number;
    vat_basis_points: number | null;
    price_checked_on: string | null;
};

/** Warenkorb (ohne Kennung) oder eine eigene Bestellung mit Rückfrage. */
type Target = Option & { pupil_count: number | null };

type Filters = Record<'suche' | 'kategorie' | 'lieferant' | 'art', string>;

const NO_FILTERS: Filters = {
    suche: '',
    kategorie: '',
    lieferant: '',
    art: '',
};

type Props = {
    products: Product[];
    total: number;
    page: number;
    pageCount: number;
    filters: Filters;
    categories: Option[];
    suppliers: Option[];
    types: Option[];
    targets: Target[];
};

/** Nur gesetzte Filter stehen in der Adresse, damit sich eine Suche weitergeben lässt. */
const open = (filters: Filters, page = 1): void =>
    router.get(
        '/katalog',
        Object.fromEntries(
            Object.entries({
                ...filters,
                seite: page > 1 ? String(page) : '',
            }).filter(([, value]) => value !== ''),
        ),
        { preserveState: true },
    );

export default function CatalogPage(props: Props) {
    const { products, total, page, pageCount, filters, targets } = props;
    const [ordering, setOrdering] = useState<Product | null>(null);
    const isFiltered = Object.values(filters).some((value) => value !== '');

    return (
        <AppLayout
            title="Katalog"
            lead="Hard- und Software, die Ihre Schule beschafft. Fehlt etwas, erfassen Sie es im Warenkorb als freien Wunsch."
        >
            {/* neuer Schlüssel: Zurück im Browser zeigt auch in den Feldern die frühere Suche */}
            <FilterForm key={JSON.stringify(filters)} {...props} />
            <p role="status">
                {total === 1 ? '1 Artikel' : `${total} Artikel`}
            </p>
            {products.length === 0 ? (
                <EmptyState
                    icon={<PackageSearch />}
                    title={
                        isFiltered
                            ? 'Nichts gefunden'
                            : 'Der Katalog ist noch leer'
                    }
                    description={
                        isFiltered
                            ? 'Versuchen Sie es mit einem anderen Wort oder weniger Filtern.'
                            : 'Der Einkauf Ihrer Schule erfasst die Artikel.'
                    }
                />
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {products.map((product) => (
                        <li key={product.id}>
                            <ProductCard
                                {...product}
                                onOrder={() => setOrdering(product)}
                            />
                        </li>
                    ))}
                </ul>
            )}
            <Pagination
                page={page}
                pageCount={pageCount}
                onPageChange={(next) => open(filters, next)}
                label="Seiten des Katalogs"
            />
            {ordering ? (
                <OrderDialog
                    product={ordering}
                    targets={targets}
                    onClose={() => setOrdering(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function OrderDialog({
    product,
    targets,
    onClose,
}: {
    product: Product;
    targets: Target[];
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={product.name}
            description={`${chf(product.price_cents)} je Stück, inkl. MWST`}
            url="/bestellungen/positionen"
            saveLabel="Hinzufügen"
            onClose={onClose}
            initial={{
                product_id: product.id,
                order_id: '',
                ...amountValues(),
            }}
        >
            {(form) => (
                <>
                    {targets.length > 1 ? (
                        <Field label="Wohin?" error={form.errors.order_id}>
                            <NativeSelect
                                value={form.data.order_id}
                                onChange={(e) =>
                                    form.set('order_id', e.target.value)
                                }
                            >
                                <Options items={targets} />
                            </NativeSelect>
                        </Field>
                    ) : null}
                    <AmountFields
                        form={form}
                        pupilCount={
                            targets.find(
                                ({ value }) => value === form.data.order_id,
                            )?.pupil_count ?? null
                        }
                    />
                </>
            )}
        </FormDialog>
    );
}

function ProductCard({
    onOrder,
    ...product
}: Product & { onOrder: () => void }) {
    return (
        <Card className="flex h-full flex-col gap-2 p-4">
            <h2 className="font-semibold">{product.name}</h2>
            <p className="flex flex-wrap gap-2">
                <Badge variant="secondary">{product.type}</Badge>
                <Badge variant="outline">{product.category}</Badge>
            </p>
            {product.description ? (
                <p className="whitespace-pre-line">{product.description}</p>
            ) : null}
            <p className="text-sm text-muted-foreground">
                {product.supplier}, Artikel {product.article_number}
            </p>
            <div className="mt-auto pt-2">
                <p className="text-lg font-semibold tabular-nums">
                    {chf(product.price_cents)}
                </p>
                <p className="text-sm text-muted-foreground">
                    inkl.{' '}
                    {product.vat_basis_points === null
                        ? ''
                        : `${percent(product.vat_basis_points)} `}
                    MWST
                    {product.price_checked_on
                        ? `, geprüft am ${day(product.price_checked_on)}`
                        : ''}
                </p>
                <Button
                    className="mt-3"
                    variant="outline"
                    icon={<ShoppingBasket />}
                    aria-label={`${product.name} in den Warenkorb`}
                    onClick={onOrder}
                >
                    In den Warenkorb
                </Button>
            </div>
        </Card>
    );
}

function FilterForm({ filters, categories, suppliers, types }: Props) {
    const [search, setSearch] = useState(filters.suche);
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        open({ ...filters, suche: search });
    };
    const selects = [
        ['kategorie', 'Kategorie', 'Alle Kategorien', categories],
        ['art', 'Art', 'Alle Arten', types],
        ['lieferant', 'Lieferant', 'Alle Lieferanten', suppliers],
    ] as const;

    return (
        <form
            role="search"
            onSubmit={submit}
            className="grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <Field label="Suche nach Name oder Artikelnummer">
                <Input
                    type="search"
                    maxLength={100}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
            </Field>
            {selects.map(([key, label, all, items]) => (
                <Field key={key} label={label}>
                    <NativeSelect
                        value={filters[key]}
                        onChange={(event) =>
                            open({
                                ...filters,
                                suche: search,
                                [key]: event.target.value,
                            })
                        }
                    >
                        <option value="">{all}</option>
                        <Options items={items} />
                    </NativeSelect>
                </Field>
            ))}
            <div className="flex flex-wrap gap-2">
                <Button type="submit" icon={<Search />}>
                    Suchen
                </Button>
                <Button variant="outline" onClick={() => open(NO_FILTERS)}>
                    Zurücksetzen
                </Button>
            </div>
        </form>
    );
}
