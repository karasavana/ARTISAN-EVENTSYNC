<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EventController extends Controller
{
    /**
     * Display a listing of the events.
     */
    public function index()
    {
        $events = Event::with(['category', 'department'])->latest()->get();
        return view('events.index', compact('events'));
    }

    /**
     * Show the form for creating a new event.
     */
    public function create()
    {
        $categories = Category::all();
        $departments = Department::all();
        return view('events.create', compact('categories', 'departments'));
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date' => 'nullable|date',
            'time' => 'nullable',
            'venue' => 'nullable|string|max:255',
            'status' => 'required|in:upcoming,completed,cancelled',
            'expected_participants' => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        $validator->after(function ($v) use ($request) {
            $date = $request->input('date');
            $time = $request->input('time');
            $venue = $request->input('venue');

            if ($date && $time && $venue) {
                try {
                    $normalizedTime = Carbon::parse($time)->format('H:i:s');
                } catch (\Throwable $e) {
                    $v->errors()->add('time', 'Invalid time format.');
                    return;
                }
                $conflict = Event::where('date', $date)
                    ->where('time', $normalizedTime)
                    ->where('venue', $venue)
                    ->exists();
                if ($conflict) {
                    $v->errors()->add('time', 'Time conflicts to another event or its occupied');
                }

                // Also block if requested time falls within any existing schedule range for same date+venue
                // Includes schedules with no end_time (treated as open-ended)
                $rangeConflict = DB::table('events as e')
                    ->join('schedules as s', 's.event_id', '=', 'e.id')
                    ->where('e.date', $date)
                    ->where('e.venue', $venue)
                    ->whereNotNull('s.start_time')
                    ->where(function ($q) use ($normalizedTime) {
                        $q->where(function ($q2) use ($normalizedTime) {
                            $q2->whereNotNull('s.end_time')
                               ->where('s.start_time', '<=', $normalizedTime)
                               ->where('s.end_time', '>=', $normalizedTime);
                        })->orWhere(function ($q3) use ($normalizedTime) {
                            $q3->whereNull('s.end_time')
                               ->where('s.start_time', '<=', $normalizedTime);
                        });
                    })
                    ->exists();
                if ($rangeConflict) {
                    $v->errors()->add('time', 'Time conflicts to another event or its occupied');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        $validated['created_by'] = auth()->id() ?? 1; // fallback if no auth yet
        // Normalize time to H:i:s for consistency
        if (!empty($validated['time'])) {
            $validated['time'] = Carbon::parse($validated['time'])->format('H:i:s');
        }

        Event::create($validated);

        return redirect()->route('events.index')->with('success', 'Event created successfully.');
    }

    /**
     * Display the specified event.
     */
    public function show(Event $event)
    {
        $event->load(['category', 'department', 'schedules', 'reports']);
        return view('events.show', compact('event'));
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Event $event)
    {
        $categories = Category::all();
        $departments = Department::all();
        return view('events.edit', compact('event', 'categories', 'departments'));
    }

    /**
     * Update the specified event in storage.
     */
    public function update(Request $request, Event $event)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'date' => 'nullable|date',
            'time' => 'nullable',
            'venue' => 'nullable|string|max:255',
            'status' => 'required|in:upcoming,completed,cancelled',
            'expected_participants' => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        $validator->after(function ($v) use ($request, $event) {
            $date = $request->input('date');
            $time = $request->input('time');
            $venue = $request->input('venue');

            if ($date && $time && $venue) {
                try {
                    $normalizedTime = Carbon::parse($time)->format('H:i:s');
                } catch (\Throwable $e) {
                    $v->errors()->add('time', 'Invalid time format.');
                    return;
                }
                $conflict = Event::where('date', $date)
                    ->where('time', $normalizedTime)
                    ->where('venue', $venue)
                    ->where('id', '!=', $event->id)
                    ->exists();
                if ($conflict) {
                    $v->errors()->add('time', 'This time is unavailable or occupied by another event schedules.');
                }

                // Also block if requested time falls within any existing schedule range for same date+venue
                // Includes schedules with no end_time (treated as open-ended)
                $rangeConflict = DB::table('events as e')
                    ->join('schedules as s', 's.event_id', '=', 'e.id')
                    ->where('e.date', $date)
                    ->where('e.venue', $venue)
                    ->where('e.id', '!=', $event->id)
                    ->whereNotNull('s.start_time')
                    ->where(function ($q) use ($normalizedTime) {
                        $q->where(function ($q2) use ($normalizedTime) {
                            $q2->whereNotNull('s.end_time')
                               ->where('s.start_time', '<=', $normalizedTime)
                               ->where('s.end_time', '>=', $normalizedTime);
                        })->orWhere(function ($q3) use ($normalizedTime) {
                            $q3->whereNull('s.end_time')
                               ->where('s.start_time', '<=', $normalizedTime);
                        });
                    })
                    ->exists();
                if ($rangeConflict) {
                    $v->errors()->add('time', 'This time is unavailable or occupied by another event schedules.');
                }
            }
        });

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        // Normalize time
        if (!empty($validated['time'])) {
            $validated['time'] = Carbon::parse($validated['time'])->format('H:i:s');
        }

        $event->update($validated);

        return redirect()->route('events.index')->with('success', 'Event updated successfully.');
    }

    /**
     * Cancel the specified event (mark as cancelled).
     */
    public function cancel(Request $request, Event $event)
    {
        // Do not allow cancelling completed events
        if ($event->status === 'completed') {
            return redirect()
                ->route('events.show', $event)
                ->with('error', 'Completed events cannot be cancelled.');
        }

        if ($event->status !== 'cancelled') {
            $event->update(['status' => 'cancelled']);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event has been cancelled.');
    }

    /**
     * Remove the specified event from storage.
     */
    public function destroy(Event $event)
    {
        $event->delete();

        return redirect()->route('events.index')->with('success', 'Event deleted successfully.');
    }
}
