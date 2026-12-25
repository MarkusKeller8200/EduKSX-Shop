<?php

namespace App\Http\Controllers\Api;

use App\Data\PersonalExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Auskunft über die eigenen Daten (API-Standard C9), gleich wie «Meine Daten» in der Oberfläche. */
final class DataExportController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $this->rejectUnknown(array_keys($request->query()), []);

        return $this->json(PersonalExport::handOver($this->me()));
    }
}
