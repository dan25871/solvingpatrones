<?php

namespace App\Reports;

use Illuminate\Support\Collection;

class PdfReportGenerator extends AbstractReportGenerator
{
    protected function format(Collection $orders): string
    {
        // Stub: retorna contenido dummy representando un PDF
        return "%PDF-1.4 Report with " . $orders->count() . " orders";
    }

    protected function extension(): string
    {
        return 'pdf';
    }
}
