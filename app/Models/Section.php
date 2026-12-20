<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $fillable = ['name', 'subject', 'schedule', 'grades_computed_at', 'archive_id'];

    protected $casts = [
        'grades_computed_at' => 'datetime',
    ];

    public function archive()
    {
        return $this->belongsTo(Archive::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archive_id');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'section_student')->withTimestamps();
    }
    public function topics()
    {
        return $this->hasMany(Topic::class);
    }

    public function seats()
    {
        return $this->hasMany(Seat::class);
    }

    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function calendarEvents()
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    public function announcements()
    {
        return $this->belongsToMany(Announcement::class, 'announcement_section');
    }
}
