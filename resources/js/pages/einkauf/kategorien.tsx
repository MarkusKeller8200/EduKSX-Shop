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
import Options from '@/components/options';
import AppLayout from '@/layouts/app-layout';

type Category = {
    id: string;
    name: string;
    path: string;
    parent_id: string | null;
    position: number;
    product_count: number;
    lock_version: number;
};

export default function CategoriesPage({
    categories,
}: {
    categories: Category[];
}) {
    const [editing, setEditing] = useState<Category | 'new' | null>(null);

    return (
        <AppLayout
            title="Kategorien"
            lead="Ordnung des Katalogs in höchstens zwei Ebenen."
        >
            <Button
                className="self-start"
                icon={<Plus />}
                onClick={() => setEditing('new')}
            >
                Kategorie anlegen
            </Button>
            <Table scrollLabel="Kategorien">
                <TableHeader>
                    <TableRow>
                        <TableHead>Kategorie</TableHead>
                        <TableHead numeric>Reihenfolge</TableHead>
                        <TableHead numeric>Artikel</TableHead>
                        <TableHead>Aktion</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {categories.length === 0 ? (
                        <TableEmpty colSpan={4}>
                            Noch keine Kategorien.
                        </TableEmpty>
                    ) : null}
                    {categories.map((category) => (
                        <TableRow key={category.id}>
                            <TableCell>{category.path}</TableCell>
                            <TableCell numeric>{category.position}</TableCell>
                            <TableCell numeric>
                                {category.product_count}
                            </TableCell>
                            <TableCell>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`${category.name} ändern`}
                                    onClick={() => setEditing(category)}
                                >
                                    Ändern
                                </Button>
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {editing ? (
                <CategoryDialog
                    category={editing === 'new' ? undefined : editing}
                    categories={categories}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function CategoryDialog({
    category,
    categories,
    onClose,
}: {
    category?: Category;
    categories: Category[];
    onClose: () => void;
}) {
    const parents = categories.filter(
        ({ id, parent_id }) => parent_id === null && id !== category?.id,
    );

    return (
        <FormDialog
            title={category ? 'Kategorie ändern' : 'Kategorie anlegen'}
            url="/einkauf/kategorien"
            id={category?.id}
            onClose={onClose}
            initial={{
                name: category?.name ?? '',
                parent_id: category?.parent_id ?? '',
                position: String(category?.position ?? 0),
                lock_version: category?.lock_version ?? 0,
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
                    <Field label="Gehört zu" error={errors.parent_id}>
                        <NativeSelect
                            value={data.parent_id}
                            onChange={(e) => set('parent_id', e.target.value)}
                        >
                            <option value="">Nichts (Hauptkategorie)</option>
                            <Options
                                items={parents.map(({ id, name }) => ({
                                    value: id,
                                    label: name,
                                }))}
                            />
                        </NativeSelect>
                    </Field>
                    <Field
                        label="Reihenfolge"
                        hint="Kleine Zahlen stehen zuerst, gleiche nach Alphabet."
                        error={errors.position}
                        required
                    >
                        <Input
                            inputMode="numeric"
                            maxLength={4}
                            value={data.position}
                            onChange={(e) => set('position', e.target.value)}
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
