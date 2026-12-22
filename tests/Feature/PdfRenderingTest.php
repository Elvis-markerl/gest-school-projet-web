<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Pdf\BulletinPdf;
use App\Services\Pdf\ReceiptPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_pdf_is_valid_and_contains_the_student_name(): void
    {
        $year = new SchoolYear(['label' => '2025-2026']);
        $class = new SchoolClass(['name' => 'Terminale C', 'level' => 'Tle', 'tuition_fee' => 150000]);
        $student = new Student([
            'matricule' => 'STU-001',
            'first_name' => 'Maya',
            'last_name' => 'Nkou',
        ]);
        $payment = new Payment([
            'receipt_number' => 'REC-2026-0001',
            'amount' => 50000,
            'paid_on' => '2026-12-16',
            'method' => 'mobile_money',
        ]);

        $pdf = ReceiptPdf::render([
            'schoolName' => 'École Exemple',
            'payment' => $payment,
            'student' => $student,
            'class' => $class,
            'year' => $year,
            'tuitionFee' => 150000,
            'paid' => 50000,
            'balance' => 100000,
        ]);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Nkou Maya', $pdf);
    }

    public function test_bulletin_pdf_is_valid_and_contains_the_period(): void
    {
        $year = new SchoolYear(['label' => '2025-2026']);
        $class = new SchoolClass(['name' => 'Terminale C', 'level' => 'Tle']);
        $student = new Student([
            'matricule' => 'STU-001',
            'first_name' => 'Maya',
            'last_name' => 'Nkou',
        ]);
        $period = new Period(['label' => 'Premier trimestre']);

        $pdf = BulletinPdf::render([
            'schoolName' => 'École Exemple',
            'student' => $student,
            'class' => $class,
            'year' => $year,
            'period' => $period,
            'details' => [
                ['subject' => 'Mathématiques', 'coefficient' => 5, 'average' => 14.5],
                ['subject' => 'Physique', 'coefficient' => 4, 'average' => 12],
            ],
            'average' => 13.33,
            'rank' => 3,
            'totalCoefficients' => 9,
            'totalStudents' => 28,
        ]);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Premier trimestre', $pdf);
        $this->assertStringContainsString('Math', $pdf);
    }
}
