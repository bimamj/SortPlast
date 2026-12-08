@php
    $authUser = auth()->user();
    $authParts = $authUser ? preg_split('/\s+/', trim($authUser->name), -1, PREG_SPLIT_NO_EMPTY) : [];
    $authInitials = count($authParts) >= 2
        ? strtoupper(mb_substr($authParts[0], 0, 1) . mb_substr($authParts[1], 0, 1))
        : ($authUser ? strtoupper(mb_substr(trim($authUser->name), 0, 2)) : 'G');
    $authFirstName = ($authUser && count($authParts) > 0) ? $authParts[0] : 'Account';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SortPlast') | Plastic Resin Identification</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sortplast_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
                if (localStorage.getItem('sortplast_show_confidence') === 'true') {
                    document.documentElement.setAttribute('data-show-confidence', 'true');
                }
            } catch (e) {}
        })();
    </script>

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased selection:bg-[var(--sp-accent-soft)] selection:text-[var(--sp-ink)]">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-[var(--sp-accent)] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-[var(--sp-accent-ink)]"
    >
        Skip to main content
    </a>

    <header class="sticky top-0 z-30 border-b border-[var(--sp-border)] bg-[var(--sp-bg)]/95 backdrop-blur-sm">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-3 py-2.5 sm:gap-4 sm:px-6 sm:py-3">
            <a
                href="{{ route('home') }}"
                class="inline-flex min-h-11 shrink-0 items-center rounded-md transition-opacity hover:opacity-90"
            >
                <img
                    src="{{ asset('images/sortplast-logo-light.webp') }}"
                    alt="SortPlast"
                    width="1024"
                    height="333"
                    fetchpriority="high"
                    decoding="async"
                    class="block h-7 w-auto dark:hidden sm:h-9"
                >
                <img
                    src="{{ asset('images/sortplast-logo-dark.webp') }}"
                    alt="SortPlast"
                    width="1024"
                    height="333"
                    fetchpriority="high"
                    decoding="async"
                    class="hidden h-7 w-auto dark:block sm:h-9"
                >
            </a>

            <nav aria-label="Primary navigation" class="hidden items-center gap-1.5 md:flex">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm font-semibold transition-colors {{ request()->routeIs('home') ? 'bg-[var(--sp-surface)] text-[var(--sp-ink)] ring-1 ring-[var(--sp-border)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)] hover:text-[var(--sp-ink)]' }}"
                    @if (request()->routeIs('home')) aria-current="page" @endif
                >
                    Dashboard
                </a>
                <a
                    href="{{ route('scan.create') }}"
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm font-semibold transition-colors {{ request()->routeIs('scan.create') ? 'bg-[var(--sp-surface)] text-[var(--sp-ink)] ring-1 ring-[var(--sp-border)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)] hover:text-[var(--sp-ink)]' }}"
                    @if (request()->routeIs('scan.create')) aria-current="page" @endif
                >
                    Camera / Scan
                </a>
                <a
                    href="{{ route('history.index') }}"
                    class="inline-flex min-h-11 items-center rounded-md px-3.5 text-sm font-semibold transition-colors {{ request()->routeIs('history.index') || request()->routeIs('scans.show') ? 'bg-[var(--sp-surface)] text-[var(--sp-ink)] ring-1 ring-[var(--sp-border)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)] hover:text-[var(--sp-ink)]' }}"
                    @if (request()->routeIs('history.index')) aria-current="page" @endif
                >
                    History
                </a>
            </nav>

            <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
                <a
                    href="{{ route('account.index') }}"
                    data-account-nav-link
                    class="inline-flex min-h-11 min-w-0 items-center gap-1.5 rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-2 text-xs font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)] sm:gap-2 sm:px-2.5 {{ request()->routeIs('account.index') ? 'ring-1 ring-[var(--sp-accent-text)]' : '' }}"
                    @if (request()->routeIs('account.index')) aria-current="page" @endif
                >
                    <span
                        data-account-nav-initials
                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded bg-[var(--sp-forest)] font-mono text-[11px] font-bold text-[var(--sp-forest-ink)]"
                    >{{ $authInitials }}</span>
                    <span data-account-nav-name class="hidden min-[360px]:inline max-w-20 sm:max-w-28 truncate text-xs font-semibold">{{ $authUser ? $authUser->name : 'Sign In' }}</span>
                </a>

                <button
                    type="button"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Toggle color theme"
                    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-2.5 text-xs font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)] active:scale-[0.99] sm:px-3"
                >
                    <span data-theme-icon aria-hidden="true" class="font-mono text-[11px]">LIGHT</span>
                    <span class="hidden sm:inline" data-theme-label>Theme</span>
                </button>

                <a
                    href="{{ route('scan.create') }}"
                    class="hidden min-h-11 items-center justify-center rounded-md bg-[var(--sp-accent)] px-4 text-sm font-semibold text-[var(--sp-accent-ink)] transition-colors hover:bg-[var(--sp-accent-hover)] sm:inline-flex"
                >
                    Scan Packaging
                </a>
            </div>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-6xl px-3.5 py-5 sm:px-6 sm:py-10">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/55">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-6 text-sm text-[var(--sp-ink-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <img
                    src="{{ asset('images/sortplast-logo-light.webp') }}"
                    alt="SortPlast"
                    width="1024"
                    height="333"
                    loading="lazy"
                    decoding="async"
                    class="block h-7 w-auto dark:hidden"
                >
                <img
                    src="{{ asset('images/sortplast-logo-dark.webp') }}"
                    alt="SortPlast"
                    width="1024"
                    height="333"
                    loading="lazy"
                    decoding="async"
                    class="hidden h-7 w-auto dark:block"
                >
                <p class="mt-2 text-xs">
                    Plastic Resin Identification Guide (Codes 1 to 7). Laravel + Supabase + Django Cascade SVM.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium">
                <a href="{{ route('home') }}" class="underline-offset-4 hover:text-[var(--sp-ink)] hover:underline">Dashboard</a>
                <a href="{{ route('scan.create') }}" class="underline-offset-4 hover:text-[var(--sp-ink)] hover:underline">Scanner</a>
                <a href="{{ route('history.index') }}" class="underline-offset-4 hover:text-[var(--sp-ink)] hover:underline">Scan History</a>
                <a href="{{ route('account.index') }}" class="underline-offset-4 hover:text-[var(--sp-ink)] hover:underline">Account</a>
            </div>
        </div>
    </footer>

    <nav
        aria-label="Mobile navigation"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--sp-border)] bg-[var(--sp-surface)] px-2 pt-1.5 pb-[calc(0.45rem+env(safe-area-inset-bottom))] md:hidden"
    >
        <div class="mx-auto grid max-w-md grid-cols-4 gap-1.5">
            <a
                href="{{ route('home') }}"
                class="flex min-h-11 min-w-0 flex-col items-center justify-center rounded-md px-1.5 py-1 text-[11px] font-semibold transition-colors sm:text-xs {{ request()->routeIs('home') ? 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)]' }}"
                @if (request()->routeIs('home')) aria-current="page" @endif
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true" class="mb-0.5 h-4 w-4">
                    <rect x="2.5" y="2.5" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.75" />
                    <rect x="11.5" y="2.5" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.75" />
                    <rect x="2.5" y="11.5" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.75" />
                    <rect x="11.5" y="11.5" width="6" height="6" rx="1" stroke="currentColor" stroke-width="1.75" />
                </svg>
                <span class="max-w-full truncate">Dashboard</span>
            </a>
            <a
                href="{{ route('scan.create') }}"
                class="flex min-h-11 min-w-0 flex-col items-center justify-center rounded-md px-1.5 py-1 text-[11px] font-semibold transition-colors sm:text-xs {{ request()->routeIs('scan.create') ? 'bg-[var(--sp-accent)] text-[var(--sp-accent-ink)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)]' }}"
                @if (request()->routeIs('scan.create')) aria-current="page" @endif
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true" class="mb-0.5 h-4 w-4">
                    <path d="M3 6.5V4C3 3.44772 3.44772 3 4 3H6.5M13.5 3H16C16.5523 3 17 3.44772 17 4V6.5M17 13.5V16C17 16.5523 16.5523 17 16 17H13.5M6.5 17H4C3.44772 17 3 16.5523 3 16V13.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" />
                    <circle cx="10" cy="10" r="2.75" stroke="currentColor" stroke-width="1.75" />
                </svg>
                <span class="max-w-full truncate">Scan</span>
            </a>
            <a
                href="{{ route('history.index') }}"
                class="flex min-h-11 min-w-0 flex-col items-center justify-center rounded-md px-1.5 py-1 text-[11px] font-semibold transition-colors sm:text-xs {{ request()->routeIs('history.index') || request()->routeIs('scans.show') ? 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)]' }}"
                @if (request()->routeIs('history.index')) aria-current="page" @endif
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true" class="mb-0.5 h-4 w-4">
                    <path d="M4 5.5H16M4 10H16M4 14.5H11" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                </svg>
                <span class="max-w-full truncate">History</span>
            </a>
            <a
                href="{{ route('account.index') }}"
                class="flex min-h-11 min-w-0 flex-col items-center justify-center rounded-md px-1.5 py-1 text-[11px] font-semibold transition-colors sm:text-xs {{ request()->routeIs('account.index') ? 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'text-[var(--sp-ink-muted)] hover:bg-[var(--sp-surface-alt)]' }}"
                @if (request()->routeIs('account.index')) aria-current="page" @endif
            >
                <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true" class="mb-0.5 h-4 w-4">
                    <circle cx="10" cy="7" r="3" stroke="currentColor" stroke-width="1.75" />
                    <path d="M4.5 16.5C5.5 13.8 7.5 12.5 10 12.5C12.5 12.5 14.5 13.8 15.5 16.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                </svg>
                <span data-mobile-account-label class="max-w-full truncate">{{ $authFirstName }}</span>
            </a>
        </div>
    </nav>

    @php
        $sortplastAuthPayload = [
            'authenticated' => (bool) $authUser,
            'id' => $authUser?->id,
            'name' => $authUser?->name,
            'email' => $authUser?->email,
            'bucket' => $authUser ? 'user-' . $authUser->id : 'guest',
        ];
    @endphp
    <script>
        window.__SORTPLAST_PLASTICS__ = @json(config('plastics.classes', []));
        window.__SORTPLAST_AUTH__ = @json($sortplastAuthPayload);
    </script>
    @stack('scripts')
</body>
</html>
