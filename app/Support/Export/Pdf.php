<?php

namespace App\Support\Export;

use App\Http\Middleware\SetLocale;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\Response;

/** PDF files with mPDF: Vazirmatn for Pashto, Dari and English, right-to-left when the language is. */
class Pdf
{
    public static function make(string|array $format = 'A4', string $orientation = 'P', array $margins = [12, 12, 14, 16]): Mpdf
    {
        $dirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fonts = (new FontVariables)->getDefaults()['fontdata'];
        $tmp = storage_path('framework/cache/mpdf');
        is_dir($tmp) || @mkdir($tmp, 0775, true);

        $pdf = new Mpdf([
            'mode' => 'utf-8', 'format' => $format, 'orientation' => $orientation, 'tempDir' => $tmp,
            'fontDir' => array_merge($dirs, [resource_path('fonts')]),
            'fontdata' => $fonts + ['vazirmatn' => ['R' => 'Vazirmatn-Regular.ttf', 'B' => 'Vazirmatn-Bold.ttf', 'useOTL' => 0xFF, 'useKashida' => 75]],
            'default_font' => 'vazirmatn', 'default_font_size' => 9.5,
            'margin_left' => $margins[0], 'margin_right' => $margins[1], 'margin_top' => $margins[2], 'margin_bottom' => $margins[3],
            'autoScriptToLang' => false, 'autoLangToFont' => false,
            'useSubstitutions' => true, 'backupSubsFont' => ['dejavusans'], // arrows and symbols Vazirmatn lacks
        ]);
        $pdf->SetDirectionality(SetLocale::isRtl() ? 'rtl' : 'ltr');
        $pdf->SetCreator('SarafBook');

        return $pdf;
    }

    /**
     * Keep a left-to-right value (a date, a phone, an amount with its code) in one piece on a right-to-left page.
     * Text with Arabic letters is left alone.
     */
    public static function ltr(mixed $v): string
    {
        $v = (string) $v;
        if ($v === '') {
            return $v;
        }
        if (! preg_match('/\p{Arabic}/u', $v)) {
            return "\u{200E}".$v."\u{200E}";
        }

        // mixed text: keep each left-to-right run ("+93 700 123 456", "1,630 USD → 108,440 AFN", "#17615") together
        // (short runs get no-break spaces: a run split over two lines would be put in the wrong order)
        return preg_replace_callback('/[A-Za-z0-9+#$][A-Za-z0-9+#$.,:\/\- →]*[A-Za-z0-9]/u',
            fn ($m) => "\u{200E}".(mb_strlen($m[0]) <= 26 ? str_replace(' ', "\u{00A0}", $m[0]) : $m[0])."\u{200E}", $v);
    }

    /** Render a Blade view to a PDF response (shown in the browser; ?download=1 saves it). */
    public static function view(string $view, array $data, string $name, string|array $format = 'A4', string $orientation = 'P', bool $footer = true): Response
    {
        $pdf = self::make($format, $orientation, $footer ? [12, 12, 14, 16] : [6, 6, 6, 6]);
        $pdf->SetTitle($name);
        if ($footer) {
            $by = auth()->user()?->name;
            $printed = __('Printed on :date', ['date' => self::ltr(now()->cal(true))]).($by ? ' · '.e($by) : '');
            $pdf->SetHTMLFooter('<table width="100%" style="font-size:8pt;color:#56656B;border-top:0.2mm solid #DCE4E8"><tr><td style="padding-top:2mm">'.$printed.'</td><td align="center" style="padding-top:2mm">'.e($data['company'] ?? '').'</td><td style="padding-top:2mm;text-align:'.(SetLocale::isRtl() ? 'left' : 'right').'">{PAGENO} / {nbpg}</td></tr></table>');
        }
        if (request()->boolean('print')) {
            $pdf->SetJS('this.print();'); // the Print button opens this paper and the printer dialog with it
        }
        $pdf->WriteHTML(view($view, $data)->render());
        $file = preg_replace('/[^\pL\pN\-_ .]+/u', '', $name).'.pdf';

        return response($pdf->Output($file, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (request()->boolean('download') ? 'attachment' : 'inline').'; filename="export.pdf"; filename*=UTF-8\'\''.rawurlencode($file),
        ]);
    }
}
