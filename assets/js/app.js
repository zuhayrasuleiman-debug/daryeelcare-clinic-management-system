// assets/js/app.js — small helpers used on many pages

document.addEventListener('DOMContentLoaded', function () {
    // 1. Ask "Are you sure?" before a form with data-confirm is sent
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // 2. Quick search: type in an input with data-filter="tableId" to hide rows that do not match
    document.querySelectorAll('input[data-filter]').forEach(function (input) {
        var table = document.getElementById(input.dataset.filter);
        if (!table) return;
        input.addEventListener('input', function () {
            var text = input.value.toLowerCase();
            table.querySelectorAll('tr[data-row]').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(text) === -1 ? 'none' : '';
            });
        });
    });
});
