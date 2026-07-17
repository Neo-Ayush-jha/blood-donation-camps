<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BloodCamp extends Model
{
    use HasFactory;

    protected $fillable = [
        'source',
        'source_camp_id',
        'camp_name',
        'camp_date',
        'camp_time',
        'venue',
        'state',
        'district',
        'contact_number',
        'blood_bank',
        'organizer',
        'register_link',
    ];

    protected $casts = [
        'camp_date' => 'date',
    ];
}
