<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class MonthlyReportNote extends Model
{
    use HasUuid;

    protected $fillable = [
        'ministry_id', 'org_unit_id', 'period', 'revival_week', 'sent_amount',
        'remarks', 'pastor_problems', 'commitments',
    ];

    protected $casts = [
        'period' => 'date',
        'revival_week' => 'integer',
        'sent_amount' => 'float',
        'commitments' => 'array',
    ];
}
