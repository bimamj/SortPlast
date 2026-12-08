@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div data-page="home" class="space-y-10 sm:space-y-14">
    {{-- Asymmetric Workspace Intro + Interactive 1-7 Resin Quick Reference --}}
    <section class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
        <div class="min-w-0 space-y-5 lg:col-span-7">
            <h1 class="sp-heading-display font-bold text-[var(--sp-ink)]">
                Identify plastic resin codes and sort packaging correctly.
            </h1>
            <p class="max-w-xl text-base leading-relaxed text-[var(--sp-ink-muted)]">
                Capture or upload a close-up of a molded recycling symbol (codes 1 through 7). SortPlast runs a two-stage cascade detector, identifies the polymer, and gives step-by-step household disposal guidance.
            </p>

            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:flex-wrap sm:items-center">
                <a
                    href="{{ route('scan.create') }}"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-md bg-[var(--sp-accent)] px-6 text-sm font-semibold text-[var(--sp-accent-ink)] transition-colors hover:bg-[var(--sp-accent-hover)] sm:w-auto"
                >
                    Scan Packaging Now
                </a>
                <a
                    href="{{ route('history.index') }}"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-5 text-sm font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)] sm:w-auto"
                >
                    View Scan History
                </a>
            </div>
        </div>

        {{-- Interactive Resin Stamp Quick-Lookup Card --}}
        <aside
            aria-label="Resin identification quick reference"
            class="sp-viewfinder-frame min-w-0 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5 pt-6 sm:p-6 lg:col-span-5"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 border-b border-[var(--sp-border)] pb-3">
                <h2 class="text-sm font-bold text-[var(--sp-ink)]">Resin Code Reference (1 to 7)</h2>
                <span class="shrink-0 font-mono text-xs text-[var(--sp-ink-muted)]">Select a code</span>
            </div>

            <div class="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="Plastic resin codes">
                @foreach ($plastics as $code => $plastic)
                    <button
                        type="button"
                        role="tab"
                        data-resin-tab="{{ $code }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        class="inline-flex min-h-11 min-w-11 items-center gap-1.5 rounded-md border px-3 py-1.5 font-mono text-xs font-semibold transition-colors {{ $loop->first ? 'border-[var(--sp-accent-text)] bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'border-[var(--sp-border)] bg-[var(--sp-bg)] text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]' }}"
                    >
                        <span>0{{ $plastic['resin_number'] }}</span>
                        <span>{{ $plastic['code'] }}</span>
                    </button>
                @endforeach
            </div>

            @php
                $initialPlastic = $plastics['PET'] ?? reset($plastics);
            @endphp
            <div id="resin-preview-panel" class="mt-4 space-y-3 border-t border-[var(--sp-border)] pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p id="resin-preview-name" class="break-words text-base font-bold text-[var(--sp-ink)]">{{ $initialPlastic['full_name'] }}</p>
                        <p id="resin-preview-code" class="font-mono text-xs text-[var(--sp-ink-muted)]">Resin Code #{{ $initialPlastic['resin_number'] }} ({{ $initialPlastic['code'] }})</p>
                    </div>
                    <span
                        id="resin-preview-tier"
                        class="rounded px-2.5 py-1 text-xs font-semibold bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]"
                    >
                        {{ $initialPlastic['recyclability_label'] }}
                    </span>
                </div>
                <p id="resin-preview-desc" class="text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                    {{ $initialPlastic['description'] }}
                </p>
                <p class="text-xs leading-relaxed text-[var(--sp-ink)]">
                    <span class="font-semibold">Quick disposal rule:</span>
                    <span id="resin-preview-tip">{{ $initialPlastic['disposal_guide'][0] ?? '' }}</span>
                </p>
            </div>
        </aside>
    </section>

    {{-- Statistics Summary Band --}}
    <section aria-labelledby="stats-heading" class="space-y-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="stats-heading" class="sp-heading-section font-bold text-[var(--sp-ink)]">
                Scan Overview
            </h2>
            <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--sp-ink-muted)]">
                <span class="min-w-0 break-words font-mono" id="home-store-label">Account: {{ auth()->user()?->name ?? 'Guest' }} (Supabase)</span>
                <a href="{{ route('account.index') }}" id="home-account-link" class="font-semibold text-[var(--sp-accent-text)] underline underline-offset-4 hover:text-[var(--sp-ink)]">
                    Switch account
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-forest)] p-5 text-[var(--sp-forest-ink)]">
                <p class="text-xs font-medium opacity-85">Total Scans Recorded</p>
                <p class="sp-tabular mt-2 font-mono text-3xl font-semibold">{{ $totalScans }}</p>
                <p class="mt-1 text-xs opacity-80">
                    @if ($totalScans === 0)
                        Ready for your first scan
                    @else
                        {{ $detectedCount }} detected, {{ $unrecognizedCount }} unrecognized
                    @endif
                </p>
            </div>

            <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5">
                <p class="text-xs font-medium text-[var(--sp-ink-muted)]">Most Scanned Plastic</p>
                <p class="mt-2 text-2xl font-bold text-[var(--sp-ink)]">
                    @if ($topPlastic)
                        #{{ $topPlastic['resin_number'] }} {{ $topPlastic['code'] }}
                    @elseif ($totalScans > 0)
                        None detected
                    @else
                        None yet
                    @endif
                </p>
                <p class="mt-1 text-xs text-[var(--sp-ink-muted)]">
                    @if ($topPlastic)
                        {{ $topPlastic['count'] }} of {{ $detectedCount }} detected {{ $detectedCount === 1 ? 'scan' : 'scans' }}
                    @elseif ($totalScans > 0)
                        No scans met the 0.78 confidence threshold
                    @else
                        Appears after 1 detected item
                    @endif
                </p>
            </div>

            <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5">
                <p class="text-xs font-medium text-[var(--sp-ink-muted)]">Recyclable Share</p>
                <p class="sp-tabular mt-2 font-mono text-2xl font-semibold text-[var(--sp-ink)]">
                    {{ $recyclableRatio !== null ? $recyclableRatio . '%' : 'No data' }}
                </p>
                <p class="mt-1 text-xs text-[var(--sp-ink-muted)]">
                    @if ($recyclableRatio !== null)
                        {{ $recyclableCount }} of {{ $detectedCount }} commonly recyclable
                    @else
                        Calculated from detected scans
                    @endif
                </p>
            </div>
        </div>
    </section>

    {{-- Recent Scan History Preview (Last 5) --}}
    <section aria-labelledby="recent-heading" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="recent-heading" class="sp-heading-section font-bold text-[var(--sp-ink)]">
                    Recent Scans
                </h2>
                <p class="text-sm text-[var(--sp-ink-muted)]">Last 5 inspected packaging items.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if ($recentScans->isNotEmpty())
                    <button
                        type="button"
                        data-confidence-toggle
                        aria-pressed="false"
                        class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-3.5 text-xs font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)]"
                    >
                        Show Confidence
                    </button>
                @endif
                <a
                    href="{{ route('history.index') }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)]"
                >
                    View Full History
                </a>
            </div>
        </div>

        @if ($recentScans->isEmpty())
            <div class="rounded-lg border border-dashed border-[var(--sp-border)] bg-[var(--sp-surface)] p-6 sm:p-8">
                <h3 class="text-base font-bold text-[var(--sp-ink)]">No scans recorded yet</h3>
                <p class="mt-1 max-w-lg text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                    Capture a bottle or container symbol with your camera or upload an image from your device to get started.
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('scan.create') }}"
                        class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-4 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                    >
                        Open Camera / Upload
                    </a>
                </div>
            </div>
        @else
            <ul class="divide-y divide-[var(--sp-border)] overflow-hidden rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)]">
                @foreach ($recentScans as $scan)
                    @php
                        $isDetected = $scan->status === 'detected' && $scan->plasticType !== null;
                        $pct = (int) round(($scan->confidence ?? 0) * 100);
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-4 px-4 py-3.5 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3.5">
                            <img
                                src="{{ $scan->imageUrl() }}"
                                alt="{{ $isDetected ? $scan->plasticType->code . ' scan thumbnail' : 'Unrecognized scan thumbnail' }}"
                                width="64"
                                height="48"
                                class="h-12 w-16 shrink-0 rounded border border-[var(--sp-border)] bg-[#0f1714] object-cover"
                            >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded px-2 py-0.5 font-mono text-xs font-semibold {{ $isDetected ? 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]' : 'bg-[var(--sp-warn-bg)] text-[var(--sp-warn-text)]' }}">
                                        {{ $isDetected ? '#' . $scan->plasticType->resin_number . ' ' . $scan->plasticType->code : 'Not Detected' }}
                                    </span>
                                    <span data-confidence-display class="sp-tabular font-mono text-xs text-[var(--sp-ink-muted)]">{{ $pct }}% confidence</span>
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-[var(--sp-ink)]">
                                    {{ $isDetected ? $scan->plasticType->full_name : 'No resin symbol above threshold' }}
                                </p>
                                <p class="text-xs text-[var(--sp-ink-muted)]">{{ $scan->created_at?->format('M j, Y g:i A') }}</p>
                            </div>
                        </div>
                        <a
                            href="{{ route('scans.show', $scan) }}"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Inspect
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
