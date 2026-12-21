<?php

namespace App\Support\Export;

use App\Http\Middleware\SetLocale;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A real Excel file (.xlsx), streamed: title lines, a bold header row, rows with true numbers, a bold total row. */
class Sheet
{
    private const GREEN = '15803D';

    private const RED = 'DC2626';

    /**
     * @param  list<string>  $meta  lines above the table
     * @param  list<string>  $head
     * @param  iterable<list<mixed>>  $rows  numbers as int/float so Excel can sum them
     * @param  list<mixed>|null  $foot
     * @param  list<int>  $widths  column widths in characters
     * @param  array<int,string>  $tones  column => credit (green), debit (red), signed (by sign), word (by the sign of the column before)
     * @param  int  $boldLast  how many of the last rows are totals
     * @param  array{col?:int,cols?:list<int>}  $unit  col: the column that holds each row's currency code; cols: the amount columns shown with it ("1,500.00 AFN", still a number)
     */
    public static function download(string $name, array $meta, array $head, iterable $rows, ?array $foot = null, array $widths = [], array $tones = [], int $boldLast = 0, array $unit = []): StreamedResponse
    {
        $file = preg_replace('/[^\pL\pN\-_ .]+/u', '', $name).'.xlsx';
        $rtl = SetLocale::isRtl();

        return response()->streamDownload(function () use ($meta, $head, $rows, $foot, $widths, $rtl, $tones, $boldLast, $unit) {
            $options = new Options;
            foreach ($widths as $i => $w) {
                $options->setColumnWidth($w, $i + 1);
            }
            $writer = new Writer($options);
            $writer->openToFile('php://output');
            $writer->getCurrentSheet()->setName('Sheet1');
            $writer->getCurrentSheet()->setSheetView((new SheetView)->withRightToLeft($rtl)->withFreezeRow(count($meta) + 3));
            $row = fn (array $values, ?Style $style = null) => new Row(array_values(array_map(fn ($v) => Cell::fromValue($v ?? '', $style), $values)));
            $bold = new Style(fontBold: true);
            foreach ($meta as $i => $line) {
                $writer->addRow($row([$line], $i === 0 ? new Style(fontBold: true, fontSize: 14) : null));
            }
            $writer->addRow($row(['']));
            $writer->addRow(new Row(array_map(fn ($v, $i) => Cell::fromValue($v ?? '', new Style(fontBold: true, backgroundColor: 'E2EEF1',
                fontColor: match ($tones[$i] ?? '') {
                    'credit' => self::GREEN, 'debit' => self::RED, default => Style::DEFAULT_FONT_COLOR
                })), array_values($head), array_keys(array_values($head)))));
            // green for credit, red for debit; a signed figure is written without its minus and coloured by its side
            $styles = [];
            $style = function (string $tone, bool $strong, string $code = '') use (&$styles): ?Style {
                $key = $tone.($strong ? 'b' : '').$code;
                if (array_key_exists($key, $styles)) {
                    return $styles[$key];
                }
                $format = $code !== '' ? '#,##0.00 "'.preg_replace('/[^A-Za-z]/', '', $code).'"' : null;
                $colour = $tone === 'credit' ? self::GREEN : ($tone === 'debit' ? self::RED : Style::DEFAULT_FONT_COLOR);

                return $styles[$key] = ($tone !== '' || $strong || $format)
                    ? new Style(fontBold: $tone !== '' || $strong, fontColor: $colour, backgroundColor: $strong ? 'E2EEF1' : null, format: $format)
                    : null;
            };
            $coloured = function (array $r, bool $strong) use ($tones, $style, $unit): Row {
                $r = array_values($r);
                $code = isset($unit['col']) ? (string) ($r[$unit['col']] ?? '') : '';
                $cells = [];
                foreach ($r as $i => $v) {
                    $tone = match ($tones[$i] ?? '') {
                        'credit' => $v === '-' ? '' : 'credit', 'debit' => $v === '-' ? '' : 'debit',
                        'signed' => is_numeric($v) && (float) $v != 0.0 ? ((float) $v > 0 ? 'credit' : 'debit') : '',
                        'word' => is_numeric($r[$i - 1] ?? null) && (float) $r[$i - 1] != 0.0 ? ((float) $r[$i - 1] > 0 ? 'credit' : 'debit') : '',
                        default => '',
                    };
                    $withCode = $code !== '' && in_array($i, $unit['cols'] ?? [], true) && is_numeric($v) ? $code : '';
                    $cells[] = Cell::fromValue(($tones[$i] ?? '') === 'signed' && is_numeric($v) ? abs((float) $v) : ($v ?? ''), $style($tone, $strong, $withCode));
                }

                return new Row($cells);
            };
            $rows = is_array($rows) ? $rows : iterator_to_array($rows);
            $n = count($rows);
            foreach (array_values($rows) as $i => $r) {
                $writer->addRow($coloured($r, $i >= $n - $boldLast));
            }
            if ($foot) {
                $writer->addRow($coloured($foot, true));
            }
            $writer->close();
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** A decimal string as a number for Excel, empty when zero and $blankZero. */
    public static function num(mixed $v, bool $blankZero = false): float|string
    {
        $f = (float) $v;

        return $blankZero && $f == 0.0 ? '' : $f;
    }
}
