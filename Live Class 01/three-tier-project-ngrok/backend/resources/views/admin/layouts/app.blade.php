<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — StudyAid Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sa-sidebar: #0f2a3d;
            --sa-accent: #1f8a70;
            --sa-bg: #f3f6f8;
        }
        body { background: var(--sa-bg); min-height: 100vh; }
        .sa-sidebar {
            width: 260px; min-height: 100vh; background: linear-gradient(180deg, #0f2a3d, #163a52);
            color: #fff; position: fixed; left: 0; top: 0; padding: 1.25rem 1rem;
        }
        .sa-brand { font-size: 1.35rem; font-weight: 700; letter-spacing: .02em; margin-bottom: 1.5rem; }
        .sa-brand span { color: #7dcea0; }
        .sa-nav a {
            display: flex; align-items: center; gap: .65rem; color: rgba(255,255,255,.78);
            text-decoration: none; padding: .65rem .85rem; border-radius: .5rem; margin-bottom: .25rem;
        }
        .sa-nav a:hover, .sa-nav a.active { background: rgba(255,255,255,.1); color: #fff; }
        .sa-main { margin-left: 260px; padding: 1.5rem; }
        .sa-topbar {
            background: #fff; border-radius: .75rem; padding: .85rem 1.1rem;
            box-shadow: 0 1px 2px rgba(15,42,61,.06); margin-bottom: 1.25rem;
        }
        .stat-card {
            background: #fff; border: 0; border-radius: .85rem; padding: 1.1rem 1.2rem;
            box-shadow: 0 1px 2px rgba(15,42,61,.06);
        }
        .stat-card .label { color: #6c7a86; font-size: .85rem; }
        .stat-card .value { font-size: 1.6rem; font-weight: 700; color: #0f2a3d; }
    </style>
    @stack('styles')
    @flasher_render
</head>
<body>
    <aside class="sa-sidebar">
        <div class="sa-brand">Study<span>Aid</span></div>
        <nav class="sa-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard*') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            @can('manage_subjects')
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i> Categories
                </a>
                <a href="{{ route('admin.subjects.index') }}" class="{{ request()->routeIs('admin.subjects.*') ? 'active' : '' }}">
                    <i class="bi bi-book"></i> Subjects
                </a>
            @endcan
            @can('manage_syllabus')
                <a href="{{ route('admin.syllabuses.index') }}" class="{{ request()->routeIs('admin.syllabuses.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-bookmark"></i> Syllabuses
                </a>
                <a href="{{ route('admin.chapters.index') }}" class="{{ request()->routeIs('admin.chapters.*') ? 'active' : '' }}">
                    <i class="bi bi-list-nested"></i> Chapters
                </a>
                <a href="{{ route('admin.topics.index') }}" class="{{ request()->routeIs('admin.topics.*') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i> Topics
                </a>
            @endcan
            @can('manage_questions')
                <a href="{{ route('admin.questions.index') }}" class="{{ request()->routeIs('admin.questions.index', 'admin.questions.show') ? 'active' : '' }}">
                    <i class="bi bi-question-circle"></i> Questions
                </a>
                <a href="{{ route('admin.questions.import') }}" class="{{ request()->routeIs('admin.questions.import*') ? 'active' : '' }}">
                    <i class="bi bi-upload"></i> Import Questions
                </a>
            @endcan
            @can('create_exams')
                <a href="{{ route('admin.exams.index') }}" class="{{ request()->routeIs('admin.exams.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Exams
                </a>
            @endcan
            @can('manage_proctoring_rules')
                <a href="{{ route('admin.proctoring.index') }}" class="{{ request()->routeIs('admin.proctoring.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-exclamation"></i> Proctoring
                </a>
            @endcan
            @can('manage_packages')
                <a href="{{ route('admin.packages.index') }}" class="{{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i> Packages
                </a>
            @endcan
            @can('view_payments')
                <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                    <i class="bi bi-credit-card"></i> Payments
                </a>
            @endcan
            <a href="#" class="disabled text-white-50"><i class="bi bi-people"></i> Students <small class="ms-auto">soon</small></a>
        </nav>
    </aside>

    <div class="sa-main">
        <div class="sa-topbar d-flex justify-content-between align-items-center">
            <div>
                <strong>@yield('page_title', 'Dashboard')</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Logout</button>
                </form>
            </div>
        </div>

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/admin-crud.js') }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
