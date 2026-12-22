<?php

namespace App\Services\Pdf;

class ReceiptPdf
{
    private const PAGE_WIDTH_MM = 210;

    private const LEFT = 25;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(array $data): string
    {
        $pdf = new SimplePdf;
        $y = 18;

        $pdf->fillRect(15, 12, 180, 24, 0.94);
        $pdf->setFont(18, true);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y, (string) $data['schoolName']);
        $pdf->setFont(9, false);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y + 7, 'Gestion de la scolarité');
        $pdf->setFont(12, true);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y + 15, 'REÇU DE PAIEMENT');

        $pdf->setLineWidth(0.5);
        $pdf->rect(15, 42, 180, 18);
        $pdf->setFont(9, false);
        $pdf->text(20, 49, 'N° DE REÇU');
        $pdf->text(115, 49, 'ANNÉE SCOLAIRE');
        $pdf->setFont(12, true);
        $pdf->text(20, 55, (string) $data['payment']->receipt_number);
        $pdf->text(115, 55, (string) $data['year']->label);

        $pdf->setFont(10, true);
        $pdf->text(15, 71, 'INFORMATIONS DE L\'ÉLÈVE');
        $pdf->setLineWidth(0.3);
        $pdf->rect(15, 76, 180, 34);
        $pdf->setFont(9, false);
        $pdf->text(20, 83, 'Élève');
        $pdf->text(20, 92, 'Matricule');
        $pdf->text(108, 83, 'Classe');
        $pdf->text(108, 92, 'Date du versement');
        $pdf->setFont(11, true);
        $pdf->text(20, 88, $data['student']->fullName());
        $pdf->text(20, 97, (string) $data['student']->matricule);
        $pdf->text(108, 88, $data['class']->name);
        $pdf->text(108, 97, $data['payment']->paid_on->format('d/m/Y'));

        $pdf->setFont(10, true);
        $pdf->text(15, 118, 'DÉTAIL DU VERSEMENT');
        $pdf->fillRect(15, 123, 180, 10, 0.88);
        $pdf->setFont(9, true);
        $pdf->text(20, 130, 'Libellé');
        $pdf->text(155, 130, 'Montant');

        $pdf->setFont(10, false);
        $pdf->text(20, 142, 'Montant versé');
        $pdf->setFont(13, true);
        $pdf->text(150, 142, number_format($data['payment']->amount, 0, ',', ' ').' FCFA');
        $pdf->setLineWidth(0.3);
        $pdf->line(15, 147, 195, 147);

        $pdf->setFont(10, false);
        $pdf->text(20, 155, 'Moyen de paiement');
        $pdf->setFont(10, true);
        $pdf->text(115, 155, ucfirst(str_replace('_', ' ', $data['payment']->method)));
        $pdf->setLineWidth(0.3);
        $pdf->line(15, 160, 195, 160);

        $pdf->setFont(10, false);
        $pdf->text(20, 168, 'Frais de scolarité');
        $pdf->text(150, 168, number_format($data['tuitionFee'], 0, ',', ' ').' FCFA');
        $pdf->setLineWidth(0.3);
        $pdf->line(15, 173, 195, 173);

        $pdf->text(20, 181, 'Total versé à ce jour');
        $pdf->text(150, 181, number_format($data['paid'], 0, ',', ' ').' FCFA');
        $pdf->setLineWidth(0.3);
        $pdf->line(15, 186, 195, 186);

        $pdf->fillRect(15, 191, 180, 18, 0.94);
        $pdf->setFont(11, true);
        $pdf->text(20, 198, 'SOLDE RESTANT');
        $pdf->text(150, 198, number_format($data['balance'], 0, ',', ' ').' FCFA');

        $pdf->setFont(9, false);
        $pdf->text(15, 222, 'Signature du comptable');
        $pdf->line(15, 238, 75, 238);
        $pdf->text(135, 222, 'Cachet de l’établissement');
        $pdf->line(135, 238, 195, 238);

        $pdf->setLineWidth(0.3);
        $pdf->line(15, 258, 195, 258);
        $pdf->setFont(8, false);
        $pdf->centerText(self::PAGE_WIDTH_MM, 264, 'Reçu généré le '.now()->format('d/m/Y à H:i').'.');

        return $pdf->output();
    }
}
