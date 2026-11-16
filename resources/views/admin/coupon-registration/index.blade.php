@extends(BaseHelper::getAdminMasterLayoutTemplate())
@section('content')
<div class="row">
    <div class="col-md-8">
        <x-core::card>
            <x-core::card.header>
                <x-core::card.title>Bulk Coupon Registration</x-core::card.title>
            </x-core::card.header>
            <x-core::card.body>
                <div class="mb-3">
                    <label class="form-label" for="country"><strong>Country</strong></label>
                    <select id="country" class="form-select">
                        @foreach ($countries as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="couponId"><strong>Coupon ID</strong></label>
                    <input type="text" id="couponId" class="form-control" autocomplete="off">
                    <div class="form-text">Paste the coupon ID that belongs to the selected country.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="file"><strong>File (Excel or CSV)</strong></label>
                    <input type="file" id="file" class="form-control" accept=".csv,.xlsx,.xls">
                    <div class="form-text">
                        Columns: Name (A), Email (B), Phone (C), with a header row.
                        <a href="{{ route('coupon-registration.sample') }}">Download sample</a>
                    </div>
                </div>

                <button type="button" id="startBtn" class="btn btn-primary">Start Registration</button>

                <div id="progressBox" class="mt-4" style="display:none">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-bold" id="progressText"></span>
                        <span class="small fw-bold" id="progressPct"></span>
                    </div>
                    <div class="progress" style="height:10px">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" style="width:0%"></div>
                    </div>
                </div>

                <div id="resultBox" class="mt-4" style="display:none">
                    <div class="p-3 border rounded mb-3">
                        <strong>Summary:</strong>
                        <span class="text-success ms-2">Success: <b id="okCount">0</b></span>
                        <span class="text-danger ms-3">Failed: <b id="failCount">0</b></span>
                    </div>
                    <div id="failureBox" style="display:none">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-danger">Failure details</strong>
                            <button type="button" id="downloadFailures" class="btn btn-sm btn-outline-secondary">Download failures (CSV)</button>
                        </div>
                        <div class="table-responsive border rounded" style="max-height:300px">
                            <table class="table table-sm table-hover mb-0">
                                <thead><tr><th>Phone</th><th>Email</th><th>Reason</th></tr></thead>
                                <tbody id="failureRows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </x-core::card.body>
        </x-core::card>
    </div>
</div>
@endsection

@push('footer')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const BATCH = 3;
    const $ = (id) => document.getElementById(id);
    let failures = [];

    async function post(url, body, isForm) {
        const res = await fetch(url, {
            method: 'POST',
            headers: Object.assign({ 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                isForm ? {} : { 'Content-Type': 'application/json' }),
            body: isForm ? body : JSON.stringify(Object.assign({ _token: csrf }, body)),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.error === true || data.success === false) {
            throw new Error(data.message || 'Request failed (' + res.status + ')');
        }
        return data;
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    $('startBtn').addEventListener('click', async () => {
        const country = $('country').value;
        const couponId = $('couponId').value.trim();
        const file = $('file').files[0];
        if (!couponId || !file) return alert('Please enter the coupon ID and select a file.');

        const btn = $('startBtn');
        btn.disabled = true; btn.textContent = 'Processing...';
        failures = []; let ok = 0;
        $('resultBox').style.display = 'none';
        $('progressBox').style.display = 'block';
        $('progressText').textContent = 'Reading file...';

        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('country', country);
            fd.append('file', file);
            const { rows } = await post('{{ route('coupon-registration.parse') }}', fd, true);

            for (let i = 0; i < rows.length; i += BATCH) {
                const { results } = await post('{{ route('coupon-registration.register') }}', {
                    country, coupon_id: couponId, rows: rows.slice(i, i + BATCH),
                });
                results.forEach((r) => r.success ? ok++ : failures.push(r));

                const done = Math.min(i + BATCH, rows.length);
                const pct = Math.round(done / rows.length * 100);
                $('progressText').textContent = 'Processing: ' + done + ' / ' + rows.length;
                $('progressPct').textContent = pct + '%';
                $('progressBar').style.width = pct + '%';
                await new Promise((r) => setTimeout(r, 300));
            }

            $('okCount').textContent = ok;
            $('failCount').textContent = failures.length;
            $('failureRows').innerHTML = failures.map((f) =>
                '<tr><td>' + esc(f.phone) + '</td><td>' + esc(f.email) + '</td><td class="text-danger small">' + esc(f.message) + '</td></tr>').join('');
            $('failureBox').style.display = failures.length ? 'block' : 'none';
            $('resultBox').style.display = 'block';
        } catch (e) {
            alert('Error: ' + e.message);
        } finally {
            $('progressBox').style.display = 'none';
            btn.disabled = false; btn.textContent = 'Start Registration';
        }
    });

    $('downloadFailures').addEventListener('click', () => {
        const q = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const csv = 'Name,Email,Phone,Reason\n' + failures.map((f) => [f.name, f.email, f.phone, f.message].map(q).join(',')).join('\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        a.download = 'coupon-registration-failures.csv';
        a.click();
    });
})();
</script>
@endpush
