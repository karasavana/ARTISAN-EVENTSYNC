<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'activity_name',
        'start_time',
        'end_time',
    ];

    protected static function booted()
    {
        static::updated(function (Schedule $schedule) {
            if ($schedule->wasChanged('start_time') && $schedule->event) {
                $schedule->event->updateQuietly(['time' => $schedule->start_time]);
            }
        });
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
