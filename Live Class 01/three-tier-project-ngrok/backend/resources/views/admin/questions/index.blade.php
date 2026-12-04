@extends('admin.layouts.app')

@section('title', 'Question Bank')
@section('page_title', 'Question Bank')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
<style>
    .option-row { border: 1px solid #d7e2dc; border-radius: .65rem; padding: .85rem; margin-bottom: .65rem; background: #fafcfb; }
    .katex-preview { min-height: 2rem; padding: .65rem .75rem; background: #f3f7f5; border-radius: .5rem; border: 1px dashed #c5d6cc; }
    .mapping-row { background: #fff; border: 1px solid #e3ebe6; border-radius: .5rem; padding: .75rem; margin-bottom: .5rem; }
</style>
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <select id="filter-subject" class="form-select form-select-sm" style="min-width:180px;">
                    <option value="">All subjects</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>
                    @endforeach
                </select>
                <select id="filter-type" class="form-select form-select-sm">
                    <option value="">All types</option>
                    <option value="text">Text</option>
                    <option value="math">Math</option>
                    <option value="image">Image</option>
                </select>
                <select id="filter-difficulty" class="form-select form-select-sm">
                    <option value="">All difficulty</option>
                    <option value="easy">Easy</option>
                    <option value="medium">Medium</option>
                    <option value="hard">Hard</option>
                </select>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.questions.import') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-upload"></i> Import
                </a>
                <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                    <i class="bi bi-plus-lg"></i> Add Question
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="questions-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Question</th>
                    <th>Type</th>
                    <th>Difficulty</th>
                    <th>Marks</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="question-modal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" id="question-form" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title" id="question-modal-title">Add Question</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="type" id="q-type" class="form-select" required>
                            <option value="text">Text MCQ</option>
                            <option value="math">Mathematical MCQ</option>
                            <option value="image">Image-based MCQ</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Difficulty</label>
                        <select name="difficulty" class="form-select" required>
                            <option value="easy">Easy</option>
                            <option value="medium" selected>Medium</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Marks</label>
                        <input type="number" step="0.25" min="0.25" name="default_marks" class="form-control" value="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Primary subject</label>
                        <select name="subject_id" class="form-select">
                            <option value="">Optional</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6" id="image-upload-wrap">
                        <label class="form-label">Question images</label>
                        <input type="file" name="images[]" id="q-images" class="form-control" accept="image/*" multiple>
                        <div id="existing-images" class="mt-2 d-flex flex-wrap gap-2"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Question text <span class="text-muted small">(use $$...$$ for KaTeX)</span></label>
                        <textarea name="question_text" id="q-text" class="form-control" rows="3" required></textarea>
                        <div class="small text-muted mt-1">Preview</div>
                        <div class="katex-preview" id="q-preview"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Options (exactly one correct)</label>
                        @foreach(['A','B','C','D'] as $i => $label)
                            <div class="option-row">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <strong>{{ $label }}</strong>
                                    <div class="form-check ms-auto">
                                        <input class="form-check-input correct-option" type="radio" name="correct_option" value="{{ $i }}" {{ $i === 0 ? 'checked' : '' }}>
                                        <label class="form-check-label">Correct</label>
                                    </div>
                                </div>
                                <input type="text" class="form-control option-text" data-index="{{ $i }}" placeholder="Option {{ $label }}">
                                <div class="katex-preview mt-2 option-preview" data-index="{{ $i }}"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="col-12">
                        <label class="form-label">Explanation</label>
                        <textarea name="explanation" id="q-explanation" class="form-control" rows="2"></textarea>
                        <div class="katex-preview mt-2" id="explanation-preview"></div>
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0">Syllabus mappings (reuse across syllabus/chapter/topic)</label>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-add-mapping">Add mapping</button>
                        </div>
                        <div id="mappings-wrap"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" style="background:#1f8a70;border:0;">Save Question</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
<script src="{{ asset('js/admin-crud.js') }}"></script>
<script>
const subjects = @json($subjects->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'code' => $s->code, 'exam_category_id' => $s->exam_category_id]));
const syllabuses = @json($syllabuses);

function renderKatex(el, text) {
    el.innerHTML = text || '';
    try {
        renderMathInElement(el, {
            delimiters: [
                {left: '$$', right: '$$', display: true},
                {left: '$', right: '$', display: false},
                {left: '\\(', right: '\\)', display: false},
                {left: '\\[', right: '\\]', display: true},
            ],
            throwOnError: false,
        });
    } catch (e) {}
}

function mappingTemplate(data = {}) {
    const syllabusOptions = syllabuses.map(s => `<option value="${s.id}" ${String(data.syllabus_id||'')===String(s.id)?'selected':''}>${s.name}</option>`).join('');
    const subjectOptions = subjects.map(s => `<option value="${s.id}" ${String(data.subject_id||'')===String(s.id)?'selected':''}>${s.name}</option>`).join('');
    return `<div class="mapping-row">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small">Syllabus</label><select class="form-select form-select-sm map-syllabus"><option value="">—</option>${syllabusOptions}</select></div>
            <div class="col-md-3"><label class="form-label small">Subject</label><select class="form-select form-select-sm map-subject"><option value="">—</option>${subjectOptions}</select></div>
            <div class="col-md-2"><label class="form-label small">Chapter ID</label><input type="number" class="form-control form-control-sm map-chapter" value="${data.chapter_id||''}" placeholder="optional"></div>
            <div class="col-md-2"><label class="form-label small">Topic ID</label><input type="number" class="form-control form-control-sm map-topic" value="${data.topic_id||''}" placeholder="optional"></div>
            <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-mapping">Remove</button></div>
        </div>
    </div>`;
}

$(function () {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('question-modal'));
    let deleteImageIds = [];

    const table = StudyAidAdmin.initDataTable('#questions-table', {
        ajax: {
            url: '{{ route('admin.questions.data') }}',
            data: function (d) {
                d.subject_id = $('#filter-subject').val();
                d.type = $('#filter-type').val();
                d.difficulty = $('#filter-difficulty').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'question_text' },
            { data: 'type' },
            { data: 'difficulty' },
            { data: 'default_marks' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });

    $('#filter-subject,#filter-type,#filter-difficulty').on('change', () => table.ajax.reload());

    function bindPreviews() {
        $('#q-text').on('input', function () { renderKatex(document.getElementById('q-preview'), this.value); });
        $('#q-explanation').on('input', function () { renderKatex(document.getElementById('explanation-preview'), this.value); });
        $('.option-text').on('input', function () {
            const idx = $(this).data('index');
            renderKatex(document.querySelector(`.option-preview[data-index="${idx}"]`), this.value);
        });
    }
    bindPreviews();

    $('#btn-add-mapping').on('click', () => $('#mappings-wrap').append(mappingTemplate()));
    $(document).on('click', '.btn-remove-mapping', function () { $(this).closest('.mapping-row').remove(); });

    function resetForm() {
        const form = document.getElementById('question-form');
        form.reset();
        $('[name=id]').val('');
        deleteImageIds = [];
        $('#existing-images').empty();
        $('#mappings-wrap').html(mappingTemplate());
        $('.option-text').val('');
        $('.correct-option').eq(0).prop('checked', true);
        renderKatex(document.getElementById('q-preview'), '');
        renderKatex(document.getElementById('explanation-preview'), '');
        $('.option-preview').each(function () { renderKatex(this, ''); });
    }

    $('#btn-create').on('click', function () {
        resetForm();
        $('#question-modal-title').text('Add Question');
        modal.show();
    });

    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        $.get(`/admin/questions/${id}`).done(function (res) {
            const q = res.data;
            resetForm();
            $('[name=id]').val(q.id);
            $('[name=type]').val(q.type);
            $('[name=difficulty]').val(q.difficulty);
            $('[name=default_marks]').val(q.default_marks);
            $('[name=status]').val(q.status);
            $('[name=subject_id]').val(q.subject_id || '');
            $('#q-text').val(q.question_text).trigger('input');
            $('#q-explanation').val(q.explanation || '').trigger('input');

            (q.options || []).forEach((opt, idx) => {
                $(`.option-text[data-index="${idx}"]`).val(opt.option_text).trigger('input');
                if (opt.is_correct) $(`.correct-option[value="${idx}"]`).prop('checked', true);
            });

            $('#mappings-wrap').empty();
            if ((q.mappings || []).length) {
                q.mappings.forEach(m => $('#mappings-wrap').append(mappingTemplate(m)));
            } else {
                $('#mappings-wrap').append(mappingTemplate());
            }

            $('#existing-images').empty();
            (q.images || []).forEach(img => {
                $('#existing-images').append(`
                    <div class="border rounded p-1" data-image-id="${img.id}">
                        <img src="${img.url}" alt="" style="height:60px;width:auto;display:block;">
                        <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-del-image" data-id="${img.id}">Remove</button>
                    </div>
                `);
            });

            $('#question-modal-title').text('Edit Question');
            modal.show();
        });
    });

    $(document).on('click', '.btn-del-image', function () {
        const id = Number($(this).data('id'));
        deleteImageIds.push(id);
        $(this).closest('[data-image-id]').remove();
    });

    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        if (!confirm('Delete this question?')) return;
        $.ajax({
            url: `/admin/questions/${id}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': StudyAidAdmin.csrf(), Accept: 'application/json' },
        }).done(function (res) {
            StudyAidAdmin.notify('success', res.message || 'Deleted');
            table.ajax.reload(null, false);
        }).fail(function (xhr) {
            StudyAidAdmin.notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Delete failed');
        });
    });

    $('#question-form').on('submit', function (e) {
        e.preventDefault();
        const id = $('[name=id]').val();
        const options = [];
        const correctIdx = Number($('.correct-option:checked').val());
        $('.option-text').each(function () {
            const text = $(this).val().trim();
            const idx = Number($(this).data('index'));
            if (!text) return;
            options.push({
                label: String.fromCharCode(65 + idx),
                option_text: text,
                is_correct: idx === correctIdx,
                sort_order: idx,
            });
        });

        const mappings = [];
        $('#mappings-wrap .mapping-row').each(function () {
            const row = {
                syllabus_id: $(this).find('.map-syllabus').val() || null,
                subject_id: $(this).find('.map-subject').val() || null,
                chapter_id: $(this).find('.map-chapter').val() || null,
                topic_id: $(this).find('.map-topic').val() || null,
            };
            if (row.syllabus_id || row.subject_id || row.chapter_id || row.topic_id) {
                mappings.push(row);
            }
        });

        const fd = new FormData();
        fd.append('type', $('[name=type]').val());
        fd.append('difficulty', $('[name=difficulty]').val());
        fd.append('default_marks', $('[name=default_marks]').val());
        fd.append('status', $('[name=status]').val());
        if ($('[name=subject_id]').val()) fd.append('subject_id', $('[name=subject_id]').val());
        fd.append('question_text', $('#q-text').val());
        fd.append('explanation', $('#q-explanation').val());
        fd.append('options', JSON.stringify(options));
        fd.append('mappings', JSON.stringify(mappings));
        deleteImageIds.forEach((imgId, i) => fd.append(`delete_image_ids[${i}]`, imgId));
        const files = document.getElementById('q-images').files;
        for (let i = 0; i < files.length; i++) fd.append('images[]', files[i]);
        if (id) fd.append('_method', 'PUT');

        $.ajax({
            url: id ? `/admin/questions/${id}` : '{{ route('admin.questions.store') }}',
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': StudyAidAdmin.csrf(), Accept: 'application/json' },
        }).done(function (res) {
            StudyAidAdmin.notify('success', res.message || 'Saved');
            modal.hide();
            table.ajax.reload(null, false);
        }).fail(function (xhr) {
            const body = xhr.responseJSON || {};
            const msg = body.errors ? Object.values(body.errors).flat()[0] : (body.message || 'Save failed');
            StudyAidAdmin.notify('error', msg);
        });
    });
});
</script>
@endpush
