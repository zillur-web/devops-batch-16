@extends('admin.layouts.app')

@section('title', 'Packages')
@section('page_title', 'Packages')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <select id="filter-status" class="form-select form-select-sm" style="max-width:160px;">
                <option value="">All status</option>
                @foreach(['draft','active','archived'] as $st)
                    <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Create Package
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="packages-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="packageModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="packageModalTitle">Create Package</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="package-id">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" id="pkg-name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="pkg-status">
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="pkg-description" rows="2"></textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control" id="pkg-price" value="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Discount amt</label>
                        <input type="number" step="0.01" class="form-control" id="pkg-discount-amount" value="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Discount %</label>
                        <input type="number" step="0.01" class="form-control" id="pkg-discount-percent" value="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Duration (days)</label>
                        <input type="number" class="form-control" id="pkg-duration" placeholder="Lifetime">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Access type</label>
                        <select class="form-select" id="pkg-access-type">
                            <option value="exam_bundle">Exam bundle</option>
                            <option value="subscription">Subscription</option>
                            <option value="one_time">One-time</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Exams</label>
                        <select class="form-select" id="pkg-exams" multiple>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }} {{ $exam->is_free ? '(free)' : '(paid)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Syllabuses</label>
                        <select class="form-select" id="pkg-syllabuses" multiple>
                            @foreach($syllabuses as $syllabus)
                                <option value="{{ $syllabus->id }}">{{ $syllabus->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div id="pkg-error" class="alert alert-danger mt-3 d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btn-save-package" style="background:#1f8a70;border:0;">Save</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
    const modal = new bootstrap.Modal('#packageModal');
    $('#pkg-exams, #pkg-syllabuses').select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $('#packageModal') });

    const table = $('#packages-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('admin.packages.data') }}',
            data: d => { d.status = $('#filter-status').val(); }
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: null, render: r => `${r.payable} <small class="text-muted">(${r.price})</small>` },
            { data: 'access_type' },
            { data: 'status' },
            {
                data: null,
                orderable: false,
                render: r => `<button class="btn btn-sm btn-outline-primary btn-edit" data-id="${r.id}">Edit</button>`
            }
        ]
    });

    $('#filter-status').on('change', () => table.ajax.reload());

    function resetForm() {
        $('#package-id').val('');
        $('#pkg-name').val('');
        $('#pkg-description').val('');
        $('#pkg-price').val(0);
        $('#pkg-discount-amount').val(0);
        $('#pkg-discount-percent').val(0);
        $('#pkg-duration').val('');
        $('#pkg-access-type').val('exam_bundle');
        $('#pkg-status').val('draft');
        $('#pkg-exams').val(null).trigger('change');
        $('#pkg-syllabuses').val(null).trigger('change');
        $('#pkg-error').addClass('d-none').text('');
    }

    $('#btn-create').on('click', () => {
        resetForm();
        $('#packageModalTitle').text('Create Package');
        modal.show();
    });

    $('#packages-table').on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        resetForm();
        $.get(`/admin/packages/${id}`, res => {
            const p = res.data;
            $('#package-id').val(p.id);
            $('#pkg-name').val(p.name);
            $('#pkg-description').val(p.description || '');
            $('#pkg-price').val(p.price);
            $('#pkg-discount-amount').val(p.discount_amount);
            $('#pkg-discount-percent').val(p.discount_percent);
            $('#pkg-duration').val(p.duration_days || '');
            $('#pkg-access-type').val(p.access_type);
            $('#pkg-status').val(p.status);
            $('#pkg-exams').val(p.exam_ids || []).trigger('change');
            $('#pkg-syllabuses').val(p.syllabus_ids || []).trigger('change');
            $('#packageModalTitle').text('Edit Package');
            modal.show();
        });
    });

    $('#btn-save-package').on('click', function () {
        const id = $('#package-id').val();
        const payload = {
            name: $('#pkg-name').val(),
            description: $('#pkg-description').val(),
            price: Number($('#pkg-price').val() || 0),
            discount_amount: Number($('#pkg-discount-amount').val() || 0),
            discount_percent: Number($('#pkg-discount-percent').val() || 0),
            duration_days: $('#pkg-duration').val() ? Number($('#pkg-duration').val()) : null,
            access_type: $('#pkg-access-type').val(),
            status: $('#pkg-status').val(),
            exam_ids: $('#pkg-exams').val() || [],
            syllabus_ids: $('#pkg-syllabuses').val() || [],
        };
        $.ajax({
            url: id ? `/admin/packages/${id}` : '{{ route('admin.packages.store') }}',
            method: id ? 'PUT' : 'POST',
            data: JSON.stringify(payload),
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            success: () => { modal.hide(); table.ajax.reload(); },
            error: xhr => {
                $('#pkg-error').removeClass('d-none').text(xhr.responseJSON?.message || 'Save failed');
            }
        });
    });
});
</script>
@endpush
