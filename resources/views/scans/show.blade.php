@extends('layouts.app')

@section('title', 'Scan Details')

@section('content')
<div data-page="scan-details" class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--sp-border)] pb-4">
        <a
            href="{{ route('history.index') }}"
            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
        >
            Back to History
        </a>
        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('scan.create') }}"
                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
            >
                Scan Another
            </a>
        </div>
    </div>

    @if (! $scan)
        <div
            role="alert"
            class="rounded-lg border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-6 text-sm text-[var(--sp-error-text)]"
        >
            <h1 class="text-lg font-bold">Scan record not found</h1>
            <p class="mt-1.5 max-w-xl leading-relaxed">
                No saved scan with ID <span class="break-all font-mono font-semibold">{{ $scanId }}</span> exists for <strong id="details-missing-account">{{ auth()->user()?->name ?? 'Guest' }}</strong>. It may belong to another account or have been deleted.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a
                    href="{{ route('history.index') }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                >
                    Open History
                </a>
                <a
                    href="{{ route('account.index') }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                >
                    Open Account
                </a>
                <a
                    href="{{ route('scan.create') }}"
                    class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-4 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                >
                    Start New Scan
                </a>
            </div>
        </div>
    @else
        @php
            $isDetected = $scan->status === 'detected' && $scan->plasticType !== null;
            $plastic = $scan->plasticType;
            $pct = (int) round(($scan->confidence ?? 0) * 100);
            $hasBbox = $isDetected && is_array($scan->bbox_json) && count($scan->bbox_json) === 4;
            $tierClasses = 'bg-[var(--sp-surface-alt)] text-[var(--sp-ink-muted)]';
            if ($plastic?->recyclability_tier === 'high') {
                $tierClasses = 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]';
            } elseif ($plastic?->recyclability_tier === 'conditional') {
                $tierClasses = 'bg-[var(--sp-warn-bg)] text-[var(--sp-warn-text)]';
            }
        @endphp

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
            {{-- Left Column: Image + Bounding Box Canvas Overlay --}}
            <section aria-label="Scanned image and detection overlay" class="min-w-0 space-y-4 lg:col-span-6">
                <div class="overflow-hidden rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/60 px-4 py-2.5">
                        <span class="font-mono text-xs font-semibold text-[var(--sp-ink)]">SCAN #{{ $scan->id }}</span>
                        @if ($isDetected)
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    data-confidence-toggle
                                    aria-pressed="false"
                                    class="inline-flex min-h-11 items-center rounded border border-[var(--sp-border)] bg-[var(--sp-surface)] px-3 text-xs font-semibold text-[var(--sp-ink)] transition-colors hover:bg-[var(--sp-surface-alt)]"
                                >
                                    Show Confidence
                                </button>
                                @if ($hasBbox)
                                    <button
                                        type="button"
                                        id="btn-toggle-bbox"
                                        aria-pressed="true"
                                        class="inline-flex min-h-11 items-center rounded border border-[var(--sp-border)] bg-[var(--sp-surface)] px-3 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                                    >
                                        Hide Bounding Box
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="relative flex aspect-[4/3] w-full items-center justify-center bg-[#0f1714]">
                        <img
                            id="details-image"
                            src="{{ $scan->imageUrl() }}"
                            alt="{{ $isDetected ? $plastic->code . ' plastic packaging scan' : 'Inspected plastic packaging' }}"
                            width="800"
                            height="600"
                            class="max-h-full max-w-full object-contain"
                        >
                        <canvas
                            id="details-bbox-canvas"
                            width="800"
                            height="600"
                            aria-hidden="true"
                            data-bbox='@json($scan->bbox_json)'
                            data-label="{{ $plastic?->code ?? '' }}"
                            data-confidence="{{ $scan->confidence }}"
                            class="pointer-events-none absolute inset-0 h-full w-full"
                        ></canvas>
                    </div>
                </div>

                <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4">
                    <h2 class="text-xs font-bold text-[var(--sp-ink)]">Detection Telemetry</h2>
                    <dl class="mt-3 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="min-w-0">
                            <dt class="text-[var(--sp-ink-muted)]">Bounding Box [x1, y1, x2, y2]</dt>
                            <dd class="sp-tabular mt-0.5 min-w-0 break-words font-mono font-semibold text-[var(--sp-ink)]">
                                {{ $hasBbox ? '[' . implode(', ', $scan->bbox_json) . ']' : 'None' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[var(--sp-ink-muted)]">Scanned Timestamp</dt>
                            <dd class="mt-0.5 min-w-0 break-words font-mono font-semibold text-[var(--sp-ink)]">
                                {{ $scan->created_at?->format('M j, Y g:i A') ?? '-' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[var(--sp-ink-muted)]">Pipeline Status</dt>
                            <dd class="mt-0.5 min-w-0 break-words font-semibold text-[var(--sp-ink)]">
                                {{ $isDetected ? 'Detected' : 'No sign detected' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-[var(--sp-ink-muted)]">Classifier</dt>
                            <dd class="mt-0.5 min-w-0 break-words font-semibold text-[var(--sp-ink)]">Django 2-Stage SVM</dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Right Column: Resin Identification & Disposal Guide --}}
            <section aria-label="Material classification and disposal instructions" class="min-w-0 space-y-6 lg:col-span-6">
                @if ($isDetected)
                    <div class="space-y-6">
                        <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex min-w-0 items-center gap-3.5 sm:gap-4">
                                    <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-lg bg-[var(--sp-forest)] text-[var(--sp-forest-ink)]">
                                        <span class="sp-tabular font-mono text-2xl font-bold leading-none">0{{ $plastic->resin_number }}</span>
                                        <span class="mt-1 font-mono text-[11px] font-semibold tracking-wide">{{ $plastic->code }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <h1 class="sp-heading-section break-words font-bold text-[var(--sp-ink)]">{{ $plastic->full_name }}</h1>
                                        <p data-confidence-display class="sp-tabular mt-1 font-mono text-sm font-medium text-[var(--sp-accent-text)]">
                                            Confidence: {{ $pct }}% ({{ number_format($scan->confidence, 2) }})
                                        </p>
                                    </div>
                                </div>

                                <span class="rounded px-3 py-1.5 text-xs font-bold {{ $tierClasses }}">
                                    {{ $plastic->recyclability_label }}
                                </span>
                            </div>

                            <p class="mt-5 text-sm leading-relaxed text-[var(--sp-ink-muted)]">{{ $plastic->description }}</p>

                            <div class="mt-5 border-t border-[var(--sp-border)] pt-4">
                                <h2 class="text-xs font-bold text-[var(--sp-ink)]">Common Packaging Examples</h2>
                                <ul class="mt-2.5 grid grid-cols-1 gap-1.5 text-sm text-[var(--sp-ink-muted)] sm:grid-cols-2">
                                    @foreach ($plastic->common_items_json ?? [] as $item)
                                        <li class="flex items-start gap-2">
                                            <span aria-hidden="true" class="font-mono text-[var(--sp-accent-text)]">+</span>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>

                        <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4 sm:p-6">
                            <h2 class="text-base font-bold text-[var(--sp-ink)]">How to Dispose Properly</h2>
                            <ol class="mt-4 space-y-3 text-sm leading-relaxed text-[var(--sp-ink)]">
                                @foreach ($plastic->disposal_guide_json ?? [] as $step)
                                    <li class="flex items-start gap-3">
                                        <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded bg-[var(--sp-surface-alt)] font-mono text-xs font-bold text-[var(--sp-ink)]">{{ $loop->iteration }}</span>
                                        <span>{{ $step }}</span>
                                    </li>
                                @endforeach
                            </ol>

                            <div class="mt-5 rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/70 p-4">
                                <p class="text-xs font-bold text-[var(--sp-ink)]">Material &amp; Reuse Note</p>
                                <p class="mt-1 text-xs leading-relaxed text-[var(--sp-ink-muted)]">{{ $plastic->safety_note }}</p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-lg border border-[var(--sp-warn-border)] bg-[var(--sp-warn-bg)] p-6 text-[var(--sp-warn-text)]">
                        <h1 class="text-lg font-bold">No Plastic Recycling Sign Detected</h1>
                        <p class="mt-2 text-sm leading-relaxed">
                            No candidate region passed the minimum operating confidence threshold. Try capturing a closer view of the molded triangle under brighter, angled lighting.
                        </p>
                        <div class="mt-4">
                            <a
                                href="{{ route('scan.create') }}"
                                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                            >
                                Retake Photo
                            </a>
                        </div>
                    </div>
                @endif

                {{-- Delete Scan Action --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4" data-inline-delete>
                    <span class="text-xs text-[var(--sp-ink-muted)]">Remove this record from history?</span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            data-delete-arm
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] px-4 text-xs font-semibold text-[var(--sp-error-text)] hover:opacity-90"
                        >
                            Delete Scan
                        </button>
                        <form method="POST" action="{{ route('scans.destroy', $scan) }}" data-delete-confirm hidden class="flex items-center gap-2">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-error-text)] px-4 text-xs font-semibold text-white hover:opacity-90"
                            >
                                Confirm Delete
                            </button>
                            <button
                                type="button"
                                data-delete-cancel
                                class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-3 text-xs font-semibold text-[var(--sp-ink)]"
                            >
                                Cancel
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    @endif
</div>
@endsection
