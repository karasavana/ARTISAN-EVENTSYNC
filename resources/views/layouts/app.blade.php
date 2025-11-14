<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventSync</title>

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    {{-- FullCalendar --}}
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/main.min.css" rel="stylesheet">

    <style>
        body { background-color: #f8f9fa; }
        .sidebar {
            min-height: 100vh;
            background: #343a40;
            color: #fff;
            position: fixed;
            width: 220px;
            padding-top: 20px;
        }
        .sidebar a {
            color: #ddd;
            display: block;
            padding: 10px 20px;
            text-decoration: none;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #495057;
            color: #fff;
        }
        .main-content {
            margin-left: 220px;
            padding: 20px;
        }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 10px 20px;
            border-bottom: 1px solid #dee2e6;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        /* Dark theme overrides */
        body.dark-theme { background-color: #0f172a; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; text-rendering: optimizeLegibility; }
        .dark-theme .sidebar { background: #0b1220; color: #e5e7eb; }
        .dark-theme .sidebar a { color: #cbd5e1; }
        .dark-theme .sidebar a:hover, .dark-theme .sidebar a.active { background-color: #111827; color: #fff; }
        .dark-theme .main-content { background: #0f172a; color: #e5e7eb; }
        .dark-theme .topbar { background: #0b1220; border-color: #1f2937; color: #e5e7eb; }
        .dark-theme .card, .dark-theme .table { background-color: #0f172a; color: #e5e7eb; }
        .dark-theme h1, .dark-theme h2, .dark-theme h3, .dark-theme h4, .dark-theme h5, .dark-theme h6 { color: #f8fafc; }
        .dark-theme .card-title, .dark-theme .card-header { color: #f1f5f9; }
        .dark-theme .text-muted, .dark-theme .text-secondary { color: #cbd5e1 !important; }
        .dark-theme .table thead, .dark-theme .table-light { background-color: #111827 !important; color: #e5e7eb !important; }
        .dark-theme .table thead th { border-color: #1f2937 !important; }
        .dark-theme .table td, .dark-theme .table th { border-color: #1f2937 !important; }
        .dark-theme .table-hover tbody tr:hover { background-color: #111827; color: #e5e7eb; }
        .dark-theme .table-bordered, .dark-theme .table-bordered > :not(caption) > * { border-color: #1f2937; }
        .dark-theme .btn-outline-secondary { color: #e5e7eb; border-color: #334155; }
        .dark-theme .btn-outline-secondary:hover { background-color: #1f2937; border-color: #475569; }
        .dark-theme .alert { background-color: #111827; color: #e5e7eb; border-color: #1f2937; }
        .dark-theme .form-control, .dark-theme .form-select { background-color: #0b1220; color: #e5e7eb; border-color: #1f2937; }
        .dark-theme .form-control:focus, .dark-theme .form-select:focus { background-color: #0b1220; color: #fff; border-color: #475569; box-shadow: none; }
        .dark-theme .page-link { background-color: #0b1220; color: #e5e7eb; border-color: #1f2937; }
        .dark-theme .page-item.active .page-link { background-color: #2563eb; border-color: #2563eb; }
        /* Common button variants for better contrast in dark mode */
        .dark-theme .btn-primary { background-color: #2563eb; border-color: #1d4ed8; }
        .dark-theme .btn-info { background-color: #0ea5e9; border-color: #0284c7; color: #0b1220; }
        .dark-theme .btn-warning { background-color: #f59e0b; border-color: #d97706; color: #0b1220; }
        .dark-theme .btn-danger { background-color: #ef4444; border-color: #dc2626; }
    </style>
</head>
<body>
    {{-- Sidebar --}}
    <div class="sidebar">
        <h4 class="text-center mb-4">EventSync</h4>
        <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">🏠 Dashboard</a>
        <a href="{{ route('events.index') }}">🎉 Events</a>
        <a href="{{ route('categories.index') }}">📂 Categories</a>
        <a href="{{ route('departments.index') }}">🏢 Departments</a>
        <a href="{{ route('schedules.index') }}">🗓️ Schedules</a>
        <a href="{{ route('admins.index') }}">👤 Admins</a>
    </div>

    {{-- Main Content --}}
    <div class="main-content">
        {{-- Topbar --}}
        <div class="topbar">
            <h5 class="mb-0">Welcome,
                @auth('admin')
                    {{ Auth::guard('admin')->user()->name }}
                @else
                    Guest
                @endauth
            </h5>

            <div class="d-flex align-items-center gap-2">
                <button id="themeToggle" type="button" class="btn btn-outline-secondary btn-sm" title="Toggle theme" aria-label="Toggle theme">
                    <i id="themeIcon" class="bi bi-moon"></i>
                </button>
                @auth('admin')
                    <form action="{{ route('admin.logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </button>
                    </form>
                @else
                    <a href="{{ route('admin.login') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </a>
                @endauth
            </div>
        </div>

        {{-- Page Content --}}
        <div class="mt-3">
            @yield('content')
        </div>
    </div>

    {{-- Scripts --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/main.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function(){
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
          new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Theme handling
        const bodyEl = document.body;
        const toggleBtn = document.getElementById('themeToggle');
        const iconEl = document.getElementById('themeIcon');
        const saved = localStorage.getItem('theme') || 'light';

        function applyTheme(theme) {
          if (theme === 'dark') {
            bodyEl.classList.add('dark-theme');
            if (iconEl) { iconEl.classList.remove('bi-moon'); iconEl.classList.add('bi-sun'); }
          } else {
            bodyEl.classList.remove('dark-theme');
            if (iconEl) { iconEl.classList.remove('bi-sun'); iconEl.classList.add('bi-moon'); }
          }
        }

        applyTheme(saved);

        if (toggleBtn) {
          toggleBtn.addEventListener('click', function(){
            const current = bodyEl.classList.contains('dark-theme') ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            localStorage.setItem('theme', next);
            applyTheme(next);
          });
        }
      });
    </script>
    @stack('scripts')
</body>
</html>
