@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <div class="container-fluid py-4">
        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-3">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-3">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-3">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="settings-year-wrap">


            <div class="settings-year-card mt-3">
                <div class="settings-year-top">
                    <div>
                        <p class="settings-label">Promotion</p>
                        <h4 class="mb-1">Run Automatic Promotion</h4>
                        <p class="text-muted mb-0">Runs Final Exam based promotion from source year to target year.</p>
                    </div>
                    <i class="fas fa-users-cog settings-year-icon"></i>
                </div>

                <form id="promotion-run-form" method="POST" action="{{ route('settings.promotion.run') }}"
                    class="row g-3 mt-1">
                    @csrf
                    <div class="col-lg-5">
                        <label class="form-label fw-semibold">From Academic Year</label>
                        <select name="from_academic_year_id" id="promotion-from-year" class="form-select form-select-lg"
                            required data-status-route="{{ route('settings.promotion.status') }}">
                            <option value="">Select Source Year</option>
                            @foreach ($promotionAcademicYears ?? collect() as $year)
                                <option value="{{ $year->id }}" data-start-date="{{ $year->start_date }}"
                                    {{ (string) ($defaultFromYearId ?? '') === (string) $year->id ? 'selected' : '' }}>
                                    {{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-5">
                        <label class="form-label fw-semibold">To Academic Year</label>
                        <select name="to_academic_year_id" id="promotion-to-year" class="form-select form-select-lg"
                            required disabled>
                            <option value="">Select Target Year</option>
                        </select>
                    </div>
                    <div class="col-lg-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-danger btn-lg w-100" id="promotion-run-btn" disabled>Run
                            Now</button>
                    </div>
                </form>

                <div class="promotion-status-panel mt-3 p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <p class="promotion-status-label mb-1">Pre-flight checks</p>
                            <p class="text-muted small mb-0">Status will refresh as you pick the source and target years.
                            </p>
                        </div>
                        <span id="promotion-status-ready" class="badge bg-secondary">Waiting</span>
                    </div>
                    <ul id="promotion-status-list" class="list-unstyled mb-2">
                        <li class="text-muted small mb-0">Select a source year to view the checks.</li>
                    </ul>
                    <div id="promotion-status-errors" class="text-danger small mb-1"></div>
                    <div id="promotion-target-hint" class="text-muted small">Select a source academic year to see the
                        suggested target.</div>
                </div>

                <div id="promotion-result-panel" class="promotion-result-panel d-none mt-3">
                    <div class="promotion-result-head">
                        <div>
                            <div class="promotion-result-title">Promotion Completed</div>
                            <div id="promotion-result-message" class="promotion-result-subtitle"></div>
                        </div>
                        <div id="promotion-result-years" class="promotion-result-years"></div>
                    </div>
                    <div class="promotion-result-grid">
                        <div class="promotion-result-card">
                            <div class="k">Total</div>
                            <div id="promotion-result-total" class="v">0</div>
                        </div>
                        <div class="promotion-result-card ok">
                            <div class="k">Promoted</div>
                            <div id="promotion-result-promoted" class="v">0</div>
                        </div>
                        <div class="promotion-result-card warn">
                            <div class="k">Detained</div>
                            <div id="promotion-result-detained" class="v">0</div>
                        </div>
                        <div class="promotion-result-card bad">
                            <div class="k">Skipped</div>
                            <div id="promotion-result-skipped" class="v">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="promotion-processing-overlay" class="promotion-overlay d-none" aria-live="polite" aria-busy="true">
        <div class="promotion-overlay-card">
            <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
            <div class="promotion-overlay-title">Processing promotion...</div>
            <div class="promotion-overlay-subtitle">Please wait. Do not close or refresh this page.</div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        .settings-year-wrap {
            max-width: 960px;
            margin: 0 auto;
        }

        .settings-year-card {
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            padding: 24px;
        }

        .settings-year-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 8px;
        }

        .settings-label {
            margin-bottom: 6px;
            font-size: 12px;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #475569;
            font-weight: 700;
        }

        .settings-year-icon {
            width: 44px;
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            color: #1e40af;
            background: #dbeafe;
            font-size: 20px;
        }

        .promotion-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 3000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .promotion-overlay-card {
            min-width: 280px;
            max-width: 420px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 18px 42px rgba(2, 6, 23, 0.22);
            padding: 1rem 1.1rem;
            text-align: center;
        }

        .promotion-overlay-title {
            margin-top: 0.7rem;
            font-weight: 700;
            color: #0f172a;
        }

        .promotion-overlay-subtitle {
            margin-top: 0.35rem;
            font-size: 0.86rem;
            color: #475569;
        }

        .promotion-status-panel {
            border: 1px solid #d9e0ff;
            border-radius: 16px;
            background: linear-gradient(180deg, #ffffff 0%, #f4f6ff 100%);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.07);
        }

        .promotion-status-panel .promotion-status-label {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0;
        }

        .promotion-status-panel ul {
            padding-left: 0;
            margin-bottom: 0.75rem;
        }

        .promotion-status-panel li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .promotion-status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-flex;
        }

        .promotion-result-panel {
            border: 1px solid #dbeafe;
            border-radius: 14px;
            background: linear-gradient(180deg, #f8fbff 0%, #eef6ff 100%);
            padding: 14px;
        }

        .promotion-result-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
        }

        .promotion-result-title {
            font-weight: 700;
            color: #0f172a;
        }

        .promotion-result-subtitle {
            font-size: 0.9rem;
            color: #334155;
        }

        .promotion-result-years {
            font-size: 0.82rem;
            color: #1d4ed8;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 4px 10px;
            white-space: nowrap;
        }

        .promotion-result-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 8px;
        }

        .promotion-result-card {
            border: 1px solid #dbe3f4;
            border-radius: 10px;
            padding: 8px;
            background: #fff;
        }

        .promotion-result-card .k {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: .03em;
        }

        .promotion-result-card .v {
            margin-top: 2px;
            font-size: 1.2rem;
            font-weight: 800;
            color: #0f172a;
        }

        .promotion-result-card.ok .v {
            color: #166534;
        }

        .promotion-result-card.warn .v {
            color: #9a3412;
        }

        .promotion-result-card.info .v {
            color: #1d4ed8;
        }

        .promotion-result-card.bad .v {
            color: #991b1b;
        }

        @media (max-width: 991px) {
            .promotion-result-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function() {
            const form = document.getElementById('promotion-run-form');
            const fromYear = document.getElementById('promotion-from-year');
            const toYear = document.getElementById('promotion-to-year');
            const runBtn = document.getElementById('promotion-run-btn');
            const overlay = document.getElementById('promotion-processing-overlay');
            const statusList = document.getElementById('promotion-status-list');
            const statusErrors = document.getElementById('promotion-status-errors');
            const statusReadyBadge = document.getElementById('promotion-status-ready');
            const targetHint = document.getElementById('promotion-target-hint');
            const statusRoute = fromYear?.dataset?.statusRoute;
            const resultPanel = document.getElementById('promotion-result-panel');
            const resultMessage = document.getElementById('promotion-result-message');
            const resultYears = document.getElementById('promotion-result-years');
            const resultTotal = document.getElementById('promotion-result-total');
            const resultPromoted = document.getElementById('promotion-result-promoted');
            const resultDetained = document.getElementById('promotion-result-detained');
            const resultSkipped = document.getElementById('promotion-result-skipped');
            let promotionReady = false;
            let submitting = false;

            const renderDot = (ok) => `<span class="promotion-status-dot ${ok ? 'bg-success' : 'bg-danger'}"></span>`;

            const refreshStatusList = (state) => {
                const items = [{
                        label: 'Final Exam declared',
                        ok: state.final_exam_declared
                    },
                    {
                        label: 'Final Exam marks complete',
                        ok: state.final_exam_marks_complete
                    },
                    {
                        label: 'Target academic year available',
                        ok: Boolean(state.target_year)
                    },
                    {
                        label: 'Target year inactive',
                        ok: state.target_year ? !state.target_year.is_active : false
                    },
                    {
                        label: 'Target year unlocked',
                        ok: state.target_year ? !state.target_year.is_locked : false
                    },
                    {
                        label: 'No previous promotion run',
                        ok: !state.existing_run_completed
                    },
                ];
                statusList.innerHTML = items.map(entry => `
                    <li class="${entry.ok ? 'text-success' : 'text-danger'}">
                        ${renderDot(entry.ok)} ${entry.label}
                    </li>
                `).join('');
                statusErrors.innerHTML = (state.errors && state.errors.length) ?
                    `<ul class="mb-0">${state.errors.map(err => `<li>${err}</li>`).join('')}</ul>` :
                    '';
                if (state.target_year) {
                    const cues = [];
                    if (state.target_year.is_active) {
                        cues.push('currently active');
                    }
                    if (state.target_year.is_locked) {
                        cues.push('locked');
                    }
                    targetHint.textContent =
                        `Suggested target year: ${state.target_year.name}${cues.length ? ' (' + cues.join(', ') + ')' : ''}`;
                } else {
                    targetHint.textContent = 'Select a source academic year to see the suggested target.';
                }
                statusReadyBadge.textContent = state.ready ? 'Ready' : 'Blocked';
                statusReadyBadge.className = 'badge ' + (state.ready ? 'bg-success' : 'bg-danger');
            };

            const setTargetOptions = (state) => {
                if (!toYear) return;
                toYear.innerHTML = '<option value="">Select Target Year</option>';
                if (state.target_year) {
                    const option = document.createElement('option');
                    option.value = state.target_year.id;
                    option.textContent = state.target_year.name;
                    toYear.appendChild(option);
                    toYear.value = state.target_year.id;
                    toYear.disabled = false;
                } else {
                    toYear.disabled = true;
                }
            };

            const loadPromotionState = () => {
                if (!statusRoute || !fromYear?.value) {
                    promotionReady = false;
                    runBtn.disabled = true;
                    statusList.innerHTML =
                        '<li class="text-muted small mb-0">Select a source year to show the checks.</li>';
                    statusErrors.textContent = '';
                    statusReadyBadge.textContent = 'Waiting';
                    statusReadyBadge.className = 'badge bg-secondary';
                    targetHint.textContent = 'Select a source academic year to see the suggested target.';
                    setTargetOptions({
                        target_year: null
                    });
                    return;
                }

                const params = new URLSearchParams();
                params.set('from_academic_year_id', fromYear.value);
                if (toYear && toYear.value) {
                    params.set('to_academic_year_id', toYear.value);
                }
                runBtn.disabled = true;
                fetch(`${statusRoute}?${params}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Promotion status unavailable');
                        }
                        return response.json();
                    })
                    .then(state => {
                        setTargetOptions(state);
                        refreshStatusList(state);
                        promotionReady = state.ready;
                        runBtn.disabled = !promotionReady;
                    })
                    .catch(() => {
                        promotionReady = false;
                        runBtn.disabled = true;
                        statusList.innerHTML = '<li class="text-danger small mb-0">Unable to load status.</li>';
                        statusErrors.innerHTML =
                            '<p class="mb-0 text-danger">Verification endpoint is unavailable.</p>';
                        statusReadyBadge.textContent = 'Error';
                        statusReadyBadge.className = 'badge bg-danger';
                    });
            };

            const showResult = (summary, message, fromYearName, toYearName) => {
                if (!resultPanel) return;
                resultPanel.classList.remove('d-none');
                if (resultMessage) {
                    resultMessage.textContent = message || 'Promotion completed successfully.';
                }
                if (resultYears) {
                    const yearText = [fromYearName, toYearName].filter(Boolean).join(' -> ');
                    resultYears.textContent = yearText || '';
                }
                if (resultTotal) resultTotal.textContent = String(summary?.total ?? 0);
                if (resultPromoted) resultPromoted.textContent = String(summary?.promoted ?? 0);
                if (resultDetained) resultDetained.textContent = String(summary?.detained ?? 0);
                if (resultSkipped) resultSkipped.textContent = String(summary?.skipped ?? 0);
            };

            const showError = (message) => {
                if (window.AppToast && typeof window.AppToast.show === 'function') {
                    window.AppToast.show(message || 'Promotion failed. Please try again.', 'error', 4500);
                    return;
                }
                alert(message || 'Promotion failed. Please try again.');
            };

            fromYear?.addEventListener('change', () => {
                if (toYear) {
                    toYear.value = '';
                }
                if (resultPanel) {
                    resultPanel.classList.add('d-none');
                }
                loadPromotionState();
            });

            toYear?.addEventListener('change', () => {
                if (resultPanel) {
                    resultPanel.classList.add('d-none');
                }
                loadPromotionState();
            });

            form?.addEventListener('submit', async function(event) {
                event.preventDefault();
                if (!promotionReady) {
                    showError('Please resolve the promotion prerequisites first.');
                    return;
                }
                if (submitting) {
                    return;
                }
                const ok = await (window.showAppConfirm
                    ? window.showAppConfirm({
                        title: 'Run Promotion',
                        message: 'Run automatic promotion now?',
                        confirmText: 'Yes, Run Now',
                        confirmClass: 'btn btn-danger'
                    })
                    : Promise.resolve(window.confirm('Run automatic promotion now?')));
                if (!ok) {
                    return;
                }
                submitting = true;
                runBtn.disabled = true;
                if (overlay) {
                    overlay.classList.remove('d-none');
                }
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });

                    const payload = await response.json();
                    if (!response.ok) {
                        throw new Error(payload?.message || 'Promotion failed.');
                    }

                    const msg = payload?.message || 'Promotion completed successfully.';
                    showResult(
                        payload?.summary || {},
                        msg,
                        payload?.from_year_name || fromYear?.selectedOptions?.[0]?.textContent || '',
                        payload?.to_year_name || toYear?.selectedOptions?.[0]?.textContent || ''
                    );
                    if (payload?.report_url) {
                        window.open(payload.report_url, '_blank', 'noopener');
                    }
                    if (window.AppToast && typeof window.AppToast.show === 'function') {
                        window.AppToast.show(msg, 'success', 4500);
                    }
                } catch (error) {
                    showError(error?.message || 'Promotion failed. Please try again.');
                } finally {
                    if (overlay) {
                        overlay.classList.add('d-none');
                    }
                    submitting = false;
                    runBtn.disabled = !promotionReady;
                }
            });

            loadPromotionState();
        })();
    </script>
@endpush
