<?php

namespace App\Services\Pdf;

class BulletinPdf
{
    private const PAGE_WIDTH_MM = 210;

    private const LEFT = 15;

    private const RIGHT = 195;

    /**
     * @param  array<string, mixed>  $data
     */
    public static function render(array $data): string
    {
        $pdf = new SimplePdf;
        self::drawBulletin($pdf, $data);

        return $pdf->output();
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $bulletins
     */
    public static function renderMany(iterable $bulletins): string
    {
        $pdf = new SimplePdf;
        foreach ($bulletins as $i => $data) {
            if ($i > 0) {
                $pdf->addPage();
            }
            self::drawBulletin($pdf, $data);
        }

        return $pdf->output();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function drawBulletin(SimplePdf $pdf, array $data): void
    {
        $y = 18;
        $pdf->fillRect(15, 10, 180, 31, 0.94);
        $pdf->setFont(18, true);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y, (string) $data['schoolName']);
        $pdf->setFont(9, false);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y + 7, 'Année scolaire : '.$data['year']->label);
        $pdf->setFont(13, true);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y + 16, 'BULLETIN DE NOTES');
        $pdf->setFont(10, false);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y + 23, (string) $data['period']->label);

        $y = 48;
        $pdf->setFont(9, true);
        $pdf->text(self::LEFT, $y, 'IDENTITÉ DE L\'ÉLÈVE');
        $pdf->setLineWidth(0.3);
        $pdf->rect(self::LEFT, $y + 5, 180, 28);
        $pdf->setFont(9, false);
        $pdf->text(20, $y + 12, 'Nom et prénom');
        $pdf->text(108, $y + 12, 'Matricule');
        $pdf->text(20, $y + 23, 'Classe');
        $pdf->text(108, $y + 23, 'Effectif');
        $pdf->setFont(11, true);
        $pdf->text(20, $y + 17, $data['student']->fullName());
        $pdf->text(108, $y + 17, (string) $data['student']->matricule);
        $pdf->text(20, $y + 28, $data['class']->name.' ('.$data['class']->level.')');
        $pdf->text(108, $y + 28, $data['totalStudents'].' élèves');

        $y = 87;
        $pdf->setFont(9, true);
        $pdf->text(self::LEFT, $y - 5, 'RÉSULTATS PAR MATIÈRE');
        $columns = [15, 95, 120, 160, 195];
        $pdf->fillRect(self::LEFT, $y, 180, 7, 0.88);
        $pdf->setFont(10, true);
        $pdf->text($columns[0] + 2, $y + 5, 'Matière');
        $pdf->text($columns[1] + 2, $y + 5, 'Coef.');
        $pdf->text($columns[2] + 2, $y + 5, 'Moyenne /20');
        $pdf->text($columns[3] + 2, $y + 5, 'Moy. × Coef.');
        $y += 7;

        $pdf->setFont(10, false);
        $rowHeight = 7;
        $tableTop = $y;
        foreach ($data['details'] as $detail) {
            if ($y > 265) {
                $pdf->addPage();
                $y = 20;
                $pdf->setFont(10, true);
                $pdf->centerText(self::PAGE_WIDTH_MM, $y, 'BULLETIN DE NOTES — SUITE');
                $y = 32;
                $tableTop = $y;
                $pdf->fillRect(self::LEFT, $y, 180, 7, 0.88);
                $pdf->setFont(10, true);
                $pdf->text($columns[0] + 2, $y + 5, 'Matière');
                $pdf->text($columns[1] + 2, $y + 5, 'Coef.');
                $pdf->text($columns[2] + 2, $y + 5, 'Moyenne /20');
                $pdf->text($columns[3] + 2, $y + 5, 'Moy. × Coef.');
                $y += 7;
            }
            $subject = $pdf->truncate((string) $detail['subject'], 76);
            $pdf->text($columns[0] + 2, $y + 5, $subject);
            $pdf->text($columns[1] + 5, $y + 5, (string) $detail['coefficient']);
            $pdf->text($columns[2] + 5, $y + 5, self::num($detail['average']));
            $pdf->text($columns[3] + 3, $y + 5, $detail['average'] !== null ? self::num($detail['average'] * $detail['coefficient']) : '—');
            $y += $rowHeight;
            $pdf->setLineWidth(0.3);
            $pdf->line(self::LEFT, $y, self::RIGHT, $y);
        }

        foreach ($columns as $x) {
            $pdf->line($x, $tableTop, $x, $y);
        }

        $y += 12;
        if ($y > 235) {
            $pdf->addPage();
            $y = 30;
            $pdf->setFont(10, true);
            $pdf->centerText(self::PAGE_WIDTH_MM, $y, 'BULLETIN DE NOTES — SYNTHÈSE');
            $y += 16;
        }
        $pdf->fillRect(self::LEFT, $y - 5, 180, 18, 0.95);
        $pdf->setFont(11, true);
        $pdf->text(self::LEFT + 3, $y + 1, 'Moyenne générale : '.($data['average'] !== null ? self::num($data['average']).' / 20' : '—'));
        $pdf->text(120, $y + 1, 'Rang : '.($data['rank'] !== null ? $data['rank'].' / '.$data['totalStudents'] : '—'));
        $pdf->setFont(10, false);
        $pdf->text(self::LEFT + 3, $y + 8, 'Total des coefficients : '.$data['totalCoefficients']);
        $decision = $data['average'] === null ? '—' : ($data['average'] >= 10 ? 'Admis(e)' : 'Ajourné(e)');
        $pdf->text(120, $y + 8, 'Décision : '.$decision);

        $y += 24;
        $pdf->setFont(9, false);
        $pdf->text(self::LEFT, $y, 'Observation');
        $pdf->rect(self::LEFT, $y + 5, 180, 20);

        $y += 34;
        $pdf->text(self::LEFT, $y, 'Visa du professeur principal');
        $pdf->text(135, $y, 'Visa de la direction');
        $pdf->line(self::LEFT, $y + 18, 75, $y + 18);
        $pdf->line(135, $y + 18, 195, $y + 18);

        $y += 28;
        $pdf->setFont(9, false);
        $pdf->centerText(self::PAGE_WIDTH_MM, $y, 'Bulletin généré le '.now()->format('d/m/Y').'.');
    }

    private static function num(?float $value): string
    {
        return $value === null ? '—' : number_format($value, 2, ',', ' ');
    }
}
