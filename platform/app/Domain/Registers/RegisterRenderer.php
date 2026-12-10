<?php

declare(strict_types=1);

namespace App\Domain\Registers;

use Dompdf\Dompdf;
use Dompdf\Options;

final class RegisterRenderer
{
    /** CSV (UTF-8 BOM, ; kompatibilno s Excelom preko zareza). Celije koje lice na formulu izvoze se kao tekst. */
    public function csv(RegisterDocument $document): string
    {
        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, [$document->stamp], escape: '');
        fputcsv($file, [$this->cell($document->title), $document->templateCode], escape: '');
        foreach ($document->header as [$label, $value]) {
            fputcsv($file, [$this->cell($label), $this->cell($value)], escape: '');
        }
        foreach ($document->sections as $section) {
            fputcsv($file, [], escape: '');
            if ($section['title'] !== null) {
                fputcsv($file, [$this->cell($section['title'])], escape: '');
            }
            fputcsv($file, array_map($this->cell(...), $section['columns']), escape: '');
            foreach ($section['rows'] as $row) {
                fputcsv($file, array_map($this->cell(...), $row), escape: '');
            }
        }
        foreach ($document->notes as $note) {
            fputcsv($file, [], escape: '');
            fputcsv($file, [$this->cell($note)], escape: '');
        }
        rewind($file);
        $out = (string) stream_get_contents($file);
        fclose($file);

        return $out;
    }

    /** PDF A4 (dnevnici i matična knjiga su u pravilniku široke tabele, pa je orijentacija pejzaž). */
    public function pdf(RegisterDocument $document): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', resource_path('views'));

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('registers.pdf', ['document' => $document])->render());
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return (string) $pdf->output();
    }

    private function cell(string $text): string
    {
        return preg_match('/^[\s\x00]*[=+@-]|^[\t\r\n]/u', $text) === 1 ? "'".$text : $text;
    }
}
