<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    use HasFactory;

    public const TYPE_INTERROGATION = 'interrogation';

    public const TYPE_DEVOIR_1 = 'devoir1';

    public const TYPE_DEVOIR_2 = 'devoir2';

    public const TYPES = [
        self::TYPE_INTERROGATION => 'Interrogation',
        self::TYPE_DEVOIR_1 => 'Devoir 1',
        self::TYPE_DEVOIR_2 => 'Devoir 2',
    ];

    protected $fillable = ['enrollment_id', 'teaching_assignment_id', 'period_id', 'type', 'value'];

    protected function casts(): array
    {
        return ['value' => 'float'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }
}
