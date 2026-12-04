@extends('admin.layouts.app')

@section('title', 'Import Questions')
@section('page_title', 'Import Questions')

@section('content')
<div class="card border-0 shadow-sm mb-3" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <p class="mb-1">Upload CSV or Excel, preview validation results, then confirm bulk insert.</p>
                <p class="small text-muted mb-0">Duplicates are detected by normalized question + options hash.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.questions.index') }}" class="btn btn-outline-secondary btn-sm">Back to bank</a>
                <a href="{{ route('admin.questions.import.template') }}" class="btn btn-outline-success btn-sm">Download template</a>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <form id="import-form">
            <div class="mb-3">
                <label class="form-label">File (.csv / .xlsx)</label>
                <input type="file" name="file" id="import-file" class="form-control" accept=".csv,.xlsx,.xls,text/csv" required>
            </div>
            <button type="submit" class="btn btn-success" style="background:#1f8a70;border:0;" id="btn-preview">Preview import</button>
        </form>

        <div id="preview-panel" class="mt-4 d-none">
            <div class="row g-3 mb-3">
                <div class="col-md-3"><div class="stat-card"><div class="label">Valid</div><div class="value" id="stat-valid">0</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="label">Errors</div><div class="value" id="stat-errors">0</div></div></div>
                <div class="col-md-3"><div class="stat-card"><div class="label">Duplicates</div><div class="value" id="stat-dupes">0</div></div></div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="button" class="btn btn-success w-100" id="btn-confirm" style="background:#1f8a70;border:0;" disabled>Confirm import</button>
                </div>
            </div>

            <h6>Sample valid rows</h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-bordered" id="valid-table">
                    <thead><tr><th>Row</th><th>Question</th><th>Correct</th><th>Subject</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>

            <h6>Errors</h6>
            <pre class="bg-light p-3 rounded small" id="error-box" style="max-height:220px;overflow:auto;"></pre>

            <h6>Duplicates</h6>
            <pre class="bg-light p-3 rounded small" id="dupe-box" style="max-height:220px;overflow:auto;"></pre>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin-crud.js') }}"></script>
<script>
$(function () {
    let importToken = null;

    $('#import-form').on('submit', function (e) {
        e.preventDefault();
        const file = document.getElementById('import-file').files[0];
        if (!file) return;

        const fd = new FormData();
        fd.append('file', file);

        $('#btn-preview').prop('disabled', true).text('Processing...');
        $.ajax({
            url: '{{ route('admin.questions.import.preview') }}',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': StudyAidAdmin.csrf(), Accept: 'application/json' },
        }).done(function (res) {
            const data = res.data;
            importToken = data.token;
            $('#preview-panel').removeClass('d-none');
            $('#stat-valid').text(data.valid_count);
            $('#stat-errors').text(data.error_count);
            $('#stat-dupes').text(data.duplicate_count);
            $('#btn-confirm').prop('disabled', data.valid_count < 1);

            const $tbody = $('#valid-table tbody').empty();
            (data.sample_valid || []).forEach(function (row) {
                $tbody.append(`<tr>
                    <td>${row.row}</td>
                    <td>${(row.data.question_text || '').toString().substring(0, 80)}</td>
                    <td>${row.data.correct_answer || ''}</td>
                    <td>${row.data.subject_code || ''}</td>
                </tr>`);
            });

            $('#error-box').text(JSON.stringify(data.errors || [], null, 2));
            $('#dupe-box').text(JSON.stringify(data.duplicates || [], null, 2));
            StudyAidAdmin.notify('success', res.message || 'Preview ready');
        }).fail(function (xhr) {
            StudyAidAdmin.notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Preview failed');
        }).always(function () {
            $('#btn-preview').prop('disabled', false).text('Preview import');
        });
    });

    $('#btn-confirm').on('click', function () {
        if (!importToken) return;
        $(this).prop('disabled', true).text('Importing...');
        $.ajax({
            url: '{{ route('admin.questions.import.confirm') }}',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ token: importToken }),
            headers: { 'X-CSRF-TOKEN': StudyAidAdmin.csrf(), Accept: 'application/json' },
        }).done(function (res) {
            StudyAidAdmin.notify('success', res.message || 'Import complete');
            window.location.href = '{{ route('admin.questions.index') }}';
        }).fail(function (xhr) {
            StudyAidAdmin.notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Import failed');
            $('#btn-confirm').prop('disabled', false).text('Confirm import');
        });
    });
});
</script>
@endpush
