<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Effectif extends Model
{
    use HasUuid;

    protected $table = 'effectifs';

    protected $fillable = ['ministry_id', 'org_unit_id', 'service_date', 'label', 'adults', 'children', 'baptized'];

    protected $casts = [
        'service_date' => 'date',
        'adults' => 'integer',
        'children' => 'integer',
        'baptized' => 'integer',
    ];
}
