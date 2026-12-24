<?php

namespace App\Http\Controllers\Purchasing;

use App\Catalog\ProductImport;
use App\Enums\ProductType;
use App\Enums\VatCode;
use App\Http\Controllers\Controller;
use EduKSX\Core\Spreadsheet\Download;
use EduKSX\Core\Spreadsheet\SpreadsheetException;
use EduKSX\Core\Spreadsheet\SpreadsheetWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Artikel aus einer Datei: zuerst Vorschau, dann übernehmen. */
class ProductImportController extends Controller
{
    private const int MAX_KILOBYTES = 2048;

    /** So viele Zeilen je Liste zeigt die Vorschau; die Zahlen gelten immer für die ganze Datei. */
    private const int SHOWN = 200;

    public function show(): Response
    {
        return $this->page(null);
    }

    public function preview(Request $request): Response
    {
        $import = $this->read($request);
        $row = fn (array $row): array => array_intersect_key($row, ['number' => 1, 'article_number' => 1, 'name' => 1, 'changes' => 1, 'errors' => 1]);

        return $this->page([
            'fingerprint' => $import->fingerprint(),
            'counts' => ['created' => count($import->created), 'updated' => count($import->updated), 'invalid' => count($import->invalid), 'unchanged' => $import->unchanged],
            'created' => array_map($row, array_slice($import->created, 0, self::SHOWN)),
            'updated' => array_map($row, array_slice($import->updated, 0, self::SHOWN)),
            'invalid' => array_map($row, array_slice($import->invalid, 0, self::SHOWN)),
            'newSuppliers' => array_values($import->newSuppliers),
            'newCategories' => array_values($import->newCategories),
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $import = $this->read($request);
        if (! hash_equals($import->fingerprint(), $request->string('fingerprint')->toString())) {
            throw ValidationException::withMessages(['file' => 'Die Datei oder der Katalog hat sich seit der Vorschau geändert. Bitte nochmals prüfen.']);
        }
        $import->apply();
        $created = count($import->created);
        $updated = count($import->updated);

        return redirect()->route('purchasing.artikel')->with('status', "Import übernommen: {$created} neu, {$updated} geändert.");
    }

    public function template(): HttpResponse
    {
        return Download::file(SpreadsheetWriter::csv(array_values(ProductImport::REQUIRED + ProductImport::OPTIONAL), []), 'text/csv; charset=UTF-8', 'artikel-vorlage.csv');
    }

    private function read(Request $request): ProductImport
    {
        $request->validate(['file' => ['required', 'file', 'max:'.self::MAX_KILOBYTES]], [], ['file' => 'Datei']);
        /** @var UploadedFile $file */
        $file = $request->file('file');
        try {
            return ProductImport::read((string) $file->getRealPath(), $file->getClientOriginalName());
        } catch (SpreadsheetException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
    }

    /** @param  array<string, mixed>|null  $preview */
    private function page(?array $preview): Response
    {
        return Inertia::render('einkauf/import', [
            'preview' => $preview,
            'required' => array_values(ProductImport::REQUIRED),
            'optional' => array_values(ProductImport::OPTIONAL),
            'types' => array_column($this->choices(ProductType::cases()), 'label'),
            'vatCodes' => array_column($this->choices(VatCode::cases()), 'label'),
            'maxRows' => ProductImport::MAX_ROWS,
            'maxBytes' => self::MAX_KILOBYTES * 1024,
        ]);
    }
}
