<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
// app/Http/Controllers/ScheduleController.php
namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Event;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = Schedule::with('event')->latest()->paginate(10);
        return view('schedules.index', compact('schedules'));
    }

    public function create()
    {
        $events = Event::all();
        return view('schedules.create', compact('events'));
    }

    public function store(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'activity_name' => 'required|string|max:255',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
        ]);

        $validator->after(function ($v) use ($request) {
            $start = $request->input('start_time');
            $end = $request->input('end_time');
            if ($start && $end) {
                try {
                    $s = Carbon::parse($start);
                    $e = Carbon::parse($end);
                } catch (\Throwable $e) {
                    $v->errors()->add('start_time', 'Invalid time format.');
                    return;
                }
                if ($e->lessThanOrEqualTo($s)) {
                    $v->errors()->add('end_time', 'Time conflicts to another event or its occupied');
                }
            }

            // Conflict check: new schedule window should not overlap existing schedules on same date+venue
            $eventId = $request->input('event_id');
            if ($eventId) {
                $event = Event::find($eventId);
                if ($event && ($start || $end)) {
                    try {
                        $normalizedStart = $start ? Carbon::parse($start)->format('H:i:s') : null;
                        $normalizedEnd = $end ? Carbon::parse($end)->format('H:i:s') : null;
                    } catch (\Throwable $e) {
                        // Already handled invalid format above
                        return;
                    }

                    $overlap = DB::table('events as e')
                        ->join('schedules as s', 's.event_id', '=', 'e.id')
                        ->where('e.date', $event->date)
                        ->where('e.venue', $event->venue)
                        ->where(function ($q) use ($normalizedStart, $normalizedEnd) {
                            // If new has both start and end
                            if ($normalizedStart && $normalizedEnd) {
                                $q->where(function ($q2) use ($normalizedStart, $normalizedEnd) {
                                    // Existing has both ends
                                    $q2->whereNotNull('s.start_time')
                                       ->where(function ($qa) use ($normalizedStart, $normalizedEnd) {
                                           $qa->where(function ($qb) use ($normalizedStart, $normalizedEnd) {
                                                   $qb->whereNotNull('s.end_time')
                                                      ->where('s.start_time', '<', $normalizedEnd)
                                                      ->where('s.end_time', '>', $normalizedStart);
                                               })
                                               ->orWhere(function ($qb) use ($normalizedStart) {
                                                   // Existing open-ended
                                                   $qb->whereNull('s.end_time')
                                                      ->where('s.start_time', '<=', $normalizedStart);
                                               });
                                       });
                                });
                            } elseif ($normalizedStart) {
                                // Only start provided, treat as point-in-time
                                $q->whereNotNull('s.start_time')
                                  ->where(function ($q3) use ($normalizedStart) {
                                      $q3->where(function ($q4) use ($normalizedStart) {
                                              $q4->whereNotNull('s.end_time')
                                                 ->where('s.start_time', '<=', $normalizedStart)
                                                 ->where('s.end_time', '>=', $normalizedStart);
                                          })
                                          ->orWhere(function ($q4) use ($normalizedStart) {
                                              $q4->whereNull('s.end_time')
                                                 ->where('s.start_time', '<=', $normalizedStart);
                                          });
                                  });
                            }
                        })
                        ->exists();

                    if ($overlap) {
                        $v->errors()->add('start_time', 'Time conflicts to another event or its occupied');
                    }
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        if (!empty($data['start_time'])) {
            $data['start_time'] = Carbon::parse($data['start_time'])->format('H:i:s');
        }
        if (!empty($data['end_time'])) {
            $data['end_time'] = Carbon::parse($data['end_time'])->format('H:i:s');
        }

        Schedule::create($data);

        return redirect()->route('schedules.index')->with('success', 'Schedule created successfully.');
    }

    public function show(Schedule $schedule)
    {
        $schedule->load('event');
        return view('schedules.show', compact('schedule'));
    }

    public function edit(Schedule $schedule)
    {
        $events = Event::all();
        return view('schedules.edit', compact('schedule', 'events'));
    }

    public function update(Request $request, Schedule $schedule)
    {
        $validator = \Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'activity_name' => 'required|string|max:255',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
        ]);

        $validator->after(function ($v) use ($request) {
            $start = $request->input('start_time');
            $end = $request->input('end_time');
            if ($start && $end) {
                try {
                    $s = Carbon::parse($start);
                    $e = Carbon::parse($end);
                } catch (\Throwable $e) {
                    $v->errors()->add('start_time', 'Invalid time format.');
                    return;
                }
                if ($e->lessThanOrEqualTo($s)) {
                    $v->errors()->add('end_time', 'Time conflicts to another event or its occupied');
                }
            }

            // Conflict check on update: prevent overlap with other schedules on same date+venue
            $eventId = $request->input('event_id');
            if ($eventId && ($start || $end)) {
                $event = Event::find($eventId);
                if ($event) {
                    try {
                        $normalizedStart = $start ? Carbon::parse($start)->format('H:i:s') : null;
                        $normalizedEnd = $end ? Carbon::parse($end)->format('H:i:s') : null;
                    } catch (\Throwable $e) {
                        return;
                    }

                    $overlap = DB::table('events as e')
                        ->join('schedules as s', 's.event_id', '=', 'e.id')
                        ->where('e.date', $event->date)
                        ->where('e.venue', $event->venue)
                        ->where('s.id', '!=', $request->route('schedule')->id)
                        ->where(function ($q) use ($normalizedStart, $normalizedEnd) {
                            if ($normalizedStart && $normalizedEnd) {
                                $q->where(function ($q2) use ($normalizedStart, $normalizedEnd) {
                                    $q2->whereNotNull('s.start_time')
                                       ->where(function ($qa) use ($normalizedStart, $normalizedEnd) {
                                           $qa->where(function ($qb) use ($normalizedStart, $normalizedEnd) {
                                                   $qb->whereNotNull('s.end_time')
                                                      ->where('s.start_time', '<', $normalizedEnd)
                                                      ->where('s.end_time', '>', $normalizedStart);
                                               })
                                               ->orWhere(function ($qb) use ($normalizedStart) {
                                                   $qb->whereNull('s.end_time')
                                                      ->where('s.start_time', '<=', $normalizedStart);
                                               });
                                       });
                                });
                            } elseif ($normalizedStart) {
                                $q->whereNotNull('s.start_time')
                                  ->where(function ($q3) use ($normalizedStart) {
                                      $q3->where(function ($q4) use ($normalizedStart) {
                                              $q4->whereNotNull('s.end_time')
                                                 ->where('s.start_time', '<=', $normalizedStart)
                                                 ->where('s.end_time', '>=', $normalizedStart);
                                          })
                                          ->orWhere(function ($q4) use ($normalizedStart) {
                                              $q4->whereNull('s.end_time')
                                                 ->where('s.start_time', '<=', $normalizedStart);
                                          });
                                  });
                            }
                        })
                        ->exists();

                    if ($overlap) {
                        $v->errors()->add('end_time', 'Time conflicts to another event or its occupied');
                    }
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        if (!empty($data['start_time'])) {
            $data['start_time'] = Carbon::parse($data['start_time'])->format('H:i:s');
        }
        if (!empty($data['end_time'])) {
            $data['end_time'] = Carbon::parse($data['end_time'])->format('H:i:s');
        }

        $schedule->update($data);

        return redirect()->route('schedules.index')->with('success', 'Schedule updated successfully.');
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();
        return redirect()->route('schedules.index')->with('success', 'Schedule deleted.');
    }
}


// class ScheduleController extends Controller
// {
//     //
// }
