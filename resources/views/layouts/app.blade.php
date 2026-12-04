<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Material Registration') · EuroMega Atlantic Nigeria</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon-32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-title">EUROMEGA</span>
            <span class="brand-sub">ATLANTIC NIGERIA LIMITED</span>
        </a>

        @auth
            <nav class="topnav">
                @if (auth()->user()->isApprover())
                    <a href="{{ route('approvals.index') }}" class="navlink {{ request()->routeIs('approvals.*') ? 'active' : '' }}">
                        Approvals
                        @if (($pendingCount = auth()->user()->pendingApprovalsCount()) > 0)
                            <span class="pill">{{ $pendingCount }}</span>
                        @endif
                    </a>
                @endif

                @if (auth()->user()->isPreparer())
                    <a href="{{ route('requests.index') }}" class="navlink {{ request()->routeIs('requests.*') ? 'active' : '' }}">
                        My material forms
                        @if (($returnedCount = auth()->user()->returnedRequestsCount()) > 0)
                            <span class="pill pill-alert">{{ $returnedCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('requests.create') }}" class="navlink nav-cta">New form</a>
                @endif

                @if (auth()->user()->isIt())
                    <a href="{{ route('registration.index') }}" class="navlink {{ request()->routeIs('registration.*') ? 'active' : '' }}">
                        SAP registration
                        @if (($awaitingSap = auth()->user()->awaitingSapRegistrationCount()) > 0)
                            <span class="pill">{{ $awaitingSap }}</span>
                        @endif
                    </a>
                    <a href="{{ route('users.index') }}" class="navlink {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        Users
                    </a>
                    <a href="{{ route('users.approvers') }}" class="navlink {{ request()->routeIs('users.approvers') ? 'active' : '' }}">
                        Approver access
                    </a>
                @endif

                <a href="{{ route('password.change') }}" class="navlink {{ request()->routeIs('password.change') ? 'active' : '' }}">
                    Change password
                </a>

                <span class="whoami">
                    {{ auth()->user()->name }}
                    <small>{{ auth()->user()->roleLabel() }}</small>
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-button">Sign out</button>
                </form>
            </nav>
        @endauth
    </header>

    <main class="page">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error" role="alert">
                <strong>Please check the form:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="{{ asset('js/password-toggle.js') }}" defer></script>
</body>
</html>
