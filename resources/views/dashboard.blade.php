@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h1 class="mb-4 fw-bold text-center">📊 Event Dashboard</h1>

    <!-- Dashboard Stats -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card text-center shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title text-muted">Total Events</h5>
                    <p class="display-6 text-primary mb-0">{{ \App\Models\Event::count() }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title text-muted">Upcoming</h5>
                    <p class="display-6 text-success mb-0">{{ \App\Models\Event::where('status', 'upcoming')->count() }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title text-muted">Completed</h5>
                    <p class="display-6 text-secondary mb-0">{{ \App\Models\Event::where('status', 'completed')->count() }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title text-muted">Cancelled</h5>
                    <p class="display-6 text-danger mb-0">{{ \App\Models\Event::where('status', 'cancelled')->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    <hr class="my-5">

    <!-- Calendar Section -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white fw-bold">
            📅 Event Calendar
        </div>
        <div class="card-body">
            <!-- Pass the events URL via data-attribute -->
            <div id="calendar" data-events="{{ route('dashboard.events') }}"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- FullCalendar CSS & JS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const eventsUrl = calendarEl.dataset.events;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: eventsUrl,
        selectable: true,
        selectMirror: true,
        eventDidMount: function(info) {
            var event = info.event;
            var el = info.el;

            if (!event.start || !el) {
                return;
            }

            // Normalize dates to compare just the day
            var start = new Date(event.start);
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            start.setHours(0, 0, 0, 0);

            var isPast = start < today;
            var status = (event.extendedProps && event.extendedProps.status) ? String(event.extendedProps.status).toLowerCase() : '';
            var isCompleted = status === 'completed';

            if (isPast || isCompleted) {
                el.style.textDecoration = 'line-through';
            }
        },
        dateClick: function(info) {
            // Click on a day: route to create with date prefilled (no time)
            const url = new URL('{{ route('events.create') }}', window.location.origin);
            url.searchParams.set('date', info.dateStr);
            window.location.href = url.toString();
        },
        select: function(selection) {
            // Drag-select on time grid: include start time
            const start = selection.start;
            // Format to HH:MM from Date
            const pad = n => (n<10? '0'+n : ''+n);
            const hh = pad(start.getHours());
            const mm = pad(start.getMinutes());
            const dateIso = start.toISOString().slice(0,10); // YYYY-MM-DD
            const url = new URL('{{ route('events.create') }}', window.location.origin);
            url.searchParams.set('date', dateIso);
            url.searchParams.set('time', `${hh}:${mm}`);
            window.location.href = url.toString();
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            const event = info.event;

            // Show event info in alert
            alert(
                '📌 ' + event.title + '\n' +
                '📅 Date: ' + event.start.toLocaleString() + '\n' +
                (event.extendedProps.venue ? '📍 Venue: ' + event.extendedProps.venue + '\n' : '') +
                '🟢 Status: ' + (event.extendedProps.status ?? '')
            );

            // Optional: Go to event detail page
            if(confirm("Do you want to view the event details?")) {
                window.location.href = '/events/' + event.id;
            }
        }
    });

    calendar.render();
});
</script>
@endpush
