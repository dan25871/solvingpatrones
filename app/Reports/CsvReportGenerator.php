<?php

namespace App\Reports;

use Illuminate\Support\Collection;

class CsvReportGenerator extends AbstractReportGenerator
{
    protected function format(Collection $orders): string
    {
        $lines = ["id,customer,vendor,total,status"];

        foreach ($orders as $order) {
            $lines[] = implode(',', [
                $order->id,
                $order->customer->user->name ?? '',
                $order->vendor->business_name ?? '',
                $order->total,
                $order->status,
            ]);
        }

        return implode("\n", $lines);
    }

    protected function extension(): string
    {
        return 'csv';
    }
}
