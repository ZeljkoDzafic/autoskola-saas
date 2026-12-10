<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Support\Api\OpenApiContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/** Javna dokumentacija integracionog API-ja (B4), generisana iz OpenAPI ugovora: nikad rucno pisana lista, pa ne moze tvrditi ono cega nema u ugovoru. */
final class ApiDocsController
{
    public function index(): View
    {
        $groups = [];
        foreach (OpenApiContract::operations() as $op) {
            $groups[$op['tag'] !== '' ? $op['tag'] : 'api'][] = $op;
        }
        ksort($groups);

        return view('public.api-docs', ['groups' => $groups]);
    }

    public function contract(): Response
    {
        return response((string) file_get_contents(OpenApiContract::servedPath()), 200, ['Content-Type' => 'application/yaml; charset=utf-8']);
    }
}
