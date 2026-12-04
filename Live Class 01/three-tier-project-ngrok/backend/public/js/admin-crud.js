window.StudyAidAdmin = (function ($) {
  function csrf() {
    return $('meta[name="csrf-token"]').attr('content');
  }

  function notify(type, message) {
    if (window.flasher && typeof window.flasher[type] === 'function') {
      window.flasher[type](message);
      return;
    }
    alert(message);
  }

  function fieldErrors(errors) {
    if (!errors) return 'Request failed.';
    const first = Object.values(errors)[0];
    return Array.isArray(first) ? first[0] : String(first);
  }

  function getModal(selector) {
    const el = document.querySelector(selector);
    return bootstrap.Modal.getOrCreateInstance(el);
  }

  function initDataTable(selector, options) {
    return $(selector).DataTable({
      processing: true,
      serverSide: true,
      pageLength: 10,
      order: [[0, 'desc']],
      ...options,
    });
  }

  function bindModalForm(config) {
    const $form = $(config.form);
    const $title = $(config.title);
    const modal = getModal(config.modal);

    $(config.createBtn).on('click', function () {
      $form[0].reset();
      $form.find('[name="id"]').val('');
      $title.text(config.createTitle || 'Create');
      if (typeof config.onCreateOpen === 'function') config.onCreateOpen($form);
      modal.show();
    });

    $(document).on('click', config.editBtn, function () {
      const id = $(this).data('id');
      $.get(config.showUrl(id))
        .done(function (res) {
          const row = res.data || res;
          $form[0].reset();
          $form.find('[name="id"]').val(row.id);
          $title.text(config.editTitle || 'Edit');
          if (typeof config.onEditFill === 'function') {
            config.onEditFill($form, row);
          }
          modal.show();
        })
        .fail(function () {
          notify('error', 'Unable to load record.');
        });
    });

    $form.on('submit', function (e) {
      e.preventDefault();
      const id = $form.find('[name="id"]').val();
      const isEdit = Boolean(id);
      const payload = typeof config.serialize === 'function'
        ? config.serialize($form)
        : Object.fromEntries(new FormData($form[0]).entries());

      $.ajax({
        url: isEdit ? config.updateUrl(id) : config.storeUrl,
        method: isEdit ? 'PUT' : 'POST',
        data: JSON.stringify(payload),
        contentType: 'application/json',
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
      })
        .done(function (res) {
          notify('success', res.message || 'Saved.');
          modal.hide();
          if (config.table) config.table.ajax.reload(null, false);
        })
        .fail(function (xhr) {
          const body = xhr.responseJSON || {};
          notify(
            'error',
            body.message === 'Validation failed.'
              ? fieldErrors(body.errors)
              : (body.message || 'Save failed.')
          );
        });
    });

    $(document).on('click', config.deleteBtn, function () {
      const id = $(this).data('id');
      if (!window.confirm('Delete this record?')) return;

      $.ajax({
        url: config.destroyUrl(id),
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
      })
        .done(function (res) {
          notify('success', res.message || 'Deleted.');
          if (config.table) config.table.ajax.reload(null, false);
        })
        .fail(function (xhr) {
          notify('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Delete failed.');
        });
    });
  }

  function statusBadge(status) {
    const cls = status === 'active' ? 'success' : 'secondary';
    return `<span class="badge text-bg-${cls}">${status}</span>`;
  }

  function actionButtons(id) {
    return `
      <button type="button" class="btn btn-sm btn-outline-primary btn-edit" data-id="${id}"><i class="bi bi-pencil"></i></button>
      <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="${id}"><i class="bi bi-trash"></i></button>
    `;
  }

  return { initDataTable, bindModalForm, statusBadge, actionButtons, notify, csrf };
})(jQuery);
