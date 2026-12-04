@extends('admin.layouts.app')

@section('title', 'Chapters')
@section('page_title', 'Chapters')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex gap-2 align-items-center">
                <label class="mb-0 small text-muted">Syllabus</label>
                <select id="filter-syllabus" class="form-select form-select-sm" style="min-width:260px;">
                    <option value="">All syllabuses</option>
                    @foreach($syllabuses as $syllabus)
                        <option value="{{ $syllabus->id }}">{{ $syllabus->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Add Chapter
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="chapters-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Syllabus</th>
                    <th>Subject</th>
                    <th>Order</th>
                    <th>Topics</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="chapter-modal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="chapter-form">
            <div class="modal-header">
                <h5 class="modal-title" id="chapter-modal-title">Add Chapter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label class="form-label">Syllabus</label>
                    <select name="syllabus_id" id="chapter-syllabus" class="form-select" required>
                        <option value="">Select syllabus</option>
                        @foreach($syllabuses as $syllabus)
                            <option value="{{ $syllabus->id }}">{{ $syllabus->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Subject</label>
                    <select name="subject_id" id="chapter-subject" class="form-select" required>
                        <option value="">Select subject</option>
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
    function loadSubjects(syllabusId, selected = null) {
        const $subject = $('#chapter-subject');
        $subject.empty().append('<option value="">Select subject</option>');
        if (!syllabusId) return $.Deferred().resolve().promise();
        return $.get('{{ route('admin.subjects.options') }}', { syllabus_id: syllabusId })
            .done(function (res) {
                (res.data || []).forEach(function (item) {
                    $subject.append(new Option(`${item.name} (${item.code})`, item.id, false, String(item.id) === String(selected)));
                });
            });
    }

    $('#chapter-syllabus').on('change', function () {
        loadSubjects($(this).val());
    });

    const table = StudyAidAdmin.initDataTable('#chapters-table', {
        ajax: {
            url: '{{ route('admin.chapters.data') }}',
            data: function (d) {
                d.syllabus_id = $('#filter-syllabus').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'syllabus' },
            { data: 'subject' },
            { data: 'sort_order' },
            { data: 'topics_count' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    $('#filter-syllabus').on('change', () => table.ajax.reload());

    StudyAidAdmin.bindModalForm({
        table,
        modal: '#chapter-modal',
        form: '#chapter-form',
        title: '#chapter-modal-title',
        createBtn: '#btn-create',
        editBtn: '.btn-edit',
        deleteBtn: '.btn-delete',
        createTitle: 'Add Chapter',
        editTitle: 'Edit Chapter',
        storeUrl: '{{ route('admin.chapters.store') }}',
        showUrl: (id) => `/admin/chapters/${id}`,
        updateUrl: (id) => `/admin/chapters/${id}`,
        destroyUrl: (id) => `/admin/chapters/${id}`,
        onCreateOpen: function ($form) {
            loadSubjects($form.find('[name=syllabus_id]').val());
        },
        serialize: ($form) => ({
            syllabus_id: Number($form.find('[name=syllabus_id]').val()),
            subject_id: Number($form.find('[name=subject_id]').val()),
            name: $form.find('[name=name]').val(),
            sort_order: Number($form.find('[name=sort_order]').val() || 0),
            status: $form.find('[name=status]').val(),
        }),
        onEditFill: ($form, row) => {
            $form.find('[name=syllabus_id]').val(row.syllabus_id);
            $form.find('[name=name]').val(row.name);
            $form.find('[name=sort_order]').val(row.sort_order);
            $form.find('[name=status]').val(row.status);
            loadSubjects(row.syllabus_id, row.subject_id);
        },
    });
});
</script>
@endpush
