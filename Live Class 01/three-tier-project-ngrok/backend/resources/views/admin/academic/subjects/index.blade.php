@extends('admin.layouts.app')

@section('title', 'Subjects')
@section('page_title', 'Subjects')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex gap-2 align-items-center">
                <label class="mb-0 small text-muted">Category</label>
                <select id="filter-category" class="form-select form-select-sm" style="min-width:220px;">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Add Subject
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="subjects-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="subject-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="subject-form">
            <div class="modal-header">
                <h5 class="modal-title" id="subject-modal-title">Add Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select name="exam_category_id" class="form-select" required>
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Code</label>
                    <input type="text" name="code" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-0">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" style="background:#1f8a70;border:0;">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="{{ asset('js/admin-crud.js') }}"></script>
<script>
$(function () {
    const table = StudyAidAdmin.initDataTable('#subjects-table', {
        ajax: {
            url: '{{ route('admin.subjects.data') }}',
            data: function (d) {
                d.exam_category_id = $('#filter-category').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'code' },
            { data: 'category' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    $('#filter-category').on('change', () => table.ajax.reload());

    StudyAidAdmin.bindModalForm({
        table,
        modal: '#subject-modal',
        form: '#subject-form',
        title: '#subject-modal-title',
        createBtn: '#btn-create',
        editBtn: '.btn-edit',
        deleteBtn: '.btn-delete',
        createTitle: 'Add Subject',
        editTitle: 'Edit Subject',
        storeUrl: '{{ route('admin.subjects.store') }}',
        showUrl: (id) => `/admin/subjects/${id}`,
        updateUrl: (id) => `/admin/subjects/${id}`,
        destroyUrl: (id) => `/admin/subjects/${id}`,
        serialize: ($form) => ({
            exam_category_id: Number($form.find('[name=exam_category_id]').val()),
            name: $form.find('[name=name]').val(),
            code: $form.find('[name=code]').val(),
            description: $form.find('[name=description]').val(),
            status: $form.find('[name=status]').val(),
        }),
        onEditFill: ($form, row) => {
            $form.find('[name=exam_category_id]').val(row.exam_category_id);
            $form.find('[name=name]').val(row.name);
            $form.find('[name=code]').val(row.code);
            $form.find('[name=description]').val(row.description || '');
            $form.find('[name=status]').val(row.status);
        },
    });
});
</script>
@endpush
