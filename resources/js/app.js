const THEME_KEY = 'sortplast_theme';
const CONFIDENCE_KEY = 'sortplast_show_confidence';
const MAX_FILE_BYTES = 5 * 1024 * 1024;
const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function isConfidenceVisible() {
    return document.documentElement.getAttribute('data-show-confidence') === 'true';
}

function initConfidenceToggle() {
    const toggleBtns = Array.from(document.querySelectorAll('[data-confidence-toggle]'));
    if (!toggleBtns.length) {
        return;
    }

    const baseBgMap = new Map();
    toggleBtns.forEach((btn) => {
        const defaultBg = btn.classList.contains('bg-[var(--sp-bg)]')
            ? 'bg-[var(--sp-bg)]'
            : 'bg-[var(--sp-surface)]';
        baseBgMap.set(btn, defaultBg);
    });

    const syncButtons = (visible) => {
        toggleBtns.forEach((btn) => {
            const defaultBg = baseBgMap.get(btn) || 'bg-[var(--sp-surface)]';
            btn.setAttribute('aria-pressed', String(visible));
            btn.textContent = visible ? 'Hide Confidence' : 'Show Confidence';
            btn.classList.toggle('border-[var(--sp-accent-text)]', visible);
            btn.classList.toggle('bg-[var(--sp-accent-soft)]', visible);
            btn.classList.toggle('text-[var(--sp-accent-text)]', visible);
            btn.classList.toggle('ring-1', visible);
            btn.classList.toggle('ring-[var(--sp-accent-text)]', visible);
            btn.classList.toggle('border-[var(--sp-border)]', !visible);
            btn.classList.toggle(defaultBg, !visible);
            btn.classList.toggle('text-[var(--sp-ink)]', !visible);
        });
    };

    syncButtons(isConfidenceVisible());

    toggleBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = !isConfidenceVisible();
            if (next) {
                document.documentElement.setAttribute('data-show-confidence', 'true');
            } else {
                document.documentElement.removeAttribute('data-show-confidence');
            }
            try {
                window.localStorage.setItem(CONFIDENCE_KEY, next ? 'true' : 'false');
            } catch (e) {
                // Keep session toggle working even if localStorage is restricted.
            }
            syncButtons(next);
            window.dispatchEvent(new CustomEvent('sortplast:confidence-change', { detail: { visible: next } }));
        });
    });
}

function getPlasticsCatalog() {
    return window.__SORTPLAST_PLASTICS__ || {};
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function getTierBadgeClasses(tier) {
    if (tier === 'high') {
        return 'bg-[var(--sp-accent-soft)] text-[var(--sp-accent-text)]';
    }
    if (tier === 'conditional') {
        return 'bg-[var(--sp-warn-bg)] text-[var(--sp-warn-text)]';
    }
    return 'bg-[var(--sp-surface-alt)] text-[var(--sp-ink-muted)]';
}

function initThemeToggle() {
    const toggleBtn = document.querySelector('[data-theme-toggle]');
    if (!toggleBtn) {
        return;
    }

    const iconEl = toggleBtn.querySelector('[data-theme-icon]');
    const labelEl = toggleBtn.querySelector('[data-theme-label]');

    const syncUi = () => {
        const isDark = document.documentElement.classList.contains('dark');
        toggleBtn.setAttribute('aria-pressed', String(isDark));
        if (iconEl) {
            iconEl.textContent = isDark ? 'DARK' : 'LIGHT';
        }
        if (labelEl) {
            labelEl.textContent = isDark ? 'Dark mode' : 'Light mode';
        }
    };

    syncUi();

    toggleBtn.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextDark);
        try {
            window.localStorage.setItem(THEME_KEY, nextDark ? 'dark' : 'light');
        } catch (e) {
            // Keep session toggle working even if localStorage is restricted.
        }
        syncUi();
    });
}

function initHomePage() {
    const root = document.querySelector('[data-page="home"]');
    if (!root) {
        return;
    }

    const plastics = getPlasticsCatalog();
    const resinTabs = Array.from(root.querySelectorAll('[data-resin-tab]'));
    const previewName = document.getElementById('resin-preview-name');
    const previewCode = document.getElementById('resin-preview-code');
    const previewTier = document.getElementById('resin-preview-tier');
    const previewDesc = document.getElementById('resin-preview-desc');
    const previewTip = document.getElementById('resin-preview-tip');

    const selectResinTab = (code) => {
        const item = plastics[code];
        if (!item) {
            return;
        }
        resinTabs.forEach((tab) => {
            const active = tab.getAttribute('data-resin-tab') === code;
            tab.setAttribute('aria-selected', String(active));
            tab.classList.toggle('border-[var(--sp-accent-text)]', active);
            tab.classList.toggle('bg-[var(--sp-accent-soft)]', active);
            tab.classList.toggle('text-[var(--sp-accent-text)]', active);
            tab.classList.toggle('border-[var(--sp-border)]', !active);
            tab.classList.toggle('bg-[var(--sp-bg)]', !active);
            tab.classList.toggle('text-[var(--sp-ink)]', !active);
        });

        if (previewName) previewName.textContent = item.full_name;
        if (previewCode) previewCode.textContent = `Resin Code #${item.resin_number} (${item.code})`;
        if (previewDesc) previewDesc.textContent = item.description;
        if (previewTip) previewTip.textContent = (item.disposal_guide && item.disposal_guide[0]) || '';
        if (previewTier) {
            previewTier.textContent = item.recyclability_label;
            previewTier.className = `rounded px-2.5 py-1 text-xs font-semibold ${getTierBadgeClasses(item.recyclability_tier)}`;
        }
    };

    resinTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => {
            selectResinTab(tab.getAttribute('data-resin-tab'));
        });
        tab.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                event.preventDefault();
                const dir = event.key === 'ArrowRight' ? 1 : -1;
                const nextTab = resinTabs[(index + dir + resinTabs.length) % resinTabs.length];
                nextTab.focus();
                selectResinTab(nextTab.getAttribute('data-resin-tab'));
            }
        });
    });
}

function initInlineDeleteControls() {
    document.querySelectorAll('[data-inline-delete]').forEach((container) => {
        const armBtn = container.querySelector('[data-delete-arm]');
        const confirmForm = container.querySelector('[data-delete-confirm]');
        const cancelBtn = container.querySelector('[data-delete-cancel]');
        if (!armBtn || !confirmForm || !cancelBtn) {
            return;
        }

        armBtn.addEventListener('click', () => {
            armBtn.hidden = true;
            confirmForm.hidden = false;
            const submitBtn = confirmForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.focus();
            }
        });

        cancelBtn.addEventListener('click', () => {
            confirmForm.hidden = true;
            armBtn.hidden = false;
            armBtn.focus();
        });
    });
}

function initScanPage() {
    const root = document.querySelector('[data-page="scan"]');
    if (!root) {
        return;
    }

    const modeTabs = Array.from(root.querySelectorAll('[data-scan-mode]'));
    const cameraPanel = document.getElementById('panel-mode-camera');
    const uploadPanel = document.getElementById('panel-mode-upload');
    const previewPanel = document.getElementById('panel-preview');

    const videoEl = document.getElementById('camera-video');
    const cameraIdle = document.getElementById('camera-idle-state');
    const cameraErrorBox = document.getElementById('camera-error-box');
    const cameraErrorMsg = document.getElementById('camera-error-message');
    const guideOverlay = document.getElementById('camera-guide-overlay');
    const guideToggle = document.getElementById('toggle-guide-frame');
    const btnStartCamera = document.getElementById('btn-start-camera');
    const btnCaptureFrame = document.getElementById('btn-capture-frame');
    const btnSwitchCamera = document.getElementById('btn-switch-camera');
    const captureCanvas = document.getElementById('camera-capture-canvas');

    const dropzone = document.getElementById('upload-dropzone');
    const fileInput = document.getElementById('scan-file-input');
    const uploadErrorBox = document.getElementById('upload-error-box');
    const uploadErrorMsg = document.getElementById('upload-error-message');

    const previewImg = document.getElementById('preview-image');
    const previewMeta = document.getElementById('preview-meta');
    const previewActionBar = document.getElementById('preview-action-bar');
    const loadingBox = document.getElementById('scan-loading-box');
    const loadingStep = document.getElementById('scan-loading-step');
    const outcomeAlert = document.getElementById('scan-outcome-alert');
    const outcomeTitle = document.getElementById('scan-outcome-title');
    const outcomeBody = document.getElementById('scan-outcome-body');
    const linkSavedFailed = document.getElementById('link-saved-failed-scan');

    const btnAnalyze = document.getElementById('btn-analyze-scan');
    const btnRetake = document.getElementById('btn-retake-scan');
    const btnRetakeError = document.getElementById('btn-retake-after-error');
    const btnCancelAnalysis = document.getElementById('btn-cancel-analysis');

    let activeMode = 'camera';
    let facingMode = 'environment';
    let mediaStream = null;
    let pendingUpload = null;
    let currentPreviewUrl = null;
    let activeAbortController = null;
    let stepTimer = null;

    const revokePreviewUrl = () => {
        if (currentPreviewUrl) {
            URL.revokeObjectURL(currentPreviewUrl);
            currentPreviewUrl = null;
        }
    };

    const stopCamera = () => {
        if (mediaStream) {
            mediaStream.getTracks().forEach((track) => track.stop());
            mediaStream = null;
        }
        if (videoEl) {
            videoEl.srcObject = null;
        }
        btnCaptureFrame.disabled = true;
        btnSwitchCamera.disabled = true;
        cameraIdle.hidden = false;
    };

    const startCamera = async () => {
        cameraErrorBox.hidden = true;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            cameraErrorMsg.textContent = 'Camera access is not supported in this browser or requires HTTPS / localhost.';
            cameraErrorBox.hidden = false;
            return;
        }

        stopCamera();

        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: facingMode },
                    width: { ideal: 1280 },
                    height: { ideal: 960 },
                },
                audio: false,
            });
            videoEl.srcObject = mediaStream;
            cameraIdle.hidden = true;
            btnCaptureFrame.disabled = false;
            btnSwitchCamera.disabled = false;
        } catch (err) {
            const msg = err instanceof Error ? err.message : 'Camera permission was denied.';
            cameraErrorMsg.textContent = `${msg} You can still upload an image from your device.`;
            cameraErrorBox.hidden = false;
            cameraIdle.hidden = false;
        }
    };

    const setMode = (mode) => {
        activeMode = mode;
        pendingUpload = null;
        revokePreviewUrl();
        previewPanel.hidden = true;
        outcomeAlert.hidden = true;
        loadingBox.hidden = true;
        uploadErrorBox.hidden = true;

        modeTabs.forEach((tab) => {
            const selected = tab.getAttribute('data-scan-mode') === mode;
            tab.setAttribute('aria-selected', String(selected));
            tab.classList.toggle('bg-[var(--sp-forest)]', selected);
            tab.classList.toggle('text-[var(--sp-forest-ink)]', selected);
            tab.classList.toggle('text-[var(--sp-ink-muted)]', !selected);
        });

        cameraPanel.hidden = mode !== 'camera';
        uploadPanel.hidden = mode !== 'upload';

        if (mode !== 'camera') {
            stopCamera();
        }
    };

    const showPreview = ({ blob, filename, source, width, height, sizeLabel }) => {
        revokePreviewUrl();
        currentPreviewUrl = URL.createObjectURL(blob);
        pendingUpload = { blob, filename };

        cameraPanel.hidden = true;
        uploadPanel.hidden = true;
        previewPanel.hidden = false;
        outcomeAlert.hidden = true;
        loadingBox.hidden = true;
        previewActionBar.hidden = false;
        linkSavedFailed.hidden = true;

        previewImg.src = currentPreviewUrl;
        previewMeta.textContent = `${source} | ${width}x${height} | ${sizeLabel}`;
    };

    const handleFile = (file) => {
        uploadErrorBox.hidden = true;
        if (!file) {
            return;
        }
        if (!ALLOWED_MIME_TYPES.includes(file.type)) {
            uploadErrorMsg.textContent = 'Unsupported file format. Please choose a JPG, PNG, or WEBP image.';
            uploadErrorBox.hidden = false;
            return;
        }
        if (file.size > MAX_FILE_BYTES) {
            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            uploadErrorMsg.textContent = `File is ${sizeMb} MB, which exceeds the 5 MB limit.`;
            uploadErrorBox.hidden = false;
            return;
        }

        const tempUrl = URL.createObjectURL(file);
        const probe = new Image();
        probe.onload = () => {
            const w = probe.naturalWidth || 800;
            const h = probe.naturalHeight || 600;
            URL.revokeObjectURL(tempUrl);
            showPreview({
                blob: file,
                filename: file.name || 'upload.jpg',
                source: 'Gallery Upload',
                width: w,
                height: h,
                sizeLabel: `${Math.max(1, Math.round(file.size / 1024))} KB`,
            });
        };
        probe.onerror = () => {
            URL.revokeObjectURL(tempUrl);
            uploadErrorMsg.textContent = 'Could not read that image file. Try another photo.';
            uploadErrorBox.hidden = false;
        };
        probe.src = tempUrl;
    };

    modeTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => setMode(tab.getAttribute('data-scan-mode')));
        tab.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                event.preventDefault();
                const next = modeTabs[(index + 1) % modeTabs.length];
                next.focus();
                setMode(next.getAttribute('data-scan-mode'));
            }
        });
    });

    root.querySelectorAll('[data-switch-to-upload]').forEach((btn) => {
        btn.addEventListener('click', () => setMode('upload'));
    });

    if (guideToggle && guideOverlay) {
        guideToggle.addEventListener('change', () => {
            guideOverlay.hidden = !guideToggle.checked;
        });
    }

    btnStartCamera.addEventListener('click', startCamera);

    btnSwitchCamera.addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        startCamera();
    });

    btnCaptureFrame.addEventListener('click', () => {
        if (!mediaStream || !videoEl.videoWidth) {
            return;
        }
        captureCanvas.width = videoEl.videoWidth;
        captureCanvas.height = videoEl.videoHeight;
        const ctx = captureCanvas.getContext('2d');
        if (!ctx) {
            return;
        }
        ctx.drawImage(videoEl, 0, 0, captureCanvas.width, captureCanvas.height);
        captureCanvas.toBlob(
            (blob) => {
                if (!blob) {
                    return;
                }
                stopCamera();
                showPreview({
                    blob,
                    filename: `camera-${Date.now()}.jpg`,
                    source: 'Live Camera',
                    width: captureCanvas.width,
                    height: captureCanvas.height,
                    sizeLabel: `${Math.max(1, Math.round(blob.size / 1024))} KB JPEG`,
                });
            },
            'image/jpeg',
            0.92
        );
    });

    fileInput.addEventListener('change', (event) => {
        const files = event.target.files;
        if (files && files[0]) {
            handleFile(files[0]);
        }
        fileInput.value = '';
    });

    dropzone.addEventListener('dragover', (event) => {
        event.preventDefault();
        dropzone.classList.add('border-[var(--sp-accent-text)]', 'bg-[var(--sp-accent-soft)]/30');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-[var(--sp-accent-text)]', 'bg-[var(--sp-accent-soft)]/30');
    });

    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        dropzone.classList.remove('border-[var(--sp-accent-text)]', 'bg-[var(--sp-accent-soft)]/30');
        const file = event.dataTransfer?.files?.[0];
        if (file) {
            handleFile(file);
        }
    });

    const resetToAcquire = () => {
        if (activeAbortController) {
            activeAbortController.abort();
            activeAbortController = null;
        }
        if (stepTimer) {
            window.clearTimeout(stepTimer);
            stepTimer = null;
        }
        setMode(activeMode);
    };

    btnRetake.addEventListener('click', resetToAcquire);
    btnRetakeError.addEventListener('click', resetToAcquire);
    btnCancelAnalysis.addEventListener('click', () => {
        if (activeAbortController) {
            activeAbortController.abort();
            activeAbortController = null;
        }
        if (stepTimer) {
            window.clearTimeout(stepTimer);
            stepTimer = null;
        }
        loadingBox.hidden = true;
        previewActionBar.hidden = false;
    });

    btnAnalyze.addEventListener('click', async () => {
        if (!pendingUpload) {
            return;
        }

        outcomeAlert.hidden = true;
        linkSavedFailed.hidden = true;
        previewActionBar.hidden = true;
        loadingBox.hidden = false;
        loadingStep.textContent = 'Uploading image and running Stage-1 ROI proposal...';

        stepTimer = window.setTimeout(() => {
            loadingStep.textContent = 'Running 2-stage PCA + RBF-SVM classification...';
        }, 450);

        activeAbortController = new AbortController();
        const formData = new FormData();
        formData.append('image', pendingUpload.blob, pendingUpload.filename);

        try {
            const response = await fetch('/scan', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    Accept: 'application/json',
                },
                body: formData,
                signal: activeAbortController.signal,
            });

            if (stepTimer) {
                window.clearTimeout(stepTimer);
                stepTimer = null;
            }
            loadingBox.hidden = true;

            const payload = await response.json().catch(() => ({}));

            if (!response.ok || payload.status === 'failed') {
                previewActionBar.hidden = false;
                outcomeAlert.className = 'rounded-lg border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-5 text-sm text-[var(--sp-error-text)]';
                outcomeTitle.textContent = 'Inference service unavailable';
                outcomeBody.textContent = payload.message || 'Could not reach the Django ML API endpoint. Check that the backend service is running and try again.';
                outcomeAlert.hidden = false;
                return;
            }

            if (payload.status === 'not_found') {
                previewActionBar.hidden = false;
                outcomeAlert.className = 'rounded-lg border border-[var(--sp-warn-border)] bg-[var(--sp-warn-bg)] p-5 text-sm text-[var(--sp-warn-text)]';
                outcomeTitle.textContent = 'No recycling sign detected';
                outcomeBody.textContent = payload.message || 'Try holding the camera closer to the embossed triangle with angled lighting so the edges and inner digit stand out clearly.';
                if (payload.scan_url) {
                    linkSavedFailed.href = payload.scan_url;
                    linkSavedFailed.hidden = false;
                }
                outcomeAlert.hidden = false;
                return;
            }

            if (payload.redirect_url) {
                window.location.href = payload.redirect_url;
                return;
            }

            previewActionBar.hidden = false;
            outcomeAlert.className = 'rounded-lg border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-5 text-sm text-[var(--sp-error-text)]';
            outcomeTitle.textContent = 'Unexpected server response';
            outcomeBody.textContent = 'The scan finished without a destination URL. Check History for your recent scan.';
            outcomeAlert.hidden = false;
        } catch (err) {
            if (stepTimer) {
                window.clearTimeout(stepTimer);
                stepTimer = null;
            }
            if (err && err.name === 'AbortError') {
                return;
            }
            loadingBox.hidden = true;
            previewActionBar.hidden = false;
            outcomeAlert.className = 'rounded-lg border border-[var(--sp-error-border)] bg-[var(--sp-error-bg)] p-5 text-sm text-[var(--sp-error-text)]';
            outcomeTitle.textContent = 'Request failed';
            outcomeBody.textContent = 'Network interruption while uploading or waiting for inference. Please try again.';
            outcomeAlert.hidden = false;
        } finally {
            activeAbortController = null;
        }
    });

    window.addEventListener('beforeunload', () => {
        stopCamera();
        revokePreviewUrl();
    });
}

function initHistoryPage() {
    const root = document.querySelector('[data-page="history"]');
    if (!root) {
        return;
    }

    const filterForm = document.getElementById('history-filter-form');
    const filterSelect = document.getElementById('history-type-filter');
    if (filterForm && filterSelect) {
        filterSelect.addEventListener('change', () => {
            filterForm.submit();
        });
    }
}

function initScanDetailsPage() {
    const root = document.querySelector('[data-page="scan-details"]');
    if (!root) {
        return;
    }

    const imgEl = document.getElementById('details-image');
    const canvasEl = document.getElementById('details-bbox-canvas');
    const toggleBboxBtn = document.getElementById('btn-toggle-bbox');

    if (!imgEl || !canvasEl) {
        return;
    }

    let bbox = null;
    try {
        bbox = JSON.parse(canvasEl.getAttribute('data-bbox') || 'null');
    } catch (e) {
        bbox = null;
    }

    const label = canvasEl.getAttribute('data-label') || '';
    const confidence = Number(canvasEl.getAttribute('data-confidence') || 0);
    let showBbox = true;

    const drawOverlay = () => {
        const ctx = canvasEl.getContext('2d');
        if (!ctx) {
            return;
        }
        const rect = canvasEl.getBoundingClientRect();
        if (!rect.width || !rect.height) {
            return;
        }
        canvasEl.width = Math.round(rect.width);
        canvasEl.height = Math.round(rect.height);
        ctx.clearRect(0, 0, canvasEl.width, canvasEl.height);

        if (!showBbox || !label || !Array.isArray(bbox) || bbox.length !== 4) {
            return;
        }

        const naturalW = imgEl.naturalWidth || 800;
        const naturalH = imgEl.naturalHeight || 600;
        const scale = Math.min(canvasEl.width / naturalW, canvasEl.height / naturalH);
        const offsetX = (canvasEl.width - naturalW * scale) / 2;
        const offsetY = (canvasEl.height - naturalH * scale) / 2;

        const [x1, y1, x2, y2] = bbox;
        const rx = offsetX + x1 * scale;
        const ry = offsetY + y1 * scale;
        const rw = (x2 - x1) * scale;
        const rh = (y2 - y1) * scale;

        ctx.strokeStyle = '#2cb174';
        ctx.lineWidth = 3;
        ctx.strokeRect(rx, ry, rw, rh);

        const labelText = isConfidenceVisible()
            ? `${label} ${Math.round(confidence * 100)}%`
            : label;
        ctx.font = '600 12px "IBM Plex Mono", monospace';
        const textWidth = ctx.measureText(labelText).width;
        const tagY = Math.max(0, ry - 24);

        ctx.fillStyle = '#13794b';
        ctx.fillRect(rx, tagY, textWidth + 14, 22);
        ctx.fillStyle = '#ffffff';
        ctx.fillText(labelText, rx + 7, tagY + 15);
    };

    if (imgEl.complete && imgEl.naturalWidth > 0) {
        drawOverlay();
    }
    imgEl.addEventListener('load', drawOverlay);
    window.addEventListener('resize', drawOverlay);
    window.addEventListener('sortplast:confidence-change', drawOverlay);

    if (toggleBboxBtn) {
        toggleBboxBtn.addEventListener('click', () => {
            showBbox = !showBbox;
            toggleBboxBtn.setAttribute('aria-pressed', String(showBbox));
            toggleBboxBtn.textContent = showBbox ? 'Hide Bounding Box' : 'Show Bounding Box';
            drawOverlay();
        });
    }
}

function initAccountPage() {
    const root = document.querySelector('[data-page="account"]');
    if (!root) {
        return;
    }

    const authTabs = Array.from(root.querySelectorAll('[data-auth-tab]'));
    const signinPanel = document.getElementById('panel-auth-signin');
    const registerPanel = document.getElementById('panel-auth-register');

    if (authTabs.length && signinPanel && registerPanel) {
        const setAuthTab = (mode) => {
            authTabs.forEach((tab) => {
                const active = tab.getAttribute('data-auth-tab') === mode;
                tab.setAttribute('aria-selected', String(active));
                tab.classList.toggle('bg-[var(--sp-forest)]', active);
                tab.classList.toggle('text-[var(--sp-forest-ink)]', active);
                tab.classList.toggle('text-[var(--sp-ink-muted)]', !active);
            });
            signinPanel.hidden = mode !== 'signin';
            registerPanel.hidden = mode !== 'register';
        };

        authTabs.forEach((tab, index) => {
            tab.addEventListener('click', () => setAuthTab(tab.getAttribute('data-auth-tab')));
            tab.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                    event.preventDefault();
                    const next = authTabs[(index + 1) % authTabs.length];
                    next.focus();
                    setAuthTab(next.getAttribute('data-auth-tab'));
                }
            });
        });
    }

    const btnDeleteAccount = document.getElementById('btn-delete-account');
    const formDeleteAccount = document.getElementById('form-delete-account');
    const btnCancelDeleteAccount = document.getElementById('btn-cancel-delete-account');
    const deletePasswordInput = document.getElementById('delete-current-password');

    if (btnDeleteAccount && formDeleteAccount && btnCancelDeleteAccount) {
        btnDeleteAccount.addEventListener('click', () => {
            btnDeleteAccount.hidden = true;
            formDeleteAccount.hidden = false;
            if (deletePasswordInput) {
                deletePasswordInput.focus();
            }
        });

        btnCancelDeleteAccount.addEventListener('click', () => {
            formDeleteAccount.hidden = true;
            btnDeleteAccount.hidden = false;
            btnDeleteAccount.focus();
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initConfidenceToggle();
    initInlineDeleteControls();
    initHomePage();
    initScanPage();
    initHistoryPage();
    initScanDetailsPage();
    initAccountPage();
});
