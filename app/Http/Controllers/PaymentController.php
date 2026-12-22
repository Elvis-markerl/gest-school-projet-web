<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Services\PaymentService;
use App\Services\Pdf\ReceiptPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function index(Request $request)
    {
        $year = SchoolYear::active();
        $q = trim((string) $request->query('q', ''));

        $base = Enrollment::query()
            ->where('school_year_id', $year?->id ?? 0);
        if ($q !== '') {
            $base->whereHas('student', fn ($s) => $s
                ->where('first_name', 'like', "%$q%")
                ->orWhere('last_name', 'like', "%$q%")
                ->orWhere('matricule', 'like', "%$q%"));
        }

        $all = (clone $base)->with('schoolClass')->withSum('payments', 'amount')->get();
        $totals = [
            'expected' => $all->sum(fn ($e) => (int) $e->schoolClass->tuition_fee),
            'paid' => (int) $all->sum('payments_sum_amount'),
            'remaining' => $all->sum(fn ($e) => (int) $e->schoolClass->tuition_fee - (int) ($e->payments_sum_amount ?? 0)),
        ];

        $enrollments = (clone $base)
            ->with(['student', 'schoolClass'])
            ->withSum('payments', 'amount')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Enrollment $e) => [
                'id' => $e->id,
                'student' => $e->student->fullName(),
                'matricule' => $e->student->matricule,
                'class' => $e->schoolClass->name,
                'tuition_fee' => (int) $e->schoolClass->tuition_fee,
                'paid' => (int) ($e->payments_sum_amount ?? 0),
                'balance' => (int) $e->schoolClass->tuition_fee - (int) ($e->payments_sum_amount ?? 0),
            ]);

        $payments = Payment::with(['enrollment.student', 'enrollment.schoolClass'])
            ->whereIn('enrollment_id', Enrollment::where('school_year_id', $year?->id ?? 0)->pluck('id'))
            ->latest('paid_on')->latest('id')
            ->take(20)->get()
            ->map(fn (Payment $p) => [
                'id' => $p->id,
                'receipt_number' => $p->receipt_number,
                'student' => $p->enrollment->student->fullName(),
                'class' => $p->enrollment->schoolClass->name,
                'amount' => $p->amount,
                'paid_on' => $p->paid_on?->toDateString(),
                'method' => $p->method,
            ]);

        return Inertia::render('Payments/Index', [
            'enrollments' => $enrollments,
            'payments' => $payments,
            'totals' => $totals,
            'filters' => ['q' => $q],
            'activeYear' => $year?->only(['id', 'label']),
            'methods' => [
                'especes' => 'Espèces',
                'mobile_money' => 'Mobile money',
                'virement' => 'Virement',
                'cheque' => 'Chèque',
            ],
        ]);
    }

    public function store(PaymentRequest $request)
    {
        Gate::authorize('manage-payments');

        $enrollment = Enrollment::with('schoolClass')->findOrFail($request->validated('enrollment_id'));
        $balance = $enrollment->balance();
        $amount = (int) $request->validated('amount');

        if ($amount > $balance) {
            return back()->withErrors([
                'amount' => 'Le montant dépasse le solde restant ('.number_format($balance, 0, ',', ' ').' FCFA).',
            ])->withInput();
        }

        $payment = DB::transaction(function () use ($request, $enrollment, $amount) {
            return Payment::create([
                'enrollment_id' => $enrollment->id,
                'amount' => $amount,
                'paid_on' => $request->validated('paid_on'),
                'method' => $request->validated('method'),
                'receipt_number' => $this->paymentService->nextReceiptNumber(),
                'recorded_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('payments.index')
            ->with('success', 'Paiement enregistré. Reçu '.$payment->receipt_number.'.');
    }

    public function receipt(Request $request, Payment $payment)
    {
        $payment->load(['enrollment.student', 'enrollment.schoolClass', 'enrollment.schoolYear']);
        $enrollment = $payment->enrollment;

        $allowed = Gate::forUser($request->user())->allows('manage-payments')
            || Gate::forUser($request->user())->allows('view-enrollment', $enrollment);
        if (! $allowed) {
            abort(403);
        }

        $data = [
            'schoolName' => config('app.name'),
            'payment' => $payment,
            'student' => $enrollment->student,
            'class' => $enrollment->schoolClass,
            'year' => $enrollment->schoolYear,
            'tuitionFee' => (int) $enrollment->schoolClass->tuition_fee,
            'paid' => $enrollment->paidAmount(),
            'balance' => $enrollment->balance(),
        ];

        $filename = 'recu-'.$payment->receipt_number.'.pdf';

        return response(ReceiptPdf::render($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return back()->with('success', 'Paiement supprimé.');
    }
}
