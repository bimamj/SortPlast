@extends('layouts.app')

@section('title', 'Camera & Scan')

@section('content')
<div data-page="scan" class="space-y-8">
    <header class="flex flex-col gap-3 border-b border-[var(--sp-border)] pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="sp-heading-display font-bold text-[var(--sp-ink)]">Scan Plastic Packaging</h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                Center the molded recycling triangle inside the frame using your device camera, or upload an existing photo (JPG, PNG, or WEBP up to 5 MB).
            </p>
        </div>

        <div role="tablist" aria-label="Image input mode" class="grid w-full grid-cols-2 rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] p-1 sm:inline-flex sm:w-auto">
            <button
                type="button"
                role="tab"
                id="tab-mode-camera"
                aria-selected="true"
                aria-controls="panel-mode-camera"
                data-scan-mode="camera"
                class="min-h-11 rounded px-2.5 py-2 text-center text-xs font-semibold transition-colors sm:px-4 sm:text-sm bg-[var(--sp-forest)] text-[var(--sp-forest-ink)]"
            >
                Live Camera
            </button>
            <button
                type="button"
                role="tab"
                id="tab-mode-upload"
                aria-selected="false"
                aria-controls="panel-mode-upload"
                data-scan-mode="upload"
                class="min-h-11 rounded px-2.5 py-2 text-center text-xs font-semibold transition-colors sm:px-4 sm:text-sm text-[var(--sp-ink-muted)] hover:text-[var(--sp-ink)]"
            >
                Upload from Gallery
            </button>
        </div>
    </header>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
        {{-- Left Column: Acquisition / Preview / Loading / Result Error --}}
        <section class="min-w-0 space-y-5 lg:col-span-8" aria-label="Image capture and preview workspace">
            {{-- Mode 1: Live Camera Panel --}}
            <div id="panel-mode-camera" role="tabpanel" aria-labelledby="tab-mode-camera" class="space-y-4">
                <div class="relative min-h-[300px] aspect-[4/3] w-full overflow-hidden rounded-lg border border-[var(--sp-border)] bg-[#0f1714] text-[#f2efe7] sm:min-h-0">
                    <video
                        id="camera-video"
                        autoplay
                        playsinline
                        muted
                        width="800"
                        height="600"
                        class="h-full w-full object-cover"
                    ></video>

                    {{-- Centered Square Guide Frame --}}
                    <div
                        id="camera-guide-overlay"
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center gap-2.5 p-4 sm:p-6"
                    >
                        <div class="relative aspect-square w-36 max-w-[56%] border border-dashed border-[#58d69b]/80 sm:w-52">
                            <span class="absolute -top-0.5 -left-0.5 h-5 w-5 border-t-2 border-l-2 border-[#58d69b]"></span>
                            <span class="absolute -top-0.5 -right-0.5 h-5 w-5 border-t-2 border-r-2 border-[#58d69b]"></span>
                            <span class="absolute -bottom-0.5 -left-0.5 h-5 w-5 border-b-2 border-l-2 border-[#58d69b]"></span>
                            <span class="absolute -bottom-0.5 -right-0.5 h-5 w-5 border-b-2 border-r-2 border-[#58d69b]"></span>
                        </div>
                        <span class="text-center font-mono text-[11px] font-medium text-[#f2efe7]/90">
                            Align symbol inside square
                        </span>
                    </div>

                    {{-- Idle / Permission Prompt Overlay --}}
                    <div
                        id="camera-idle-state"
                        class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-3 bg-[#101614]/95 p-4 text-center sm:p-6"
                    >
                        <p class="max-w-sm text-sm leading-relaxed text-[#f2efe7]">
                            Camera stream is off. Start your device camera to align a plastic symbol, or switch to gallery upload.
                        </p>
                        <div class="flex w-full max-w-xs flex-col gap-2.5 sm:max-w-none sm:flex-row sm:flex-wrap sm:justify-center">
                            <button
                                type="button"
                                id="btn-start-camera"
                                class="inline-flex min-h-11 items-center justify-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                            >
                                Start Camera
                            </button>
                            <button
                                type="button"
                                data-switch-to-upload
                                class="inline-flex min-h-11 items-center justify-center rounded-md border border-[#3a4a42] bg-[#18211e] px-4 text-sm font-semibold text-[#f2efe7] hover:bg-[#212e29]"
                            >
                                Upload Photo Instead
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Camera Error Alert --}}
                <div
                    id="camera-error-box"
                    hidden
                    role="alert"
                    class="rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-4 text-sm text-[var(--sp-error-text)]"
                >
                    <p class="font-semibold">Camera unavailable</p>
                    <p id="camera-error-message" class="mt-1"></p>
                    <button
                        type="button"
                        data-switch-to-upload
                        class="mt-3 inline-flex min-h-11 items-center rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-surface)] px-4 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                    >
                        Switch to Gallery Upload
                    </button>
                </div>

                {{-- Camera Controls --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-4">
                    <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center">
                        <button
                            type="button"
                            id="btn-capture-frame"
                            disabled
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] transition-colors hover:bg-[var(--sp-accent-hover)] disabled:opacity-50 sm:w-auto"
                        >
                            Capture Photo
                        </button>
                        <button
                            type="button"
                            id="btn-switch-camera"
                            disabled
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)] disabled:opacity-50 sm:w-auto"
                        >
                            Switch Camera (Front / Rear)
                        </button>
                    </div>

                    <label for="toggle-guide-frame" class="inline-flex min-h-11 items-center gap-2.5 text-sm font-medium text-[var(--sp-ink)]">
                        <input
                            id="toggle-guide-frame"
                            type="checkbox"
                            checked
                            class="h-4 w-4 accent-[var(--sp-accent)]"
                        >
                        <span>Show square guide</span>
                    </label>
                </div>
            </div>

            {{-- Mode 2: Gallery Upload Panel --}}
            <div id="panel-mode-upload" role="tabpanel" aria-labelledby="tab-mode-upload" hidden class="space-y-4">
                <div
                    id="upload-dropzone"
                    class="sp-viewfinder-frame flex min-h-72 flex-col items-center justify-center rounded-lg border-2 border-dashed border-[var(--sp-border)] bg-[var(--sp-surface)] p-6 text-center transition-colors"
                >
                    <p class="text-base font-bold text-[var(--sp-ink)]">Drop a plastic packaging image here</p>
                    <p class="mt-1 max-w-md text-sm text-[var(--sp-ink-muted)]">
                        Accepted formats: JPG, PNG, or WEBP. Maximum file size: 5 MB.
                    </p>
                    <div class="mt-5">
                        <label
                            for="scan-file-input"
                            class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-5 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                        >
                            Choose Image from Device
                        </label>
                        <input
                            id="scan-file-input"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                        >
                    </div>
                </div>

                <div
                    id="upload-error-box"
                    hidden
                    role="alert"
                    class="rounded-md border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-4 text-sm text-[var(--sp-error-text)]"
                >
                    <p class="font-semibold">File validation failed</p>
                    <p id="upload-error-message" class="mt-1"></p>
                </div>
            </div>

            {{-- Captured / Uploaded Image Preview State --}}
            <div id="panel-preview" hidden class="space-y-4">
                <div class="overflow-hidden rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/60 px-4 py-2.5 text-xs">
                        <span class="font-semibold text-[var(--sp-ink)]">Image Ready for Inspection</span>
                        <span id="preview-meta" class="font-mono text-[var(--sp-ink-muted)]"></span>
                    </div>
                    <div class="relative flex aspect-[4/3] w-full items-center justify-center bg-[#0f1714] p-2">
                        <img
                            id="preview-image"
                            src=""
                            alt="Selected plastic packaging preview"
                            width="800"
                            height="600"
                            class="max-h-full max-w-full object-contain"
                        >
                    </div>
                </div>

                {{-- Loading State --}}
                <div
                    id="scan-loading-box"
                    hidden
                    aria-live="polite"
                    class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-[var(--sp-ink)]">Analyzing packaging image...</p>
                            <p id="scan-loading-step" class="mt-1 font-mono text-xs text-[var(--sp-ink-muted)]">
                                Preparing request for ROI proposal and SVM classification...
                            </p>
                        </div>
                        <button
                            type="button"
                            id="btn-cancel-analysis"
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-bg)] px-4 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            Cancel
                        </button>
                    </div>
                </div>

                {{-- No Detection / API Failure State --}}
                <div
                    id="scan-outcome-alert"
                    hidden
                    role="alert"
                    class="rounded-lg border border-[var(--sp-warn-border)] bg-[var(--sp-warn-bg)] p-5 text-sm text-[var(--sp-warn-text)]"
                >
                    <p id="scan-outcome-title" class="font-bold"></p>
                    <p id="scan-outcome-body" class="mt-1 leading-relaxed"></p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button
                            type="button"
                            id="btn-retake-after-error"
                            class="inline-flex min-h-11 items-center rounded-md bg-[var(--sp-accent)] px-4 text-xs font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)]"
                        >
                            Retake or Choose Another Photo
                        </button>
                        <a
                            id="link-saved-failed-scan"
                            href="#"
                            hidden
                            class="inline-flex min-h-11 items-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 text-xs font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)]"
                        >
                            View Saved Record
                        </a>
                    </div>
                </div>

                {{-- Preview Primary Actions --}}
                <div id="preview-action-bar" class="flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        id="btn-analyze-scan"
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-md bg-[var(--sp-accent)] px-6 text-sm font-semibold text-[var(--sp-accent-ink)] hover:bg-[var(--sp-accent-hover)] sm:w-auto"
                    >
                        Analyze Plastic Sign
                    </button>
                    <button
                        type="button"
                        id="btn-retake-scan"
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-md border border-[var(--sp-border)] bg-[var(--sp-surface)] px-5 text-sm font-semibold text-[var(--sp-ink)] hover:bg-[var(--sp-surface-alt)] sm:w-auto"
                    >
                        Retake / Choose Another
                    </button>
                </div>
            </div>

            <canvas id="camera-capture-canvas" class="hidden"></canvas>
        </section>

        {{-- Right Column: Capture Tips + Frontend Simulation Controls --}}
        <aside class="min-w-0 space-y-5 lg:col-span-4">
            <div id="scan-account-banner" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] px-4 py-3 text-xs">
                <span class="min-w-0 break-words text-[var(--sp-ink-muted)]">
                    Saving scans to: <strong id="scan-active-account" class="font-semibold text-[var(--sp-ink)]">{{ auth()->user()?->name ?? 'Guest' }}</strong>
                </span>
                <a href="{{ route('account.index') }}" class="font-semibold text-[var(--sp-accent-text)] underline underline-offset-4 hover:text-[var(--sp-ink)]">
                    Switch account
                </a>
            </div>

            <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface)] p-5">
                <h2 class="text-sm font-bold text-[var(--sp-ink)]">Framing Tips for Reliable Detection</h2>
                <ul class="mt-3 space-y-2.5 text-sm leading-relaxed text-[var(--sp-ink-muted)]">
                    <li class="flex gap-2.5">
                        <span class="font-mono text-xs font-semibold text-[var(--sp-accent-text)]">01</span>
                        <span>Hold the camera 10 to 20 cm from the bottom or side where the symbol is embossed.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-mono text-xs font-semibold text-[var(--sp-accent-text)]">02</span>
                        <span>Use angled side lighting on clear PET bottles so raised ridges cast visible contrast.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="font-mono text-xs font-semibold text-[var(--sp-accent-text)]">03</span>
                        <span>Keep the recycling triangle centered and avoid strong glare spots directly over the digit.</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-lg border border-[var(--sp-border)] bg-[var(--sp-surface-alt)]/65 p-5">
                <h2 class="text-sm font-bold text-[var(--sp-ink)]">Detection Pipeline</h2>
                <p class="mt-1 text-xs leading-relaxed text-[var(--sp-ink-muted)]">
                    Images are analyzed by the Django REST API using a 2-stage PCA + RBF-SVM cascade trained on plastic resin symbols (codes 1 to 7).
                </p>
                <dl class="mt-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--sp-ink-muted)]">Confidence Threshold</dt>
                        <dd class="sp-tabular font-mono font-semibold text-[var(--sp-ink)]">{{ number_format($confThreshold ?? 0.78, 2) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--sp-ink-muted)]">Accepted Formats</dt>
                        <dd class="font-mono font-semibold text-[var(--sp-ink)]">JPG, PNG, WEBP</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--sp-ink-muted)]">Max Upload Size</dt>
                        <dd class="font-mono font-semibold text-[var(--sp-ink)]">5 MB</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
</div>
@endsection
