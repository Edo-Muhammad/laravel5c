<?php

namespace App\Support;

use Dompdf\Dompdf;
use Illuminate\Http\Response;

class Pdf
{
    /** @param array<string, mixed> $data */
    public static function inline(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml(view($view, $data)->render());
        $pdf->setPaper('A4', $orientation);
        $pdf->render();
        $pdf->getCanvas()->page_text(40, $orientation === 'portrait' ? 810 : 565,
            'Dicetak '.now()->format('d-m-Y H:i').' WITA  |  Halaman {PAGE_NUM} dari {PAGE_COUNT}', null, 8, [0.4, 0.4, 0.4]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"$filename\"",
        ]);
    }
}
