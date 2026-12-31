<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'calendar_id',
        'on_date',
        'type',
        'note',
    ];

    public function calendar()
    {
        return $this->belongsTo(Calendar::class);
    }
}
