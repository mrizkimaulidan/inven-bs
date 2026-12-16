<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provide the base class for application HTTP controllers.
 */
abstract class Controller
{
    /**
     * Render and stream a landscape catalog PDF using the shared print view.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    protected function streamCatalogPdf(string $title, array $headers, iterable $rows, string $filename): Response
    {
        return Pdf::loadView('print.catalog', [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->stream($filename);
    }
}
