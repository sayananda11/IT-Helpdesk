<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TicketReportCategory extends Model
{
    protected $fillable = [
        'name',
        'priority',
    ];

    public static function options(): Collection
    {
        if (! Schema::hasTable('ticket_report_categories')) {
            return collect(self::defaultOptions())->map(fn (array $category): array => self::withPriorityLabel($category));
        }

        $options = self::query()
            ->orderByRaw("CASE priority WHEN 'P1' THEN 1 WHEN 'P2' THEN 2 WHEN 'P3' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get(['name', 'priority'])
            ->map(fn (TicketReportCategory $category): array => self::withPriorityLabel([
                'name' => $category->name,
                'priority' => $category->priority,
            ]));

        return $options->isNotEmpty() ? $options : collect(self::defaultOptions());
    }

    public static function priorityFor(?string $report): string
    {
        $report = trim((string) $report);

        return self::options()->firstWhere('name', $report)['priority'] ?? 'P4';
    }

    public static function defaultOptions(): array
    {
        return [
            ['name' => 'PC down', 'priority' => 'P1'],
            ['name' => 'Pelanggaran keamanan', 'priority' => 'P1'],
            ['name' => 'Kendala aplikasi', 'priority' => 'P2'],
            ['name' => 'Antrean email', 'priority' => 'P2'],
            ['name' => 'Upgrade spare part', 'priority' => 'P3'],
            ['name' => 'Instalasi perangkat lunak', 'priority' => 'P4'],
            ['name' => 'Permintaan akses', 'priority' => 'P4'],
            ['name' => 'Lainnya', 'priority' => 'P4'],
        ];
    }

    private static function withPriorityLabel(array $category): array
    {
        return $category + [
            'priority_label' => Ticket::PRIORITIES[$category['priority']]['label'] ?? Ticket::PRIORITIES['P4']['label'],
        ];
    }
}
