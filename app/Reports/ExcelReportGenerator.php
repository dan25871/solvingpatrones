<?php

namespace App\Reports;

use Illuminate\Support\Collection;

class ExcelReportGenerator extends AbstractReportGenerator
{
    protected function format(Collection $orders): string
    {
        // Stub: retorna contenido binario dummy representando un xlsx
        return "PK\x03\x04Excel stub with " . $orders->count() . " orders";
    }

    protected function extension(): string
    {
        return 'xlsx';
    }
}
