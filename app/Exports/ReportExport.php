<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/** One sheet per report: title, subtitle, header row, data rows and a totals row. */
class ReportExport extends DefaultValueBinder implements FromArray, WithColumnFormatting, ShouldAutoSize, WithTitle, WithEvents, WithStrictNullComparison, WithCustomValueBinder
{
    private const HEADER_ROW = 4;

    private $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function array(): array
    {
        $columns = $this->report['columns'];
        $out = [
            ['Seed Production Division · ' . $this->report['title']],
            [$this->report['subtitle']],
            [''],
            array_map(function ($c) { return $c[0]; }, array_values($columns)),
        ];

        foreach ($this->report['rows'] as $row) {
            $out[] = $this->line($row, $columns);
        }

        $totals = [];
        $first = true;
        foreach ($columns as $key => [, $kind]) {
            if (array_key_exists($key, $this->report['totals'])) {
                $totals[] = $kind === 'money' ? $this->report['totals'][$key] / 100 : $this->report['totals'][$key];
            } else {
                $totals[] = $first ? 'Total' : '';
            }
            $first = false;
        }
        $out[] = $totals;

        return $out;
    }

    private function line(array $row, array $columns): array
    {
        $line = [];
        foreach ($columns as $key => [, $kind]) {
            $value = $row[$key] ?? null;
            if ($kind === 'money') {
                $value = ((int) $value) / 100;
            } elseif ($kind === 'share') {
                $value = ((float) $value) / 100;
            } elseif ($kind === 'status' && $value) {
                $value = ucwords(strtolower(str_replace('_', ' ', $value)));
            }
            $line[] = $value;
        }

        return $line;
    }

    /** Account and cheque numbers stay text, so Excel keeps every digit and leading zero. */
    public function bindValue(Cell $cell, $value)
    {
        $kinds = array_column(array_values($this->report['columns']), 1);
        $kind = $kinds[Coordinate::columnIndexFromString($cell->getColumn()) - 1] ?? null;
        if ($kind === 'mono' && $value !== null && $value !== '' && $cell->getRow() > self::HEADER_ROW) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        $formats = [];
        $i = 1;
        foreach ($this->report['columns'] as [, $kind]) {
            $letter = Coordinate::stringFromColumnIndex($i++);
            if ($kind === 'money') $formats[$letter] = '#,##0.00';
            if ($kind === 'share') $formats[$letter] = '0.0%';
        }

        return $formats;
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->report['title']), 0, 31);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last = Coordinate::stringFromColumnIndex(count($this->report['columns']));
                $totalRow = self::HEADER_ROW + count($this->report['rows']) + 1;

                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A2')->getFont()->setItalic(true);
                $sheet->getStyle('A' . self::HEADER_ROW . ':' . $last . self::HEADER_ROW)->getFont()->setBold(true);
                $sheet->getStyle('A' . $totalRow . ':' . $last . $totalRow)->getFont()->setBold(true);
                $sheet->freezePane('A' . (self::HEADER_ROW + 1));
            },
        ];
    }
}
