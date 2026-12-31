<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Calendar extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'academic_year_id',
        'name',
        'description',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function academic_year()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function events()
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function weekoffs()
    {
        return $this->hasMany(CalendarEvent::class)->where('type', 'Weekoff');
    }

    public function holidays()
    {
        return $this->hasMany(CalendarEvent::class)->where('type', 'Holiday');
    }

    public function halfdays()
    {
        return $this->hasMany(CalendarEvent::class)->where('type', 'Halfday');
    }
}
