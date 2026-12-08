@extends('layouts.app')

@section('title', 'Account')

@section('content')
<div data-page="account" class="space-y-8">
    <header class="border-b border-[var(--sp-border)] pb-5">
        <h1 class="sp-heading-display font-bold text-[var(--sp-ink)]">Account &amp; Scan History</h1>
        <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--sp-ink-muted)]">
            Sign in or create an account backed by Supabase PostgreSQL so each user keeps an isolated scan history and dashboard summary.
        </p>
    </header>

    @if (session('status'))
        <div
            role="status"
            class="rounded-lg border border-[var(--sp-accent-text)]/30 bg-[var(--sp-accent-soft)] px-4 py-3 text-sm font-semibold text-[var(--sp-accent-text)]"
        >
            {{ session('status') }}
        </div>
    @endif

    @guest
        @php
            $activeAuthTab = ($errors->register->any() || request()->query('mode') === 'register') ? 'register' : 'signin';
        @endphp

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
            <section aria-label="Sign in or create an account" class="min-w-0 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:p-6 lg:col-span-7">
                <div role="tablist" aria-label="Account access mode" class="grid w-full grid-cols-2 rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] p-1 sm:inline-flex sm:w-auto">
                    <button
                        type="button"
                        role="tab"
                        id="tab-auth-signin"
                        aria-selected="{{ $activeAuthTab === 'signin' ? 'true' : 'false' }}"
                        aria-controls="panel-auth-signin"
                        data-auth-tab="signin"
                        class="min-h-11 rounded px-3 text-center text-sm font-semibold transition-colors sm:px-4 {{ $activeAuthTab === 'signin' ? 'bg-[var(--sp-forest)] text-[var(--sp-forest-ink)]' : 'text-[var(--sp-ink-muted)] hover:text-[var(--sp-ink)]' }}"
                    >
                        Sign In
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-auth-register"
                        aria-selected="{{ $activeAuthTab === 'register' ? 'true' : 'false' }}"
                        aria-controls="panel-auth-register"
                        data-auth-tab="register"
                        class="min-h-11 rounded px-3 text-center text-sm font-semibold transition-colors sm:px-4 {{ $activeAuthTab === 'register' ? 'bg-[var(--sp-forest)] text-[var(--sp-forest-ink)]' : 'text-[var(--sp-ink-muted)] hover:text-[var(--sp-ink)]' }}"
                    >
                        Create Account
                    </button>
                </div>

                {{-- Sign In Panel --}}
                <div
                    id="panel-auth-signin"
                    role="tabpanel"
                    aria-labelledby="tab-auth-signin"
                    @if ($activeAuthTab !== 'signin') hidden @endif
                    class="mt-6"
                >
                    <form method="POST" action="{{ route('account.login') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="signin-email" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Email Address
                            </label>
                            <input
                                id="signin-email"
                                name="email"
                                type="email"
                                autocomplete="email"
                                required
                                value="{{ old('email') }}"
                                placeholder="email@example.com"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                            >
                        </div>

                        <div>
                            <label for="signin-password" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Password
                            </label>
                            <input
                                id="signin-password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                placeholder="Enter your password"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                            >
                        </div>

                        <label for="signin-remember" class="flex min-h-11 items-center gap-2.5 text-xs text-[var(--sp-ink)]">
                            <input
                                id="signin-remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 shrink-0 accent-[var(--sp-accent)]"
                            >
                            <span>Keep me signed in on this browser</span>
                        </label>

                        @if ($errors->login->any())
                            <div
                                role="alert"
                                class="rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] px-4 py-3 text-xs font-medium text-[var(--sp-error-text)]"
                            >
                                {{ $errors->login->first() }}
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex min-h-12 w-full items-center justify-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] transition-colors hover:bg-[var(--sp-accent-hover)] sm:w-auto"
                        >
                            Sign In to Account
                        </button>
                    </form>
                </div>

                {{-- Create Account Panel --}}
                <div
                    id="panel-auth-register"
                    role="tabpanel"
                    aria-labelledby="tab-auth-register"
                    @if ($activeAuthTab !== 'register') hidden @endif
                    class="mt-6"
                >
                    <form method="POST" action="{{ route('account.register') }}" class="space-y-4">
                        @csrf

                        <div>
                            <label for="register-name" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Display Name
                            </label>
                            <input
                                id="register-name"
                                name="name"
                                type="text"
                                autocomplete="name"
                                required
                                value="{{ old('name') }}"
                                placeholder="Your Name"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                            >
                        </div>

                        <div>
                            <label for="register-email" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Email Address
                            </label>
                            <input
                                id="register-email"
                                name="email"
                                type="email"
                                autocomplete="email"
                                required
                                value="{{ old('email') }}"
                                placeholder="email@example.com"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                            >
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="register-password" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                    Password
                                </label>
                                <input
                                    id="register-password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                    placeholder="Minimum 6 characters"
                                    class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                                >
                            </div>

                            <div>
                                <label for="register-password-confirm" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                    Confirm Password
                                </label>
                                <input
                                    id="register-password-confirm"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                    placeholder="Re-enter password"
                                    class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)] placeholder:text-[var(--sp-ink-muted)]/70"
                                >
                            </div>
                        </div>

                        <label for="register-copy-guest" class="flex min-h-11 items-center gap-2.5 rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 py-2 text-xs text-[var(--sp-ink)]">
                            <input
                                id="register-copy-guest"
                                name="copy_guest_scans"
                                type="checkbox"
                                value="1"
                                @checked(old('copy_guest_scans'))
                                class="h-4 w-4 shrink-0 accent-[var(--sp-accent)]"
                            >
                            <span>Copy current Guest scans into this new account (leave unchecked to start empty)</span>
                        </label>

                        @if ($errors->register->any())
                            <div
                                role="alert"
                                class="rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] px-4 py-3 text-xs font-medium text-[var(--sp-error-text)]"
                            >
                                {{ $errors->register->first() }}
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex min-h-12 w-full items-center justify-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] transition-colors hover:bg-[var(--sp-accent-hover)] sm:w-auto"
                        >
                            Create Account
                        </button>
                    </form>
                </div>
            </section>

            <aside class="min-w-0 space-y-5 lg:col-span-5">
                <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5">
                    <h2 class="text-sm font-bold text-[var(--sp-ink)]">Current Session: Guest</h2>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--sp-ink-muted)]">
                        Currently browsing as Guest. Scans taken before signing in stay in the separate Guest bucket.
                    </p>
                    <p class="sp-tabular mt-3 font-mono text-sm font-semibold text-[var(--sp-ink)]">
                        {{ $scanCount }} saved Guest {{ $scanCount === 1 ? 'scan' : 'scans' }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <a
                            href="{{ route('history.index') }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            View Guest History
                        </a>
                        <a
                            href="{{ route('scan.create') }}"
                            class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-3.5 text-xs font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                        >
                            Scan Packaging
                        </a>
                    </div>
                </div>

                <p class="rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/70 px-4 py-3 text-xs leading-relaxed text-[var(--sp-ink-muted)]">
                    <strong class="font-semibold text-[var(--sp-ink)]">Supabase Persistence Active:</strong>
                    Accounts, sessions, and per-user scan records are stored in Supabase PostgreSQL.
                </p>
            </aside>
        </div>
    @else
        @php
            $userParts = preg_split('/\s+/', trim($user->name), -1, PREG_SPLIT_NO_EMPTY);
            $userInitials = count($userParts) >= 2
                ? strtoupper(mb_substr($userParts[0], 0, 1) . mb_substr($userParts[1], 0, 1))
                : strtoupper(mb_substr(trim($user->name), 0, 2));
            $deleteOpen = $errors->deleteAccount->any();
        @endphp

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
            <section aria-label="Active account details" class="min-w-0 space-y-6 lg:col-span-7">
                <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-3.5 sm:gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-[var(--sp-forest)] font-mono text-xl font-bold text-[var(--sp-forest-ink)]">
                                {{ $userInitials }}
                            </div>
                            <div class="min-w-0">
                                <h2 class="break-words text-lg font-bold text-[var(--sp-ink)]">{{ $user->name }}</h2>
                                <p class="break-all font-mono text-xs text-[var(--sp-ink-muted)]">{{ $user->email }}</p>
                            </div>
                        </div>
                        <span class="rounded bg-[var(--sp-accent-soft)] px-2.5 py-1 font-mono text-xs font-semibold text-[var(--sp-accent-text)]">
                            Signed In (Supabase)
                        </span>
                    </div>

                    <dl class="mt-5 grid grid-cols-1 gap-4 border-t border-[var(--sp-border)] pt-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="text-[var(--sp-ink-muted)]">Saved Scans in This Account</dt>
                            <dd class="sp-tabular mt-1 font-mono text-base font-semibold text-[var(--sp-ink)]">
                                {{ $scanCount }} {{ $scanCount === 1 ? 'scan' : 'scans' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[var(--sp-ink-muted)]">Member Since</dt>
                            <dd class="mt-1 font-mono text-sm font-medium text-[var(--sp-ink)]">{{ $user->created_at?->format('M j, Y') ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('history.index') }}"
                            class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-4 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                        >
                            Open My History
                        </a>
                        <a
                            href="{{ route('scan.create') }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Scan Packaging
                        </a>
                        <form method="POST" action="{{ route('account.logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                            >
                                Sign Out (Use Guest)
                            </button>
                        </form>
                    </div>
                </div>

                <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:p-6">
                    <h2 class="text-sm font-bold text-[var(--sp-ink)]">Update Display Name</h2>
                    <form method="POST" action="{{ route('account.profile.update') }}" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        @method('PATCH')
                        <div class="flex-1">
                            <label for="profile-edit-name" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Display Name
                            </label>
                            <input
                                id="profile-edit-name"
                                name="name"
                                type="text"
                                required
                                value="{{ old('name', $user->name) }}"
                                placeholder="Your Name"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-sm text-[var(--sp-ink)]"
                            >
                        </div>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-5 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Save Name
                        </button>
                    </form>
                    @if ($errors->profile->any())
                        <p role="alert" class="mt-3 text-xs font-semibold text-[var(--sp-error-text)]">
                            {{ $errors->profile->first() }}
                        </p>
                    @endif
                </div>

                <div class="rounded-lg border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)]/50 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-[var(--sp-error-text)]">Delete Account</h2>
                            <p class="mt-0.5 text-xs text-[var(--sp-ink-muted)]">
                                Permanently deletes your Supabase account, saved scans, and stored packaging images.
                            </p>
                        </div>
                        <button
                            type="button"
                            id="btn-delete-account"
                            @if ($deleteOpen) hidden @endif
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-surface)] px-4 text-xs font-semibold text-[var(--sp-error-text)] hover:bg-[var(--sp-error-bg)]"
                        >
                            Delete Account
                        </button>
                    </div>

                    <form
                        id="form-delete-account"
                        method="POST"
                        action="{{ route('account.destroy') }}"
                        @if (! $deleteOpen) hidden @endif
                        class="mt-4 space-y-3 border-t border-[var(--sp-error-border)] pt-4"
                    >
                        @csrf
                        @method('DELETE')
                        <div>
                            <label for="delete-current-password" class="block text-xs font-semibold text-[var(--sp-ink)]">
                                Confirm Current Password
                            </label>
                            <input
                                id="delete-current-password"
                                name="current_password"
                                type="password"
                                autocomplete="current-password"
                                required
                                placeholder="Enter your password to confirm"
                                class="mt-1.5 min-h-11 w-full rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-surface)] px-3.5 text-sm text-[var(--sp-ink)] sm:max-w-sm"
                            >
                        </div>

                        @if ($errors->deleteAccount->any())
                            <p role="alert" class="text-xs font-semibold text-[var(--sp-error-text)]">
                                {{ $errors->deleteAccount->first() }}
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="submit"
                                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-error-text)] px-4 text-xs font-semibold text-white hover:opacity-90"
                            >
                                Confirm Delete
                            </button>
                            <button
                                type="button"
                                id="btn-cancel-delete-account"
                                class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-3 text-xs font-semibold text-[var(--sp-ink)]"
                            >
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <aside class="min-w-0 space-y-5 lg:col-span-5">
                <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5">
                    <h2 class="text-sm font-bold text-[var(--sp-ink)]">Account Storage</h2>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--sp-ink-muted)]">Supabase User ID</dt>
                            <dd class="sp-tabular font-mono font-semibold text-[var(--sp-ink)]">#{{ $user->id }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--sp-ink-muted)]">Saved Scans</dt>
                            <dd class="sp-tabular font-mono font-semibold text-[var(--sp-ink)]">{{ $scanCount }}</dd>
                        </div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Dashboard
                        </a>
                        <a
                            href="{{ route('history.index') }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            History
                        </a>
                    </div>
                </div>

                <p class="rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/70 px-4 py-3 text-xs leading-relaxed text-[var(--sp-ink-muted)]">
                    <strong class="font-semibold text-[var(--sp-ink)]">Supabase Persistence Active:</strong>
                    Your account, session, and scan history are persisted in Supabase PostgreSQL and scoped strictly to your user ID.
                </p>
            </aside>
        </div>
    @endguest
</div>
@endsection
