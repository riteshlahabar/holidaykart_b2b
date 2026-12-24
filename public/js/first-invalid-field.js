// After a failed submit, scroll to the first invalid field and focus it.
document.addEventListener('DOMContentLoaded', function () {
    var field = document.querySelector('.is-invalid');
    if (!field) { return; }
    field.scrollIntoView({ behavior: 'smooth', block: 'center' });
    field.focus({ preventScroll: true });
});
