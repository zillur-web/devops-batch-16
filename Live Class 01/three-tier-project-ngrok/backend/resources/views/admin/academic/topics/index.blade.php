@extends('admin.layouts.app')

@section('title', 'Topics')
@section('page_title', 'Topics')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex gap-2 align-items-center">
                <label class="mb-0 small text-muted">Chapter</label>
                <select id="filter-chapter" class="form-select form-select-sm" style="min-width:280px;">
                    <option value="">All chapters</option>
                    @foreach($chapters as $chapter)
                        <option value="{{ $chapter->id }}">
                            {{ $chapter->name }} — {{ $chapter->subject?->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Add Topic
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="topics-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Chapter</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="topic-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="topic-form">
            <div class="modal-header">
                <h5 class="modal-title" id="topic-modal-title">Add Topic</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label class="form-label">Chapter</label>
                    <select name="chapter_id" class="form-select" required>
                        <option value="">Select chapter</option>
                        @foreach($chapters as $chapter)
                            <option value="{{ $chapter->id }}">
                                {{ $chapter->name }} ({{ $chapter->syllabus?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required>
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
    const table = StudyAidAdmin.initDataTable('#topics-table', {
        ajax: {
            url: '{{ route('admin.topics.data') }}',
            data: function (d) {
                d.chapter_id = $('#filter-chapter').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'chapter' },
            { data: 'sort_order' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    $('#filter-chapter').on('change', () => table.ajax.reload());

    StudyAidAdmin.bindModalForm({
        table,
        modal: '#topic-modal',
        form: '#topic-form',
        title: '#topic-modal-title',
        createBtn: '#btn-create',
        editBtn: '.btn-edit',
        deleteBtn: '.btn-delete',
        createTitle: 'Add Topic',
        editTitle: 'Edit Topic',
        storeUrl: '{{ route('admin.topics.store') }}',
        showUrl: (id) => `/admin/topics/${id}`,
        updateUrl: (id) => `/admin/topics/${id}`,
        destroyUrl: (id) => `/admin/topics/${id}`,
        serialize: ($form) => ({
            chapter_id: Number($form.find('[name=chapter_id]').val()),
            name: $form.find('[name=name]').val(),
            sort_order: Number($form.find('[name=sort_order]').val() || 0),
            status: $form.find('[name=status]').val(),
        }),
        onEditFill: ($form, row) => {
            $form.find('[name=chapter_id]').val(row.chapter_id);
            $form.find('[name=name]').val(row.name);
            $form.find('[name=sort_order]').val(row.sort_order);
            $form.find('[name=status]').val(row.status);
        },
    });
});
</script>
@endpush
