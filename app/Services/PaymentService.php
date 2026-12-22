<?php

namespace App\Services;

use App\Models\Payment;

class PaymentService
{
    public function nextReceiptNumber(): string
    {
        $year = now()->format('Y');
        $prefix = 'REC-'.$year.'-';
    $last = Payment::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('receipt_number');

        $number = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        do {
            $candidate = $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $exists = Payment::where('receipt_number', $candidate)->exists();
            $number++;
        } while ($exists);

        return $candidate;
    }
}
