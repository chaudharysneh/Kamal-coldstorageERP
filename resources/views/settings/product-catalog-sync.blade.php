@extends('layout.app')
@section('title', 'Sync Product Catalog')

@section('content')
    <style>
        .pcs-card-note {
            background: #fff8f0;
            border: 1px solid #ffe0bd;
            border-radius: 10px;
            padding: 14px 16px;
            color: #7a4b12;
            font-size: 13px;
            line-height: 1.5;
        }
        .pcs-card-note ul {
            margin: 8px 0 0;
            padding-left: 18px;
        }
        .pcs-stat {
            border: 1px solid #e6e9f0;
            border-radius: 10px;
            padding: 14px 16px;
            background: #fff;
        }
        .pcs-stat .label {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 4px;
        }
        .pcs-stat .value {
            font-size: 22px;
            font-weight: 700;
            color: #1b2850;
        }
        .pcs-mode {
            border: 1px solid #e6e9f0;
            border-radius: 10px;
            padding: 12px 14px;
            cursor: pointer;
            height: 100%;
            background: #fff;
        }
        .pcs-mode.active {
            border-color: #ff9f43;
            background: #fff8f0;
        }
        .pcs-mode input {
            margin-right: 8px;
        }
        .pcs-progress-wrap {
            display: none;
            margin-top: 18px;
        }
        .pcs-progress-wrap.show {
            display: block;
        }
        .pcs-progress-bar {
            height: 12px;
            border-radius: 999px;
            background: #eef1f6;
            overflow: hidden;
        }
        .pcs-progress-bar > span {
            display: block;
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, #ff9f43, #f97316);
            transition: width .2s ease;
        }
    </style>

    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4>Sync Product Catalog</h4>
                <h6>Copy name, category, brand, images and other basics to all branches</h6>
            </div>
            <div class="page-btn">
                <a href="{{ route('auth.dashboard') }}" class="btn btn-added">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="pcs-stat">
                            <div class="label">Current / selected branch</div>
                            <div class="value">#{{ $currentBranchId }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="pcs-stat">
                            <div class="label">Products in this branch</div>
                            <div class="value">{{ number_format($productCount) }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="pcs-stat">
                            <div class="label">Other branches</div>
                            <div class="value">{{ number_format($otherBranchCount) }}</div>
                        </div>
                    </div>
                </div>

                <div class="pcs-card-note mb-4">
                    <strong>What this does</strong>
                    <ul>
                        <li>Updates the <em>same product</em> in every other branch (matched by SKU, or barcode if SKU is empty).</li>
                        <li>Syncs name, category, brand, images/video paths, HSN, codes — images/media stay <strong>one shared file</strong> for all branches (path only, no duplicate upload).</li>
                        <li>Does <strong>not</strong> change stock, prices, GST, batch no, or label code (those stay branch-local).</li>
                        <li>Runs in batches so large catalogs do not time out.</li>
                    </ul>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="pcs-mode active d-block" id="modeDifferentWrap">
                            <input type="radio" name="sync_mode" value="different" checked>
                            <strong>Sync only different</strong>
                            <div class="text-muted small mt-1">Recommended. Skips products that already match (ignores GST/batch/prices). Images stay shared paths.</div>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="pcs-mode d-block" id="modeAllWrap">
                            <input type="radio" name="sync_mode" value="all">
                            <strong>Sync all</strong>
                            <div class="text-muted small mt-1">Force-update every matching product copy in other branches (slower).</div>
                        </label>
                    </div>
                </div>

                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label">Source branch (copy FROM)</label>
                        <select id="source_branch_id" class="form-select">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) $branch->id === (int) $currentBranchId)>
                                    {{ $branch->name }}
                                    ({{ $branch->role === 'admin' ? 'Main' : 'Branch' }} #{{ $branch->id }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Usually choose Main Branch if that has the correct catalog details.</div>
                    </div>
                    <div class="col-md-6">
                        <button type="button" class="btn btn-added" id="btn-run-catalog-sync">
                            <i class="fas fa-sync-alt me-1"></i> Start sync
                        </button>
                        <button type="button" class="btn btn-outline-secondary d-none" id="btn-stop-catalog-sync">
                            Stop
                        </button>
                    </div>
                </div>

                <div class="pcs-progress-wrap" id="pcsProgressWrap">
                    <div class="d-flex justify-content-between small mb-2">
                        <span id="pcsProgressLabel">Preparing…</span>
                        <span id="pcsProgressPct">0%</span>
                    </div>
                    <div class="pcs-progress-bar"><span id="pcsProgressBar"></span></div>
                    <div class="small text-muted mt-2" id="pcsProgressStats"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btn-run-catalog-sync');
            const stopBtn = document.getElementById('btn-stop-catalog-sync');
            const sourceSelect = document.getElementById('source_branch_id');
            const progressWrap = document.getElementById('pcsProgressWrap');
            const progressBar = document.getElementById('pcsProgressBar');
            const progressPct = document.getElementById('pcsProgressPct');
            const progressLabel = document.getElementById('pcsProgressLabel');
            const progressStats = document.getElementById('pcsProgressStats');
            const modeDifferentWrap = document.getElementById('modeDifferentWrap');
            const modeAllWrap = document.getElementById('modeAllWrap');
            const csrf = @json(csrf_token());
            const chunkUrl = @json(route('product-catalog-sync.chunk'));

            let stopRequested = false;
            let running = false;

            function selectedMode() {
                const el = document.querySelector('input[name="sync_mode"]:checked');
                return el ? el.value : 'different';
            }

            function refreshModeUi() {
                const mode = selectedMode();
                modeDifferentWrap.classList.toggle('active', mode === 'different');
                modeAllWrap.classList.toggle('active', mode === 'all');
            }

            document.querySelectorAll('input[name="sync_mode"]').forEach(function (input) {
                input.addEventListener('change', refreshModeUi);
            });
            refreshModeUi();

            function setProgress(doneCount, total, statsText, label) {
                const pct = total > 0 ? Math.min(100, Math.round((doneCount / total) * 100)) : 0;
                progressBar.style.width = pct + '%';
                progressPct.textContent = pct + '%';
                progressLabel.textContent = label || ('Processed ' + doneCount + ' / ' + total);
                progressStats.textContent = statsText || '';
            }

            async function postChunk(payload) {
                const res = await fetch(chunkUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.status) {
                    throw new Error((data && data.message) ? data.message : ('HTTP ' + res.status));
                }
                return data.data;
            }

            async function runSync() {
                if (running) return;
                running = true;
                stopRequested = false;
                btn.disabled = true;
                stopBtn.classList.remove('d-none');
                progressWrap.classList.add('show');

                const mode = selectedMode();
                let afterId = 0;
                let totals = {
                    processed: 0,
                    updated: 0,
                    unchanged: 0,
                    skipped: 0,
                    failed: 0,
                    total: 0
                };

                setProgress(0, 1, '', mode === 'different' ? 'Syncing only different products…' : 'Syncing all products…');

                try {
                    while (!stopRequested) {
                        const chunk = await postChunk({
                            source_branch_id: parseInt(sourceSelect.value, 10),
                            after_id: afterId,
                            limit: 100,
                            mode: mode
                        });

                        afterId = chunk.after_id || afterId;
                        totals.total = chunk.total || totals.total;
                        totals.processed += chunk.processed || 0;
                        totals.updated += chunk.updated_copies || 0;
                        totals.unchanged += chunk.unchanged || 0;
                        totals.skipped += chunk.skipped || 0;
                        totals.failed += chunk.failed || 0;

                        setProgress(
                            totals.processed,
                            totals.total || totals.processed,
                            'Updated copies: ' + totals.updated
                                + ' · Already same: ' + totals.unchanged
                                + ' · Skipped: ' + totals.skipped
                                + ' · Failed: ' + totals.failed,
                            stopRequested ? 'Stopping…' : ('Processed ' + totals.processed + ' / ' + (totals.total || totals.processed))
                        );

                        if (chunk.done) {
                            break;
                        }
                    }

                    const stopped = stopRequested && true;
                    const msg = (stopped ? 'Sync stopped. ' : 'Sync finished. ')
                        + 'Processed source products: ' + totals.processed
                        + '. Updated branch copies: ' + totals.updated
                        + '. Already same: ' + totals.unchanged
                        + '. Skipped: ' + totals.skipped
                        + '. Failed: ' + totals.failed + '.';

                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            icon: stopped ? 'info' : 'success',
                            title: stopped ? 'Stopped' : 'Done',
                            text: msg,
                            confirmButtonColor: '#ff9f43'
                        });
                    } else {
                        alert(msg);
                    }
                    progressLabel.textContent = stopped ? 'Stopped' : 'Completed';
                } catch (err) {
                    const message = (err && err.message) ? err.message : 'Sync failed';
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({ icon: 'error', title: 'Sync error', text: message, confirmButtonColor: '#ff9f43' });
                    } else {
                        alert(message);
                    }
                    progressLabel.textContent = 'Error';
                } finally {
                    running = false;
                    btn.disabled = false;
                    stopBtn.classList.add('d-none');
                }
            }

            btn.addEventListener('click', function () {
                const mode = selectedMode();
                const title = mode === 'different' ? 'Sync only different products?' : 'Sync all products?';
                const html = mode === 'different'
                    ? 'Only products that differ in name/category/brand/images/etc. will be updated across branches. Stock and prices stay unchanged.'
                    : 'Every matching product copy in other branches will be updated. This is slower. Stock and prices stay unchanged.';

                const start = function () { runSync(); };
                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({
                        title: title,
                        html: html,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Start sync',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#ff9f43'
                    }).then(function (result) {
                        if (result.isConfirmed) start();
                    });
                } else if (window.confirm(title)) {
                    start();
                }
            });

            stopBtn.addEventListener('click', function () {
                stopRequested = true;
                stopBtn.disabled = true;
                progressLabel.textContent = 'Stopping after current batch…';
            });
        });
    </script>
@endsection
