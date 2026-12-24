<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\VatRate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;

/** Katalog, Pflege und Import (KONZEPT-SHOP Kapitel 3 bis 5, #21); alle Firmen und Artikel sind erfunden. */
final class CatalogTest extends ShopTestCase
{
    private const string HEADER = 'Artikelnummer;Name;Lieferant;Kategorie;Art;Preis inkl. MWST;MWST;Aktiv';

    public function test_einkauf_legt_alles_an_und_der_artikel_erscheint_im_katalog(): void
    {
        $this->signedIn(Role::Editor);
        $this->post('/einkauf/lieferanten', ['name' => 'Muster Informatik AG', 'website_url' => 'https://informatik.example', 'order_email' => 'bestellung@informatik.example', 'is_active' => true])->assertSessionHasNoErrors();
        $this->post('/einkauf/kategorien', ['name' => 'Geräte', 'parent_id' => null, 'position' => 1])->assertSessionHasNoErrors();
        $parent = ProductCategory::query()->sole();
        $this->post('/einkauf/kategorien', ['name' => 'Notebooks', 'parent_id' => $parent->id, 'position' => 1])->assertSessionHasNoErrors();
        $category = ProductCategory::query()->where('name', 'Notebooks')->sole();
        $this->post('/einkauf/artikel', $this->form(Supplier::query()->sole(), $category, ['price' => "1'299.90"]))->assertSessionHasNoErrors();

        $this->get('/katalog?suche=NOTEBOOK+nb-14&kategorie='.$parent->id)->assertInertia(fn (Page $page) => $page->component('katalog')
            ->where('total', 1)->where('products.0.price_cents', 129990)->where('products.0.vat_basis_points', 810)
            ->where('products.0.supplier', 'Muster Informatik AG')->missing('products.0.customer_number'));
        // wer gehandelt hat, steht nur in actor_id, nie in den Werten
        $this->assertSame([], DB::table('data_changes')->where('subject_type', 'products')->pluck('changes')->filter(fn (mixed $changes): bool => str_contains((string) $changes, (string) auth()->id()))->all());
        $this->assertSame(4, DB::table('data_changes')->whereIn('subject_type', ['suppliers', 'product_categories', 'products'])->where('action', 'created')->count());
    }

    public function test_lesende_suchen_und_filtern_aber_aendern_nichts(): void
    {
        [$supplier, $category] = $this->base();
        $this->product($supplier, $category);
        $this->product($supplier, $category, ['article_number' => 'SW-1', 'name' => 'Zeichenprogramm 100%', 'product_type' => 'software']);
        $this->product($supplier, $category, ['article_number' => 'ALT-1', 'name' => 'Altes Notebook', 'is_active' => false]);
        $this->signedIn(Role::Reader);

        $names = fn (string $query): array => array_column($this->get('/katalog?'.$query)->assertOk()->inertiaProps('products'), 'name');
        $this->assertSame(['Notebook 14 Zoll', 'Zeichenprogramm 100%'], $names(''));
        $this->assertSame(['Zeichenprogramm 100%'], $names('art=software'));
        $this->assertSame(['Zeichenprogramm 100%'], $names('suche=0%25'));
        $this->assertSame([], $names('suche=1_0'));
        $this->assertSame([], $names('lieferant='.str()->uuid7()));
        $this->assertCount(2, $names('kategorie=unsinn&art=unsinn&seite=1'));

        foreach (['artikel', 'kategorien', 'lieferanten', 'mwst', 'import', 'import/vorlage'] as $path) {
            $this->get("/einkauf/{$path}")->assertForbidden();
        }
        foreach (['artikel', 'kategorien', 'lieferanten', 'mwst', 'import', 'import/uebernehmen'] as $path) {
            $this->post("/einkauf/{$path}")->assertForbidden();
        }
        foreach (['artikel' => Product::query()->value('id'), 'kategorien' => $category->id, 'lieferanten' => $supplier->id, 'mwst' => VatRate::query()->value('id')] as $path => $id) {
            $this->put("/einkauf/{$path}/{$id}", ['name' => 'Geändert'])->assertForbidden();
        }

        $supplier->update(['is_active' => false]);
        $this->assertSame([], $names(''));
    }

    public function test_ohne_anmeldung_gibt_es_keinen_katalog(): void
    {
        $this->get('/katalog')->assertRedirect('/anmelden');
        $this->get('/einkauf/artikel')->assertRedirect('/anmelden');
    }

    public function test_schulen_sehen_und_benutzen_nur_ihren_katalog(): void
    {
        $there = $this->otherOrganization();
        [$foreignSupplier, $foreignCategory] = $this->base($there);
        $foreign = $this->product($foreignSupplier, $foreignCategory, ['organization_id' => $there->id, 'name' => 'Fremder Artikel']);
        [$supplier, $category] = $this->base();
        $this->signedIn(Role::Editor);

        $this->assertStringNotContainsString('Fremder Artikel', (string) $this->get('/katalog')->getContent());
        $this->get('/einkauf/artikel')->assertInertia(fn (Page $page) => $page->where('total', 0)->has('suppliers', 1)->has('categories', 1));
        $this->put("/einkauf/artikel/{$foreign->id}", $this->form($supplier, $category))->assertNotFound();
        $this->put("/einkauf/lieferanten/{$foreignSupplier->id}", ['name' => 'X', 'is_active' => true])->assertNotFound();
        $this->put("/einkauf/kategorien/{$foreignCategory->id}", ['name' => 'X', 'position' => 0])->assertNotFound();
        $this->post('/einkauf/artikel', $this->form($foreignSupplier, $foreignCategory))->assertSessionHasErrors(['supplier_id', 'category_id']);
        $this->post('/einkauf/kategorien', ['name' => 'Neu', 'parent_id' => $foreignCategory->id, 'position' => 0])->assertSessionHasErrors('parent_id');

        // auch die Datenbank verbindet nie zwei Schulen
        $this->expectExceptionMessage('products_organization_id_supplier_id_foreign');
        $this->product($foreignSupplier, $category);
    }

    public function test_artikel_werden_geprueft(): void
    {
        [$supplier, $category] = $this->base();
        $product = $this->product($supplier, $category);
        $this->signedIn(Role::Editor);

        foreach (['12.345', '-5', '1,299.90', 'gratis', '1000000.01', ''] as $price) {
            $this->post('/einkauf/artikel', $this->form($supplier, $category, ['article_number' => 'N-1', 'price' => $price]))->assertSessionHasErrors('price');
        }
        $this->post('/einkauf/artikel', $this->form($supplier, $category))->assertSessionHasErrors(['article_number' => 'Diese Artikelnummer gibt es bei diesem Lieferanten schon.']);
        $this->post('/einkauf/artikel', $this->form($supplier, $category, ['name' => '', 'product_type' => 'teaching_material']))->assertSessionHasErrors(['name' => '«Name» fehlt noch.', 'product_type' => '«Art»: Diesen Wert gibt es hier nicht.']);
        $this->post('/einkauf/lieferanten', ['name' => 'muster informatik ag', 'website_url' => 'javascript:alert(1)', 'is_active' => true])->assertSessionHasErrors(['name', 'website_url']);

        $this->put("/einkauf/artikel/{$product->id}", $this->form($supplier, $category, ['price' => '999', 'lock_version' => 1]))->assertSessionHasNoErrors();
        $this->put("/einkauf/artikel/{$product->id}", $this->form($supplier, $category, ['price' => '1', 'lock_version' => 1]))->assertRedirect()->assertSessionHasErrors('lock_version');
        $this->assertSame(99900, $product->refresh()->price_cents);
    }

    public function test_kategorien_haben_hoechstens_zwei_ebenen(): void
    {
        $this->signedIn(Role::Editor);
        $parent = ProductCategory::query()->create(['name' => 'Geräte']);
        $child = ProductCategory::query()->create(['name' => 'Notebooks', 'parent_id' => $parent->id]);
        $other = ProductCategory::query()->create(['name' => 'Programme']);

        $this->post('/einkauf/kategorien', ['name' => 'Klein', 'parent_id' => $child->id, 'position' => 0])->assertSessionHasErrors('parent_id');
        $this->put("/einkauf/kategorien/{$parent->id}", ['name' => 'Geräte', 'parent_id' => $parent->id, 'position' => 0])->assertSessionHasErrors('parent_id');
        $this->put("/einkauf/kategorien/{$parent->id}", ['name' => 'Geräte', 'parent_id' => $other->id, 'position' => 0])->assertSessionHasErrors('parent_id');
        $this->get('/einkauf/kategorien')->assertInertia(fn (Page $page) => $page->where('categories.1.path', 'Geräte › Notebooks'));
    }

    public function test_neuer_mwst_satz_beendet_den_bisherigen(): void
    {
        $this->travelTo('2026-12-30 12:00');
        $this->signedIn(Role::Editor);
        $this->post('/einkauf/mwst', ['code' => 'standard', 'rate' => '8,5', 'valid_from' => '2024-01-01'])->assertSessionHasErrors('valid_from');
        $this->post('/einkauf/mwst', ['code' => 'standard', 'rate' => '8,5', 'valid_from' => '2027-01-01'])->assertSessionHasNoErrors();
        $this->assertSame(['reduced' => 260, 'standard' => 810], collect(VatRate::current())->sortKeys()->all());

        $rate = VatRate::query()->where('valid_from', '2027-01-01')->sole();
        $this->put("/einkauf/mwst/{$rate->id}", ['rate' => '8.6', 'lock_version' => 1])->assertSessionHasNoErrors();
        $this->put("/einkauf/mwst/{$rate->id}", ['rate' => '101', 'lock_version' => 2])->assertSessionHasErrors('rate');
        $this->assertSame(860, $rate->refresh()->rate_basis_points);

        // der Tag richtet sich nach der Ortszeit: 23.30 Uhr UTC ist in Zürich schon der 1. Januar
        $this->travelTo('2026-12-31 23:30');
        $this->assertSame(860, VatRate::current()['standard']);

        // Einrichten ändert Bestehendes nie
        Artisan::call('shop:einrichten');
        $this->assertSame(3, VatRate::query()->count());
    }

    public function test_import_zeigt_zuerst_neu_geaendert_und_fehlerhaft(): void
    {
        [$supplier, $category] = $this->base();
        $changed = $this->product($supplier, $category, ['price_checked_on' => '2026-01-05']);
        $this->product($supplier, $category, ['article_number' => 'GLEICH-1', 'name' => 'Unverändert']);
        $this->signedIn(Role::Editor);
        $csv = $this->csv(
            'NB-14;Notebook 14 Zoll;muster informatik ag;Geräte;Hardware;1199.00;Normalsatz;ja',
            'GLEICH-1;Unverändert;Muster Informatik AG;Geräte;Hardware;1299.90;Normalsatz;ja',
            "MA-1;Maus;Beispiel Technik GmbH;Eingabe;Zubehör;CHF 1'020.–;Normalsatz;",
            'MA-1;Maus doppelt;Beispiel Technik GmbH;Eingabe;Zubehör;20;Normalsatz;ja',
            ';Ohne Nummer;Muster Informatik AG;Geräte;Möbel;gratis;Normalsatz;vielleicht',
        );

        $response = $this->post('/einkauf/import', ['file' => $csv])->assertOk();
        $preview = $response->inertiaProps('preview');
        $this->assertSame(['created' => 1, 'updated' => 1, 'invalid' => 2, 'unchanged' => 1], $preview['counts']);
        $this->assertSame([['Beispiel Technik GmbH'], ['Eingabe']], [$preview['newSuppliers'], $preview['newCategories']]);
        $this->assertContains(['field' => 'Preis inkl. MWST', 'old' => 'CHF 1299.90', 'new' => 'CHF 1199.00'], $preview['updated'][0]['changes']);
        $this->assertCount(4, $preview['invalid'][1]['errors']);
        $this->assertSame([129990, 2, 1], [$changed->refresh()->price_cents, Product::query()->count(), Supplier::query()->count()], 'Die Vorschau speichert nichts');

        $this->post('/einkauf/import/uebernehmen', ['file' => $csv, 'fingerprint' => $preview['fingerprint']])->assertRedirect('/einkauf/artikel')->assertSessionHas('status', 'Import übernommen: 1 neu, 1 geändert.');
        $this->assertSame(119900, $changed->refresh()->price_cents);
        $this->assertGreaterThan('2026-12-01', $changed->price_checked_on, 'Neuer Preis ohne Datum gilt ab heute als geprüft');
        $mouse = Product::query()->where('article_number', 'MA-1')->sole();
        $this->assertSame([102000, 'Beispiel Technik GmbH', 'Eingabe', true], [$mouse->price_cents, $mouse->supplier->name, $mouse->category->name, $mouse->is_active]);

        // nochmals dieselbe Datei: nichts Neues
        $again = $this->post('/einkauf/import', ['file' => $csv])->inertiaProps('preview');
        $this->assertSame(['created' => 0, 'updated' => 0, 'invalid' => 2, 'unchanged' => 3], $again['counts']);
    }

    public function test_import_uebernimmt_nur_was_die_vorschau_zeigte(): void
    {
        [$supplier, $category] = $this->base();
        $product = $this->product($supplier, $category);
        $this->signedIn(Role::Editor);
        $csv = $this->csv('NB-14;Notebook 14 Zoll;Muster Informatik AG;Geräte;Hardware;1199.00;Normalsatz;ja');
        $fingerprint = $this->post('/einkauf/import', ['file' => $csv])->inertiaProps('preview.fingerprint');

        $product->update(['price_cents' => 100]);
        $this->post('/einkauf/import/uebernehmen', ['file' => $csv, 'fingerprint' => $fingerprint])->assertSessionHasErrors('file');
        $this->post('/einkauf/import/uebernehmen', ['file' => $csv])->assertSessionHasErrors('file');
        $this->assertSame(100, $product->refresh()->price_cents);
    }

    public function test_import_weist_unbrauchbare_dateien_ab(): void
    {
        $this->signedIn(Role::Editor);
        $this->post('/einkauf/import')->assertSessionHasErrors(['file' => '«Datei» fehlt noch.']);
        $this->post('/einkauf/import', ['file' => UploadedFile::fake()->createWithContent('liste.pdf', 'x')])->assertSessionHasErrors('file');
        $this->post('/einkauf/import', ['file' => UploadedFile::fake()->createWithContent('liste.csv', "Name;MWST\nX;Y")])
            ->assertSessionHasErrors(['file' => 'Diese Spalten fehlen: Artikelnummer, Lieferant, Kategorie, Art, Preis inkl. MWST.']);
        $this->assertStringContainsString('Artikelnummer;Name;Lieferant', (string) $this->get('/einkauf/import/vorlage')->assertOk()->getContent());
    }

    private function csv(string ...$lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('artikel.csv', implode("\r\n", [self::HEADER, ...$lines]));
    }

    /** @return array{Supplier, ProductCategory} */
    private function base(?Organization $organization = null): array
    {
        $owner = $organization === null ? [] : ['organization_id' => $organization->id];

        return [Supplier::query()->create(['name' => 'Muster Informatik AG', ...$owner]), ProductCategory::query()->create(['name' => 'Geräte', ...$owner])];
    }

    /** @param  array<string, mixed>  $values */
    private function product(Supplier $supplier, ProductCategory $category, array $values = []): Product
    {
        return Product::query()->create([
            'supplier_id' => $supplier->id, 'category_id' => $category->id, 'article_number' => 'NB-14', 'name' => 'Notebook 14 Zoll',
            'product_type' => 'hardware', 'price_cents' => 129990, 'vat_code' => 'standard', ...$values,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function form(Supplier $supplier, ProductCategory $category, array $values = []): array
    {
        return [
            'supplier_id' => $supplier->id, 'category_id' => $category->id, 'article_number' => 'NB-14', 'name' => 'Notebook 14 Zoll',
            'description' => null, 'product_type' => 'hardware', 'price' => '1299.90', 'vat_code' => 'standard', 'price_checked_on' => '2026-12-24', 'is_active' => true, ...$values,
        ];
    }
}
