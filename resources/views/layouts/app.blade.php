<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ERP Classico') — ERP Classico</title>

    {{-- Bootstrap 5 CDN --}}
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">

    {{-- Bootstrap Icons CDN --}}
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --erp-sidebar-width: 240px;
            --erp-topbar-height: 56px;
            --erp-brand-color: #1a3c5e;
            --erp-brand-hover: #14304e;
            --erp-delivery-red: #dc3545;
        }

        /* ── Sidebar ─────────────────────────────── */
        #sidebar {
            width: var(--erp-sidebar-width);
            height: 100vh;
            background: var(--erp-brand-color);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1030;
            transition: transform .25s ease;
            display: flex;
            flex-direction: column;
        }

        #sidebar .sidebar-nav-scroll {
            flex: 1 1 auto;
            overflow-y: auto;
            overflow-x: hidden;
            /* thin custom scrollbar so it doesn't look clunky */
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,.2) transparent;
        }

        #sidebar .sidebar-nav-scroll::-webkit-scrollbar {
            width: 4px;
        }

        #sidebar .sidebar-nav-scroll::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,.2);
            border-radius: 2px;
        }

        #sidebar .sidebar-footer {
            flex-shrink: 0;
        }

        #sidebar .sidebar-brand {
            height: var(--erp-topbar-height);
            display: flex;
            align-items: center;
            padding: 0 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,.12);
            font-weight: 700;
            font-size: 1.05rem;
            color: #fff;
            text-decoration: none;
            letter-spacing: .5px;
        }

        #sidebar .nav-link {
            color: rgba(255,255,255,.75);
            padding: .55rem 1.25rem;
            font-size: .875rem;
            border-radius: 0;
            transition: background .15s, color .15s;
        }

        #sidebar .nav-link:hover,
        #sidebar .nav-link.active {
            background: rgba(255,255,255,.1);
            color: #fff;
        }

        #sidebar .nav-link i {
            width: 1.25rem;
            text-align: center;
            margin-right: .5rem;
        }

        #sidebar .nav-section {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,.4);
            padding: 1rem 1.25rem .25rem;
        }

        /* ── Main content area ───────────────────── */
        #main-content {
            margin-left: var(--erp-sidebar-width);
            min-height: 100vh;
            background: #f4f6f9;
        }

        /* ── Top bar ─────────────────────────────── */
        #topbar {
            height: var(--erp-topbar-height);
            background: #fff;
            border-bottom: 1px solid #dee2e6;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        /* ── Stat cards ──────────────────────────── */
        .stat-card {
            border: none;
            border-radius: .5rem;
            transition: transform .15s, box-shadow .15s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.1) !important;
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: .5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
        }

        /* ── Queue table ─────────────────────────── */
        .queue-table th {
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #6c757d;
            border-top: none;
        }

        .queue-table td {
            vertical-align: middle;
        }

        /* ── Capacity bar ────────────────────────── */
        .capacity-bar .progress {
            height: 12px;
            border-radius: 6px;
        }

        /* ── Overtime alert ──────────────────────── */
        .overtime-alert {
            border-left: 4px solid #dc3545;
            background: #fff5f5;
        }

        /* ── Health dot ──────────────────────────── */
        .health-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        /* ── Responsive: collapse sidebar on mobile  */
        @media (max-width: 991.98px) {
            #sidebar {
                transform: translateX(-100%);
            }

            #sidebar.show {
                transform: translateX(0);
            }

            #main-content {
                margin-left: 0;
            }
        }

        /* ── Section headings ────────────────────── */
        .section-title {
            font-size: .875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: .5rem;
            margin-bottom: 1rem;
        }

        /* ── Days badge ──────────────────────────── */
        .days-chip {
            font-size: .7rem;
            padding: .2rem .5rem;
            border-radius: 999px;
            font-weight: 600;
        }

        /* ── Delivery Incharge: no sidebar, full-width ── */
        body.role-delivery-incharge #sidebar         { display: none !important; }
        body.role-delivery-incharge #main-content    { margin-left: 0 !important; }
        body.role-delivery-incharge #topbar          { background: var(--erp-delivery-red) !important; border-bottom-color: #b02a37 !important; }
        body.role-delivery-incharge #topbar *        { color: #fff !important; border-color: rgba(255,255,255,.3) !important; }
        body.role-delivery-incharge #topbar .btn     { color: #fff !important; border-color: rgba(255,255,255,.5) !important; background: transparent !important; }
        body.role-delivery-incharge #topbar .btn:hover { background: rgba(255,255,255,.15) !important; }
        body.role-delivery-incharge #topbar .badge   { background: rgba(255,255,255,.2) !important; color: #fff !important; border-color: rgba(255,255,255,.3) !important; }
        body.role-delivery-incharge #topbar .dropdown-menu { background: #fff !important; }
        body.role-delivery-incharge #topbar .dropdown-menu * { color: #212529 !important; }
        body.role-delivery-incharge #topbar .dropdown-item.text-danger { color: #dc3545 !important; }

        /* delivery topbar nav links */
        .del-topnav { display: none; }
        body.role-delivery-incharge .del-topnav { display: flex !important; }
        .del-topnav a {
            color: rgba(255,255,255,.85) !important;
            font-size: .875rem;
            padding: .3rem .7rem;
            border-radius: .35rem;
            text-decoration: none;
            transition: background .15s;
            white-space: nowrap;
        }
        .del-topnav a:hover,
        .del-topnav a.active { background: rgba(255,255,255,.18) !important; color: #fff !important; }
        .del-topnav a i { margin-right: .3rem; }
    </style>

    @stack('styles')
</head>
<body class="@auth role-{{ str_replace('_', '-', auth()->user()->role ?? '') }}@endauth">

{{-- ═══════════════════════════════════════════════ --}}
{{-- SIDEBAR                                          --}}
{{-- ═══════════════════════════════════════════════ --}}
<nav id="sidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <i class="bi bi-scissors me-2"></i> ERP Classico
    </a>

    <div class="sidebar-nav-scroll">
    <ul class="nav flex-column py-2">

        <li class="nav-item">
            <a href="{{ route('dashboard') }}"
               class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>

        @auth
            @if(auth()->user()->isDeliveryIncharge())
                {{-- ── Delivery Incharge gets its own clean nav ── --}}
                <li><span class="nav-section">Delivery</span></li>
                <li class="nav-item">
                    <a href="{{ route('dashboard.delivery') }}"
                       class="nav-link {{ request()->routeIs('dashboard.delivery') ? 'active' : '' }}">
                        <i class="bi bi-truck"></i> Delivery Queue
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('orders.index', ['stage' => 'ready']) }}"
                       class="nav-link {{ request()->is('orders*') && request('stage') === 'ready' ? 'active' : '' }}">
                        <i class="bi bi-box-seam"></i> Ready Orders
                    </a>
                </li>
                <li><span class="nav-section">Messages</span></li>
                <li class="nav-item">
                    <a href="{{ route('notifications.inbox') }}"
                       class="nav-link {{ request()->routeIs('notifications.inbox') ? 'active' : '' }} d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-bell"></i> Notifications</span>
                        <span id="sidebar-notif-badge" class="badge bg-danger rounded-pill" style="font-size:.65rem;display:none"></span>
                    </a>
                </li>
            @else
                {{-- ── All other roles ── --}}
                @if(auth()->user()->isPipelineManager())
                    <li><span class="nav-section">Management</span></li>
                    <li class="nav-item">
                        <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') && !request()->routeIs('orders.trash') ? 'active' : '' }}">
                            <i class="bi bi-card-list"></i> All Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('orders.trash') }}" class="nav-link {{ request()->routeIs('orders.trash') ? 'active' : '' }}">
                            <i class="bi bi-trash3"></i> Deleted Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                            <i class="bi bi-people"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('capacity.index') }}" class="nav-link {{ request()->routeIs('capacity.*') ? 'active' : '' }}">
                            <i class="bi bi-sliders"></i> Capacity Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notifications.create') }}" class="nav-link {{ request()->routeIs('notifications.create') ? 'active' : '' }}">
                            <i class="bi bi-megaphone"></i> Send Notification
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('schedule.gantt') }}" class="nav-link {{ request()->routeIs('schedule.gantt') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-steps"></i> Production Gantt
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard.pipeline', ['pieces_date' => now()->toDateString()]) }}"
                           class="nav-link {{ request()->routeIs('dashboard.pipeline') && request()->has('pieces_date') ? 'active' : '' }}">
                            <i class="bi bi-stack"></i> Pieces by Date
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('color-codes.index') }}"
                           class="nav-link {{ request()->routeIs('color-codes.*') ? 'active' : '' }}">
                            <i class="bi bi-palette"></i> Color Codes
                        </a>
                    </li>
                    <li><span class="nav-section">Clients & Billing</span></li>
                    <li class="nav-item">
                        <a href="{{ route('billing.dashboard') }}"
                           class="nav-link {{ request()->routeIs('billing.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-graph-up-arrow"></i> Billing Overview
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('clients.index') }}"
                           class="nav-link {{ request()->routeIs('clients.*') ? 'active' : '' }}">
                            <i class="bi bi-person-lines-fill"></i> Clients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('billing.index') }}"
                           class="nav-link {{ request()->routeIs('billing.*') && !request()->routeIs('billing.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-receipt-cutoff"></i> Custom Bill
                        </a>
                    </li>
                @endif

                <li><span class="nav-section">Production</span></li>

                @if(auth()->user()->isPrintingManager() || auth()->user()->isSewingManager() || auth()->user()->isDesigner())
                    <li class="nav-item">
                        <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                            <i class="bi bi-card-list"></i> All Orders
                        </a>
                    </li>
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isDesigner())
                    <li class="nav-item">
                        <a href="{{ route('dashboard.designer') }}" class="nav-link {{ request()->routeIs('dashboard.designer') ? 'active' : '' }}">
                            <i class="bi bi-pencil-square"></i> Design Queue
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard.designer.performance') }}" class="nav-link {{ request()->routeIs('dashboard.designer.performance') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i> Design Performance
                        </a>
                    </li>
                    @if(auth()->user()->isDesigner())
                    <li class="nav-item">
                        <a href="{{ route('schedule.gantt') }}" class="nav-link {{ request()->routeIs('schedule.gantt') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-steps"></i> Deadline View
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('color-codes.index') }}"
                           class="nav-link {{ request()->routeIs('color-codes.*') ? 'active' : '' }}">
                            <i class="bi bi-palette"></i> Color Codes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('refreshment.index') }}"
                           class="nav-link {{ request()->routeIs('refreshment.*') ? 'active' : '' }}">
                            <i class="bi bi-controller"></i> Refreshment
                        </a>
                    </li>
                    @endif
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isPrintingManager())
                    <li class="nav-item">
                        <a href="{{ route('dashboard.printing') }}" class="nav-link {{ request()->routeIs('dashboard.printing') ? 'active' : '' }}">
                            <i class="bi bi-printer"></i> Print Queue
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard.printing.performance') }}" class="nav-link {{ request()->routeIs('dashboard.printing.performance') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i> Print Performance
                        </a>
                    </li>
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isSewingManager())
                    <li class="nav-item">
                        <a href="{{ route('dashboard.sewing') }}" class="nav-link {{ request()->routeIs('dashboard.sewing') ? 'active' : '' }}">
                            <i class="bi bi-scissors"></i> Sewing Queue
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard.sewing.performance') }}" class="nav-link {{ request()->routeIs('dashboard.sewing.performance') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i> Sewing Performance
                        </a>
                    </li>
                @endif

                <li><span class="nav-section">Reports</span></li>

                @if(auth()->user()->isPipelineManager())
                    <li class="nav-item">
                        <a href="{{ route('history.index', ['department' => 'all']) }}"
                           class="nav-link {{ request()->routeIs('history.*') && request()->route('department') === 'all' ? 'active' : '' }}">
                            <i class="bi bi-clock-history"></i> All History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('reports.staff-performance') }}"
                           class="nav-link {{ request()->routeIs('reports.staff-performance') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i> Staff Performance
                        </a>
                    </li>
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isDesigner())
                    <li class="nav-item">
                        <a href="{{ route('history.index', ['department' => 'design']) }}"
                           class="nav-link {{ request()->routeIs('history.*') && request()->route('department') === 'design' ? 'active' : '' }}">
                            <i class="bi bi-pencil-square"></i> Design History
                        </a>
                    </li>
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isPrintingManager())
                    <li class="nav-item">
                        <a href="{{ route('history.index', ['department' => 'print']) }}"
                           class="nav-link {{ request()->routeIs('history.*') && request()->route('department') === 'print' ? 'active' : '' }}">
                            <i class="bi bi-printer"></i> Print History
                        </a>
                    </li>
                @endif

                @if(auth()->user()->isPipelineManager() || auth()->user()->isSewingManager())
                    <li class="nav-item">
                        <a href="{{ route('history.index', ['department' => 'sew']) }}"
                           class="nav-link {{ request()->routeIs('history.*') && request()->route('department') === 'sew' ? 'active' : '' }}">
                            <i class="bi bi-scissors"></i> Sewing History
                        </a>
                    </li>
                @endif

                <li><span class="nav-section">Messages</span></li>
                <li class="nav-item">
                    <a href="{{ route('notifications.inbox') }}"
                       class="nav-link {{ request()->routeIs('notifications.inbox') ? 'active' : '' }} d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-bell"></i> Notifications</span>
                        <span id="sidebar-notif-badge"
                              class="badge bg-danger rounded-pill"
                              style="font-size:.65rem;display:none"></span>
                    </a>
                </li>
            @endif {{-- end isDeliveryIncharge else --}}
        @endauth

    </ul>
    </div>{{-- /sidebar-nav-scroll --}}

    @auth
        <div class="sidebar-footer mt-auto p-3 border-top border-white border-opacity-10">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-white bg-opacity-25 d-flex align-items-center justify-content-center"
                     style="width:32px;height:32px">
                    <i class="bi bi-person text-white"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="text-white fw-semibold text-truncate" style="font-size:.8rem">
                        {{ auth()->user()->name }}
                    </div>
                    <div class="text-white-50" style="font-size:.7rem">
                        {{ auth()->user()->role_label }}
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="btn btn-sm btn-outline-light w-100">
                    <i class="bi bi-box-arrow-left me-1"></i> Sign Out
                </button>
            </form>
        </div>
    @endauth
</nav>

{{-- ═══════════════════════════════════════════════ --}}
{{-- MAIN CONTENT                                     --}}
{{-- ═══════════════════════════════════════════════ --}}
<div id="main-content">

    {{-- Top bar --}}
    <header id="topbar" class="d-flex align-items-center px-3 px-lg-4 gap-3">
        {{-- Mobile sidebar toggle --}}
        <button class="btn btn-sm btn-outline-secondary d-lg-none"
                type="button"
                id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>

        {{-- Page title --}}
        <h1 class="h5 mb-0 fw-semibold text-truncate {{ auth()->check() && auth()->user()->isDeliveryIncharge() ? 'flex-shrink-0' : 'flex-grow-1' }}">
            @yield('page-title', 'Dashboard')
        </h1>

        {{-- Delivery Incharge inline nav links --}}
        @auth
        @if(auth()->user()->isDeliveryIncharge())
        <nav class="del-topnav align-items-center gap-1 flex-grow-1 ms-2">
            <a href="{{ route('dashboard.delivery') }}"
               class="{{ request()->routeIs('dashboard.delivery') ? 'active' : '' }}">
                <i class="bi bi-truck"></i><span class="d-none d-sm-inline">Delivery Queue</span>
            </a>
            <a href="{{ route('orders.index', ['stage' => 'ready']) }}"
               class="{{ request()->is('orders*') && request('stage') === 'ready' ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i><span class="d-none d-sm-inline">Ready Orders</span>
            </a>
            <a href="{{ route('notifications.inbox') }}"
               class="{{ request()->routeIs('notifications.inbox') ? 'active' : '' }} position-relative">
                <i class="bi bi-bell"></i><span class="d-none d-sm-inline">Notifications</span>
                <span id="topnav-notif-badge"
                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill"
                      style="background:#fff;color:var(--erp-delivery-red);font-size:.6rem;display:none">0</span>
            </a>
        </nav>
        @endif
        @endauth

        {{-- Date chip --}}
        <span class="badge bg-light text-secondary border d-none d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-calendar3"></i>
            {{ now()->format('D, d M Y') }}
        </span>

        @auth
            {{-- Delivery Incharge: logout button next to date (no sidebar) --}}
            @if(auth()->user()->isDeliveryIncharge())
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm" style="color:#fff;border:1px solid rgba(255,255,255,.5);background:transparent"
                            title="Sign Out">
                        <i class="bi bi-box-arrow-right me-1"></i>
                        <span class="d-none d-sm-inline">Sign Out</span>
                    </button>
                </form>
            @endif
        @endauth

        @auth
            {{-- Notification bell --}}
            <a href="{{ route('notifications.inbox') }}"
               class="btn btn-sm btn-outline-secondary position-relative"
               title="Notifications">
                <i class="bi bi-bell fs-6"></i>
                <span id="notif-badge"
                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                      style="font-size:.6rem;display:none">0</span>
            </a>

            <div class="dropdown d-none d-lg-block">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                        data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i>
                    {{ auth()->user()->name }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <span class="dropdown-item-text small text-muted">
                            {{ auth()->user()->role_label }}
                        </span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-left me-1"></i> Sign Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        @endauth
    </header>

    {{-- Flash messages --}}
    <div class="px-3 px-lg-4 pt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                {{ session('success') }}
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                {{ session('error') }}
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
            </div>
        @endif
    </div>

    {{-- Page content --}}
    <main class="px-3 px-lg-4 py-3 pb-5">
        @yield('content')
    </main>

</div>

{{-- Bootstrap 5 JS --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc4s9bIOgUxi8T/jzmzGVCcWhNxjnbEiP0UtzHnpUj15"
        crossorigin="anonymous"></script>

{{-- Sidebar toggle for mobile --}}
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('show');
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function (e) {
        const sidebar = document.getElementById('sidebar');
        const toggle  = document.getElementById('sidebarToggle');
        if (sidebar.classList.contains('show')
            && !sidebar.contains(e.target)
            && !toggle.contains(e.target)) {
            sidebar.classList.remove('show');
        }
    });
</script>

@auth
<script>
    // Poll for unread notification count every 60 seconds
    async function fetchNotifCount() {
        try {
            const res  = await fetch('{{ route("notifications.unread-count") }}', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const count = data.count ?? 0;

            // Topbar bell badge
            const topBadge = document.getElementById('notif-badge');
            if (topBadge) {
                topBadge.textContent = count;
                topBadge.style.display = count > 0 ? '' : 'none';
            }

            // Sidebar badge
            const sideBadge = document.getElementById('sidebar-notif-badge');
            if (sideBadge) {
                sideBadge.textContent = count;
                sideBadge.style.display = count > 0 ? '' : 'none';
            }

            // Delivery topnav badge
            const topNavBadge = document.getElementById('topnav-notif-badge');
            if (topNavBadge) {
                topNavBadge.textContent = count;
                topNavBadge.style.display = count > 0 ? '' : 'none';
            }
        } catch (e) {}
    }

    fetchNotifCount();
    setInterval(fetchNotifCount, 60000);
</script>
@endauth

@stack('scripts')

{{-- ── Sortable tables ──────────────────────────────────────
     Works on any <table data-sortable>.
     Headers: <th class="sort-th" data-col="N">
     Cells:   <td data-val="sortable-value">
     data-default="asc|desc" on a th sets the initial sort column.
──────────────────────────────────────────────────────────── --}}
<style>
    .sort-th { cursor: pointer; user-select: none; white-space: nowrap; }
    .sort-th::after { content: ' \F282'; font-family: 'bootstrap-icons'; font-size: .7rem; opacity: .35; }
    .sort-th.sort-asc::after  { content: ' \F57A'; opacity: 1; color: var(--bs-primary); }
    .sort-th.sort-desc::after { content: ' \F574'; opacity: 1; color: var(--bs-primary); }
</style>
<script>
(function () {
    function cellVal(row, col) {
        const td = row.cells[col];
        if (!td) return '';
        const v = td.dataset.val ?? td.innerText.trim();
        return isNaN(v) ? v.toLowerCase() : Number(v);
    }

    function sortTable(table, col, dir) {
        const tbody = table.tBodies[0];
        const rows  = Array.from(tbody.rows);
        rows.sort((a, b) => {
            const va = cellVal(a, col), vb = cellVal(b, col);
            if (va < vb) return dir === 'asc' ? -1 :  1;
            if (va > vb) return dir === 'asc' ?  1 : -1;
            return 0;
        });
        rows.forEach(r => tbody.appendChild(r));

        // Update header arrows
        table.querySelectorAll('.sort-th').forEach(th => {
            th.classList.remove('sort-asc', 'sort-desc');
            if (parseInt(th.dataset.col) === col) {
                th.classList.add(dir === 'asc' ? 'sort-asc' : 'sort-desc');
            }
        });

        // Store current sort state on the table element
        table._sortCol = col;
        table._sortDir = dir;
    }

    function initSortable(table) {
        // Find default column (data-default attribute)
        let defaultCol = 0, defaultDir = 'asc';
        table.querySelectorAll('.sort-th[data-default]').forEach(th => {
            defaultCol = parseInt(th.dataset.col);
            defaultDir = th.dataset.default || 'asc';
        });

        // Apply default sort silently
        sortTable(table, defaultCol, defaultDir);

        // Click handlers
        table.querySelectorAll('.sort-th').forEach(th => {
            th.addEventListener('click', () => {
                const col = parseInt(th.dataset.col);
                const cur = table._sortCol;
                const dir = (cur === col && table._sortDir === 'asc') ? 'desc' : 'asc';
                sortTable(table, col, dir);
            });
        });
    }

    // Reset buttons
    document.addEventListener('click', e => {
        const btn = e.target.closest('.queue-sort-reset');
        if (!btn) return;
        const table = document.getElementById(btn.dataset.table);
        if (!table) return;
        // Reset to default col
        let defaultCol = 0, defaultDir = 'asc';
        table.querySelectorAll('.sort-th[data-default]').forEach(th => {
            defaultCol = parseInt(th.dataset.col);
            defaultDir = th.dataset.default || 'asc';
        });
        sortTable(table, defaultCol, defaultDir);
    });

    // Init all sortable tables on page load and after any Blade render
    function initAll() {
        document.querySelectorAll('table[data-sortable]').forEach(t => {
            if (!t._sortInitialised) {
                t._sortInitialised = true;
                initSortable(t);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initAll);
})();
</script>
</body>
</html>
