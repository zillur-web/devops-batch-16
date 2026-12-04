@extends('admin.layouts.app')

@section('title', 'Syllabuses')
@section('page_title', 'Syllabuses')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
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
                <i class="bi bi-plus-lg"></i> Add Syllabus
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="syllabuses-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Year</th>
                    <th>Category</th>
                    <th>Chapters</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="syllabus-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="syllabus-form">
            <div class="modal-header">
                <h5 class="modal-title" id="syllabus-modal-title">Add Syllabus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="exam_category_id" id="syllabus-category" class="form-select" required>
                            <option value="">Select category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Academic year</label>
                        <input type="text" name="academic_year" class="form-control" placeholder="e.g. 2026">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Subjects</label>
                        <select name="subject_ids[]" id="syllabus-subjects" class="form-select" multiple required></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('js/admin-crud.js') }}"></script>
<script>
$(function () {
    const $subjects = $('#syllabus-subjects');
    $subjects.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select subjects',
        dropdownParent: $('#syllabus-modal'),
    });

    function loadSubjects(categoryId, selected = []) {
        $subjects.empty();
        if (!categoryId) {
            $subjects.trigger('change');
            return $.Deferred().resolve().promise();
        }
        return $.get('{{ route('admin.subjects.options') }}', { exam_category_id: categoryId })
            .done(function (res) {
                (res.data || []).forEach(function (item) {
                    const opt = new Option(`${item.name} (${item.code})`, item.id, false, selected.map(String).includes(String(item.id)));
                    $subjects.append(opt);
                });
                $subjects.trigger('change');
            });
    }

    $('#syllabus-category').on('change', function () {
        loadSubjects($(this).val());
    });

    const table = StudyAidAdmin.initDataTable('#syllabuses-table', {
        ajax: {
            url: '{{ route('admin.syllabuses.data') }}',
            data: function (d) {
                d.exam_category_id = $('#filter-category').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'academic_year' },
            { data: 'category' },
            { data: 'chapters_count' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    $('#filter-category').on('change', () => table.ajax.reload());

    StudyAidAdmin.bindModalForm({
        table,
        modal: '#syllabus-modal',
        form: '#syllabus-form',
        title: '#syllabus-modal-title',
        createBtn: '#btn-create',
        editBtn: '.btn-edit',
        deleteBtn: '.btn-delete',
        createTitle: 'Add Syllabus',
        editTitle: 'Edit Syllabus',
        storeUrl: '{{ route('admin.syllabuses.store') }}',
        showUrl: (id) => `/admin/syllabuses/${id}`,
        updateUrl: (id) => `/admin/syllabuses/${id}`,
        destroyUrl: (id) => `/admin/syllabuses/${id}`,
        onCreateOpen: function ($form) {
            loadSubjects($form.find('[name=exam_category_id]').val());
        },
        serialize: ($form) => ({
            exam_category_id: Number($form.find('[name=exam_category_id]').val()),
            name: $form.find('[name=name]').val(),
            academic_year: $form.find('[name=academic_year]').val() || null,
            description: $form.find('[name=description]').val(),
            status: $form.find('[name=status]').val(),
            subject_ids: ($form.find('#syllabus-subjects').val() || []).map(Number),
        }),
        onEditFill: ($form, row) => {
            $form.find('[name=exam_category_id]').val(row.exam_category_id);
            $form.find('[name=name]').val(row.name);
            $form.find('[name=academic_year]').val(row.academic_year || '');
            $form.find('[name=description]').val(row.description || '');
            $form.find('[name=status]').val(row.status);
            const ids = (row.subjects || []).map((s) => s.id);
            loadSubjects(row.exam_category_id, ids);
        },
    });
});
</script>
@endpush
