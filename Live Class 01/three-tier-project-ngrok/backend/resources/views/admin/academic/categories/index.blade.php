@extends('admin.layouts.app')

@section('title', 'Exam Categories')
@section('page_title', 'Exam Categories')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-muted mb-0">Manage exam categories used by subjects and syllabuses.</p>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Add Category
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="categories-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Subjects</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="category-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="category-form">
            <div class="modal-header">
                <h5 class="modal-title" id="category-modal-title">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Slug (optional)</label>
                    <input type="text" name="slug" class="form-control" placeholder="auto-generated if empty">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Sort order</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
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
    const table = StudyAidAdmin.initDataTable('#categories-table', {
        ajax: '{{ route('admin.categories.data') }}',
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'slug' },
            { data: 'subjects_count' },
            { data: 'sort_order' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    StudyAidAdmin.bindModalForm({
        table,
        modal: '#category-modal',
        form: '#category-form',
        title: '#category-modal-title',
        createBtn: '#btn-create',
        editBtn: '.btn-edit',
        deleteBtn: '.btn-delete',
        createTitle: 'Add Category',
        editTitle: 'Edit Category',
        storeUrl: '{{ route('admin.categories.store') }}',
        showUrl: (id) => `/admin/categories/${id}`,
        updateUrl: (id) => `/admin/categories/${id}`,
        destroyUrl: (id) => `/admin/categories/${id}`,
        serialize: ($form) => ({
            name: $form.find('[name=name]').val(),
            slug: $form.find('[name=slug]').val() || null,
            description: $form.find('[name=description]').val(),
            sort_order: Number($form.find('[name=sort_order]').val() || 0),
            status: $form.find('[name=status]').val(),
        }),
        onEditFill: ($form, row) => {
            $form.find('[name=name]').val(row.name);
            $form.find('[name=slug]').val(row.slug);
            $form.find('[name=description]').val(row.description || '');
            $form.find('[name=sort_order]').val(row.sort_order);
            $form.find('[name=status]').val(row.status);
        },
    });
});
</script>
@endpush
