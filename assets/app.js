// Small helpers only: the pages work without JavaScript, this just makes the
// tables searchable, closes dialogs, and asks before a delete.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-filter]').forEach(function (box) {
    var table = document.getElementById(box.getAttribute('data-filter'));
    if (!table) return;
    box.addEventListener('input', function () {
      var needle = box.value.toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.style.display = !needle || row.textContent.toLowerCase().indexOf(needle) !== -1 ? '' : 'none';
      });
    });
  });

  document.querySelectorAll('dialog[open]').forEach(function (dlg) {
    dlg.addEventListener('click', function (event) {
      if (event.target === dlg) dlg.close();
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
    });
  });

  var flash = document.getElementById('flash');
  if (flash) setTimeout(function () { flash.style.display = 'none'; }, 4000);
});
