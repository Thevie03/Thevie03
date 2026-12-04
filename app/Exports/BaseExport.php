<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

abstract class BaseExport
{
    protected function createSpreadsheet()
    {
        return new Spreadsheet();
    }

    protected function applyHeaderStyle($sheet, $range)
    {
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '366092']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];

        $sheet->getStyle($range)->applyFromArray($headerStyle);
    }

    protected function applyDataStyle($sheet, $range)
    {
        $dataStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ];

        $sheet->getStyle($range)->applyFromArray($dataStyle);
    }

    protected function setHeaders($sheet, $headers)
    {
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }
    }

    /**
     * Écrire une donnée saisie par un utilisateur (nom, description...) en tant que TEXTE.
     * SÉCURITÉ : empêche l'injection de formules (valeurs commençant par = + - @),
     * que setCellValue() interpréterait comme une formule Excel.
     */
    protected function setText($sheet, $coordinate, $value)
    {
        $sheet->setCellValueExplicit($coordinate, (string) ($value ?? ''), DataType::TYPE_STRING);
    }

    public function download($filename)
    {
        $spreadsheet = $this->export();

        $writer = new Xlsx($spreadsheet);

        // Réponse en flux gérée par Laravel (pas de header()/exit qui court-circuitent
        // les middlewares et la sauvegarde de session) ; le nom de fichier est échappé par Symfony
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}


