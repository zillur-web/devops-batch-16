@extends('admin.layouts.app')

@section('title', 'Exams')
@section('page_title', 'Exams')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<style>
    .rule-grid .form-check { margin-bottom: .35rem; }
    .section-title { font-size: .95rem; font-weight: 700; color: #0f2a3d; margin: 1rem 0 .5rem; }
    .q-rule-row, .mode-box { border: 1px solid #d7e2dc; border-radius: .65rem; padding: .85rem; background: #fafcfb; margin-bottom: .65rem; }
</style>
@endpush

@section('content')
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex gap-2">
                <select id="filter-status" class="form-select form-select-sm">
                    <option value="">All status</option>
                    @foreach(['draft','scheduled','published','closed','archived'] as $st)
                        <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <select id="filter-category" class="form-select form-select-sm" style="min-width:180px;">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-success btn-sm" id="btn-create" style="background:#1f8a70;border:0;">
                <i class="bi bi-plus-lg"></i> Create Exam
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped align-middle w-100" id="exams-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Mode</th>
                    <th>Questions</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th width="110">Actions</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="exam-modal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" id="exam-form">
            <div class="modal-header">
                <h5 class="modal-title" id="exam-modal-title">Create Exam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-basic" type="button">Basic</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-rules" type="button">Rules</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-questions" type="button">Questions</button></li>
                </ul>
                <div class="tab-content pt-3">
                    <div class="tab-pane fade show active" id="tab-basic">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Exam name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" required>
                                    @foreach(['draft','scheduled','published','closed','archived'] as $st)
                                        <option value="{{ $st }}">{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <select name="exam_category_id" class="form-select">
                                    <option value="">Optional</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Syllabus</label>
                                <select name="syllabus_id" class="form-select">
                                    <option value="">Optional</option>
                                    @foreach($syllabuses as $syllabus)
                                        <option value="{{ $syllabus->id }}">{{ $syllabus->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Duration (min)</label>
                                <input type="number" name="duration_minutes" class="form-control" value="60" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pass marks</label>
                                <input type="number" step="0.25" name="pass_marks" class="form-control" value="0" min="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Max attempts</label>
                                <input type="number" name="max_attempts" class="form-control" value="1" min="1" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Access</label>
                                <select name="is_free" class="form-select">
                                    <option value="1">Free</option>
                                    <option value="0">Paid / Package</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Starts at</label>
                                <input type="datetime-local" name="starts_at" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ends at</label>
                                <input type="datetime-local" name="ends_at" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subjects</label>
                                <select name="subject_ids[]" id="exam-subjects" class="form-select" multiple>
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }} ({{ $subject->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Question mode</label>
                                <select name="question_mode" id="question-mode" class="form-select" required>
                                    <option value="fixed">Fixed questions</option>
                                    <option value="random">Random distribution</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-rules">
                        <div class="rule-grid">
                            <div class="section-title">Scoring</div>
                            <div class="row g-3">
                                <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" id="r-neg" name="rules[negative_marking]" value="1"><label class="form-check-label" for="r-neg">Negative marking</label></div></div>
                                <div class="col-md-3"><label class="form-label">Negative marks</label><input type="number" step="0.25" class="form-control" name="rules[negative_marks]" value="0"></div>
                                <div class="col-md-3"><label class="form-label">Marks / correct</label><input type="number" step="0.25" class="form-control" name="rules[marks_per_correct]" value="1"></div>
                                <div class="col-md-3"><label class="form-label">Unanswered marks</label><input type="number" step="0.25" class="form-control" name="rules[unanswered_marks]" value="0"></div>
                            </div>

                            <div class="section-title">Question / navigation</div>
                            <div class="row">
                                @foreach([
                                    'shuffle_questions' => 'Shuffle questions',
                                    'shuffle_options' => 'Shuffle options',
                                    'allow_previous_navigation' => 'Allow previous navigation',
                                    'allow_question_review' => 'Allow review',
                                    'allow_answer_modification' => 'Allow answer modification',
                                    'allow_bookmarking' => 'Allow bookmarking',
                                    'auto_save_answers' => 'Auto-save answers',
                                ] as $key => $label)
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input rule-bool" type="checkbox" id="r-{{ $key }}" data-key="{{ $key }}" @checked(in_array($key, ['shuffle_questions','shuffle_options','allow_previous_navigation','allow_question_review','allow_answer_modification','allow_bookmarking','auto_save_answers']))>
                                            <label class="form-check-label" for="r-{{ $key }}">{{ $label }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="section-title">Time & submission</div>
                            <div class="row g-3">
                                <div class="col-md-3"><label class="form-label">Grace seconds</label><input type="number" class="form-control" name="rules[submission_grace_seconds]" value="5"></div>
                                <div class="col-md-3"><div class="form-check mt-4"><input class="form-check-input rule-bool" type="checkbox" id="r-auto-exp" data-key="auto_submit_on_expiry" checked><label class="form-check-label" for="r-auto-exp">Auto-submit on expiry</label></div></div>
                                <div class="col-md-3"><div class="form-check mt-4"><input class="form-check-input rule-bool" type="checkbox" id="r-manual" data-key="allow_manual_submit" checked><label class="form-check-label" for="r-manual">Manual submit</label></div></div>
                                <div class="col-md-3"><div class="form-check mt-4"><input class="form-check-input rule-bool" type="checkbox" id="r-auto" data-key="allow_auto_submit" checked><label class="form-check-label" for="r-auto">Allow auto submit</label></div></div>
                            </div>

                            <div class="section-title">Proctoring policy (enforced in Phase 6)</div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Violation policy</label>
                                    <select name="rules[violation_policy]" class="form-select">
                                        <option value="log_only">Log only</option>
                                        <option value="warning" selected>Warning</option>
                                        <option value="warning_after_first">Warning after first</option>
                                        <option value="auto_submit_immediately">Auto submit immediately</option>
                                        <option value="auto_submit_after_max">Auto submit after max</option>
                                    </select>
                                </div>
                                <div class="col-md-2"><label class="form-label">Max violations</label><input type="number" class="form-control" name="rules[max_violations]" value="3"></div>
                                <div class="col-md-2"><label class="form-label">Focus grace (s)</label><input type="number" class="form-control" name="rules[focus_loss_grace_seconds]" value="3"></div>
                                <div class="col-md-4 d-flex align-items-end gap-3">
                                    <div class="form-check"><input class="form-check-input rule-bool" type="checkbox" id="r-cam" data-key="require_camera"><label class="form-check-label" for="r-cam">Camera</label></div>
                                    <div class="form-check"><input class="form-check-input rule-bool" type="checkbox" id="r-mic" data-key="require_microphone"><label class="form-check-label" for="r-mic">Mic</label></div>
                                    <div class="form-check"><input class="form-check-input rule-bool" type="checkbox" id="r-fs" data-key="require_fullscreen"><label class="form-check-label" for="r-fs">Fullscreen</label></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-questions">
                        <div id="fixed-box" class="mode-box">
                            <label class="form-label">Fixed question set</label>
                            <select id="exam-questions" class="form-select" multiple>
                                @foreach($questions as $question)
                                    <option value="{{ $question->id }}" data-marks="{{ $question->default_marks }}">
                                        #{{ $question->id }} [{{ $question->type }}/{{ $question->difficulty }}] {{ \Illuminate\Support\Str::limit($question->question_text, 70) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="small text-muted mt-1">Selected questions stay fixed for every student.</div>
                        </div>
                        <div id="random-box" class="mode-box d-none">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>Random distribution rules</strong>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-add-rule">Add rule</button>
                            </div>
                            <div id="question-rules-wrap"></div>
                            <div class="small text-muted">Each student gets a different set; totals stay consistent from these rules.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success" style="background:#1f8a70;border:0;">Save Exam</button>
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
const subjects = @json($subjects);

function ruleRow(data = {}) {
    const subjectOpts = subjects.map(s => `<option value="${s.id}" ${String(data.subject_id||'')===String(s.id)?'selected':''}>${s.name}</option>`).join('');
    return `<div class="q-rule-row">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label small">Subject</label><select class="form-select form-select-sm qr-subject"><option value="">Any</option>${subjectOpts}</select></div>
            <div class="col-md-2"><label class="form-label small">Chapter ID</label><input type="number" class="form-control form-control-sm qr-chapter" value="${data.chapter_id||''}"></div>
            <div class="col-md-2"><label class="form-label small">Topic ID</label><input type="number" class="form-control form-control-sm qr-topic" value="${data.topic_id||''}"></div>
            <div class="col-md-2"><label class="form-label small">Difficulty</label>
                <select class="form-select form-select-sm qr-diff">
                    <option value="">Any</option>
                    ${['easy','medium','hard'].map(d => `<option value="${d}" ${data.difficulty===d?'selected':''}>${d}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small">Count</label><input type="number" min="1" class="form-control form-control-sm qr-count" value="${data.question_count||1}"></div>
            <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-rule">×</button></div>
        </div>
    </div>`;
}

function toLocalInput(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

$(function () {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('exam-modal'));
    $('#exam-subjects,#exam-questions').select2({ theme: 'bootstrap-5', width: '100%', dropdownParent: $('#exam-modal') });

    function toggleMode() {
        const mode = $('#question-mode').val();
        $('#fixed-box').toggleClass('d-none', mode !== 'fixed');
        $('#random-box').toggleClass('d-none', mode !== 'random');
    }
    $('#question-mode').on('change', toggleMode);
    $('#btn-add-rule').on('click', () => $('#question-rules-wrap').append(ruleRow()));
    $(document).on('click', '.btn-remove-rule', function () { $(this).closest('.q-rule-row').remove(); });

    const table = StudyAidAdmin.initDataTable('#exams-table', {
        ajax: {
            url: '{{ route('admin.exams.data') }}',
            data: (d) => {
                d.status = $('#filter-status').val();
                d.exam_category_id = $('#filter-category').val();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'name' },
            { data: 'question_mode' },
            { data: 'total_questions' },
            { data: 'duration_minutes' },
            { data: 'status', render: StudyAidAdmin.statusBadge },
            { data: 'id', orderable: false, searchable: false, render: StudyAidAdmin.actionButtons },
        ],
    });
    $('#filter-status,#filter-category').on('change', () => table.ajax.reload());

    function resetForm() {
        $('#exam-form')[0].reset();
        $('[name=id]').val('');
        $('#exam-subjects,#exam-questions').val(null).trigger('change');
        $('#question-rules-wrap').html(ruleRow());
        $('.rule-bool').each(function () {
            const key = $(this).data('key');
            const defaultsOn = ['shuffle_questions','shuffle_options','allow_previous_navigation','allow_question_review','allow_answer_modification','allow_bookmarking','auto_save_answers','auto_submit_on_expiry','allow_manual_submit','allow_auto_submit'];
            $(this).prop('checked', defaultsOn.includes(key));
        });
        $('#r-neg').prop('checked', false);
        toggleMode();
    }

    function collectRules() {
        const rules = {
            negative_marking: $('#r-neg').is(':checked'),
            negative_marks: Number($('[name="rules[negative_marks]"]').val() || 0),
            marks_per_correct: Number($('[name="rules[marks_per_correct]"]').val() || 1),
            unanswered_marks: Number($('[name="rules[unanswered_marks]"]').val() || 0),
            submission_grace_seconds: Number($('[name="rules[submission_grace_seconds]"]').val() || 5),
            violation_policy: $('[name="rules[violation_policy]"]').val(),
            max_violations: Number($('[name="rules[max_violations]"]').val() || 3),
            focus_loss_grace_seconds: Number($('[name="rules[focus_loss_grace_seconds]"]').val() || 3),
            duration_minutes: Number($('[name=duration_minutes]').val() || 60),
            max_attempts: Number($('[name=max_attempts]').val() || 1),
            pass_marks: Number($('[name=pass_marks]').val() || 0),
        };
        $('.rule-bool').each(function () {
            rules[$(this).data('key')] = $(this).is(':checked');
        });
        return rules;
    }

    function collectQuestionRules() {
        const rows = [];
        $('#question-rules-wrap .q-rule-row').each(function () {
            rows.push({
                subject_id: $(this).find('.qr-subject').val() || null,
                chapter_id: $(this).find('.qr-chapter').val() || null,
                topic_id: $(this).find('.qr-topic').val() || null,
                difficulty: $(this).find('.qr-diff').val() || null,
                question_count: Number($(this).find('.qr-count').val() || 1),
            });
        });
        return rows;
    }

    $('#btn-create').on('click', function () {
        resetForm();
        $('#exam-modal-title').text('Create Exam');
        modal.show();
    });

    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        $.get(`/admin/exams/${id}`).done(function (res) {
            const e = res.data;
            resetForm();
            $('[name=id]').val(e.id);
            $('[name=name]').val(e.name);
            $('[name=status]').val(e.status);
            $('[name=exam_category_id]').val(e.exam_category_id || '');
            $('[name=syllabus_id]').val(e.syllabus_id || '');
            $('[name=description]').val(e.description || '');
            $('[name=duration_minutes]').val(e.duration_minutes);
            $('[name=pass_marks]').val(e.pass_marks);
            $('[name=max_attempts]').val(e.max_attempts);
            $('[name=is_free]').val(e.is_free ? '1' : '0');
            $('[name=starts_at]').val(toLocalInput(e.starts_at));
            $('[name=ends_at]').val(toLocalInput(e.ends_at));
            $('[name=question_mode]').val(e.question_mode);
            $('#exam-subjects').val((e.subjects || []).map(s => String(s.id))).trigger('change');
            $('#exam-questions').val((e.question_ids || []).map(String)).trigger('change');

            if (e.rules) {
                $('#r-neg').prop('checked', !!e.rules.negative_marking);
                $('[name="rules[negative_marks]"]').val(e.rules.negative_marks);
                $('[name="rules[marks_per_correct]"]').val(e.rules.marks_per_correct);
                $('[name="rules[unanswered_marks]"]').val(e.rules.unanswered_marks);
                $('[name="rules[submission_grace_seconds]"]').val(e.rules.submission_grace_seconds);
                $('[name="rules[violation_policy]"]').val(e.rules.violation_policy);
                $('[name="rules[max_violations]"]').val(e.rules.max_violations);
                $('[name="rules[focus_loss_grace_seconds]"]').val(e.rules.focus_loss_grace_seconds);
                $('.rule-bool').each(function () {
                    const key = $(this).data('key');
                    $(this).prop('checked', !!e.rules[key]);
                });
            }

            $('#question-rules-wrap').empty();
            if ((e.question_rules || []).length) {
                e.question_rules.forEach(r => $('#question-rules-wrap').append(ruleRow(r)));
            } else {
                $('#question-rules-wrap').append(ruleRow());
            }
            toggleMode();
            $('#exam-modal-title').text('Edit Exam');
            modal.show();
        });
    });

    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        if (!confirm('Delete this exam?')) return;
        $.ajax({
            url: `/admin/exams/${id}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': StudyAidAdmin.csrf(), Accept: 'application/json' },
        }).done(function (res) {
            StudyAidAdmin.notify('success', res.message || 'Deleted');
            table.ajax.reload(null, false);
        }).fail(function (xhr) {
            StudyAidAdmin.notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Delete failed');
        });
    });

    $('#exam-form').on('submit', function (e) {
        e.preventDefault();
        const id = $('[name=id]').val();
        const mode = $('[name=question_mode]').val();
        const payload = {
            name: $('[name=name]').val(),
            status: $('[name=status]').val(),
            exam_category_id: $('[name=exam_category_id]').val() || null,
            syllabus_id: $('[name=syllabus_id]').val() || null,
            description: $('[name=description]').val(),
            duration_minutes: Number($('[name=duration_minutes]').val()),
            pass_marks: Number($('[name=pass_marks]').val() || 0),
            max_attempts: Number($('[name=max_attempts]').val()),
            is_free: $('[name=is_free]').val() === '1',
            starts_at: $('[name=starts_at]').val() || null,
            ends_at: $('[name=ends_at]').val() || null,
            question_mode: mode,
            subject_ids: ($('#exam-subjects').val() || []).map(Number),
            rules: collectRules(),
            question_ids: mode === 'fixed' ? ($('#exam-questions').val() || []).map(Number) : [],
            question_rules: mode === 'random' ? collectQuestionRules() : [],
        };

        $.ajax({
            url: id ? `/admin/exams/${id}` : '{{ route('admin.exams.store') }}',
            method: id ? 'PUT' : 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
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
