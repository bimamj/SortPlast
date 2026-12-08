@extends('layouts.app')

@section('title', 'Scan History')

@section('content')
<div data-page="history" class="space-y-8">
    <header class="flex flex-col gap-4 border-b border-[var(--sp-border)] pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="sp-heading-display font-bold text-[var(--sp-ink)]">Scan History</h1>
            <p class="mt-1.5 text-sm text-[var(--sp-ink-muted)]">
                Inspect previously scanned plastic symbols, filter by resin type, or remove stored entries.
            </p>
            <p class="mt-2 break-words text-xs text-[var(--sp-ink-muted)]">
                Showing history for: <strong id="history-active-account" class="font-semibold text-[var(--sp-ink)]">{{ auth()->user()?->name ?? 'Guest' }}</strong>
                <a href="{{ route('account.index') }}" class="ml-2 font-semibold text-[var(--sp-accent-text)] underline underline-offset-4 hover:text-[var(--sp-ink)]">
                    Switch account
                </a>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a
                href="{{ route('scan.create') }}"
                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
            >
                New Scan
            </a>
        </div>
    </header>

    @if (session('status'))
        <div
            role="status"
            class="rounded-lg border border-[var(--sp-accent-text)]/30 bg-[var(--sp-accent-soft)] px-4 py-3 text-sm font-semibold text-[var(--sp-accent-text)]"
        >
            {{ session('status') }}
        </div>
    @endif

    {{-- Filter & Utility Bar --}}
    <section aria-label="Filter scan history" class="flex flex-col gap-4 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:flex-row sm:items-end sm:justify-between">
        <form id="history-filter-form" method="GET" action="{{ route('history.index') }}" class="flex w-full min-w-0 flex-col gap-2 sm:w-auto sm:flex-row sm:items-end">
            <div class="flex w-full min-w-0 flex-col gap-2 sm:w-72">
                <label for="history-type-filter" class="text-xs font-semibold text-[var(--sp-ink)]">
                    Filter by Plastic Resin Type
                </label>
                <select
                    id="history-type-filter"
                    name="type"
                    class="min-h-11 w-full max-w-full min-w-0 rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3 text-sm text-[var(--sp-ink)]"
                >
                    <option value="ALL" @selected($selectedType === 'ALL')>All Scan Results</option>
                    @foreach ($plastics as $code => $plastic)
                        <option value="{{ $code }}" @selected($selectedType === $code)>
                            #{{ $plastic['resin_number'] }} {{ $plastic['code'] }} ({{ $plastic['full_name'] }})
                        </option>
                    @endforeach
                    <option value="NOT_FOUND" @selected($selectedType === 'NOT_FOUND')>No Sign Detected</option>
                </select>
            </div>
            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
            >
                Apply Filter
            </button>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
            <button
                type="button"
                data-confidence-toggle
                aria-pressed="false"
                class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)]"
            >
                Show Confidence
            </button>
            <p class="sp-tabular font-mono text-xs text-[var(--sp-ink-muted)]">
                {{ $scans->total() }} {{ $scans->total() === 1 ? 'record' : 'records' }}
            </p>
        </div>
    </section>

    @if ($scans->isEmpty())
        <div class="rounded-lg border border-dashed border-[var(--sp-border)] bg-[var(--sp-surface)] p-6 sm:p-10">
            @if ($totalUserScans === 0)
                <h2 class="text-base font-bold text-[var(--sp-ink)]">No scans saved yet</h2>
                <p class="mt-1.5 max-w-lg text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                    Start by scanning a plastic packaging symbol with your camera or uploading an image.
                </p>
            @else
                <h2 class="break-words text-base font-bold text-[var(--sp-ink)]">No scans match filter "{{ $selectedType }}"</h2>
                <p class="mt-1.5 max-w-lg text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                    Clear the active filter to view your other saved scans.
                </p>
            @endif
            <div class="mt-5 flex flex-wrap gap-3">
                @if ($totalUserScans > 0)
                    <a
                        href="{{ route('history.index') }}"
                        class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                    >
                        Show All Scans
                    </a>
                @endif
                <a
                    href="{{ route('scan.create') }}"
                    class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-4 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                >
                    Scan Packaging
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($scans as $scan)
                @php
                    $isDetected = $scan->status === 'detected' && $scan->plasticType !== null;
                    $pct = (int) round(($scan->confidence ?? 0) * 100);
                @endphp
                <article class="flex flex-col overflow-hidden rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)]">
                    <a href="{{ route('scans.show', $scan) }}" class="block aspect-[4/3] w-full overflow-hidden bg-[#0f1714]">
                        <img
                            src="{{ $scan->imageUrl() }}"
                            alt="{{ $isDetected ? $scan->plasticType->code . ' scan thumbnail' : 'Unrecognized plastic image' }}"
                            width="320"
                            height="240"
                            class="h-full w-full object-cover transition-transform hover:scale-[1.02]"
                        >
                    </a>
                    <div class="flex min-w-0 flex-1 flex-col justify-between gap-4 p-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded px-2 py-0.5 font-mono text-xs font-semibold {{ $isDetected ? 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'bg-[var(--sp-warn-bg)] text-[var(--sp-warn-text)]' }}">
                                    {{ $isDetected ? '#' . $scan->plasticType->resin_number . ' ' . $scan->plasticType->code : 'Not Detected' }}
                                </span>
                                <span data-confidence-display class="sp-tabular font-mono text-xs text-[var(--sp-ink-muted)]">{{ $pct }}%</span>
                            </div>
                            <h2 class="mt-2.5 text-sm font-bold text-[var(--sp-ink)]">
                                {{ $isDetected ? $scan->plasticType->full_name : 'No sign detected' }}
                            </h2>
                            <p class="mt-1 text-xs text-[var(--sp-ink-muted)]">
                                {{ $scan->created_at?->format('M j, Y g:i A') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--sp-border)] pt-3">
                            <a
                                href="{{ route('scans.show', $scan) }}"
                                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-bg)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] ring-1 ring-[var(--sp-border)] hover:bg-[var(--sp-surface-alt)]"
                            >
                                View Details
                            </a>

                            <div class="flex items-center gap-1.5" data-inline-delete>
                                <button
                                    type="button"
                                    data-delete-arm
                                    class="inline-flex min-h-11 items-center rounded-md px-3 text-xs font-semibold text-[var(--sp-error-text)] hover:bg-[var(--sp-error-bg)]"
                                >
                                    Delete
                                </button>
                                <form method="POST" action="{{ route('scans.destroy', $scan) }}" data-delete-confirm hidden class="flex items-center gap-1.5">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-error-text)] px-3 text-xs font-semibold text-white hover:opacity-90"
                                    >
                                        Confirm
                                    </button>
                                    <button
                                        type="button"
                                        data-delete-cancel
                                        class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-2.5 text-xs font-semibold text-[var(--sp-ink)]"
                                    >
                                        Cancel
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($scans->hasPages())
            <nav aria-label="History pages" class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--sp-border)] pt-5">
                <p class="sp-tabular font-mono text-xs text-[var(--sp-ink-muted)]">
                    Page {{ $scans->currentPage() }} of {{ $scans->lastPage() }}
                </p>
                <div class="flex items-center gap-2">
                    @if ($scans->onFirstPage())
                        <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] opacity-45">
                            Previous
                        </span>
                    @else
                        <a
                            href="{{ $scans->previousPageUrl() }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Previous
                        </a>
                    @endif

                    @if ($scans->hasMorePages())
                        <a
                            href="{{ $scans->nextPageUrl() }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Next
                        </a>
                    @else
                        <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] opacity-45">
                            Next
                        </span>
                    @endif
                </div>
            </nav>
        @endif
    @endif
</div>
@endsection
