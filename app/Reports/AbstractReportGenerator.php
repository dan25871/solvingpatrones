<?php

namespace App\Reports;

use Illuminate\Support\Collection;
use App\Support\Logger;

abstract class AbstractReportGenerator
{
    // El esqueleto del algoritmo. final: ninguna subclase puede romper el flujo.
    final public function generate(array $params): string
    {
        $this->validate($params);                        // fijo
        $orders = $this->fetchData($params);             // fijo
        $content = $this->format($orders);              // varía ← abstracto
        $path    = $this->persist($content, $params);   // fijo
        $this->notify($path);                           // fijo
        return $path;
    }

    // ── Pasos fijos ──────────────────────────────────────────────────────────

    protected function validate(array $params): void
    {
        if (empty($params['from']) || empty($params['to'])) {
            throw new \InvalidArgumentException('Date range required.');
        }
    }

    protected function fetchData(array $params): Collection
    {
        return \App\Models\Order::whereBetween('created_at', [$params['from'], $params['to']])
            ->with(['customer.user', 'vendor', 'items'])
            ->get();
    }

    protected function persist(string $content, array $params): string
    {
        $filename = 'report_' . now()->format('Ymd_His') . '.' . $this->extension();
        $path     = storage_path("app/reports/{$filename}");
        file_put_contents($path, $content);
        return $path;
    }

    protected function notify(string $path): void
    {
        $label = strtoupper($this->extension());
        Logger::getInstance()->log("{$label} report generated: " . basename($path));
    }

    // ── Pasos variables (cada subclase implementa solo estos) ────────────────

    abstract protected function format(Collection $orders): string;

    abstract protected function extension(): string;
}
