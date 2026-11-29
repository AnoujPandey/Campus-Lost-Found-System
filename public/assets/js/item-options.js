// Show and require manual entry only when Other is selected.
// Without JavaScript the inputs remain visible and PHP still validates them.
document.querySelectorAll('[data-custom-choice]').forEach(function (select) {
    const kind = select.name.replace('_id', '');
    const field = document.getElementById('custom_' + kind + '_field');
    const input = document.getElementById('custom_' + kind);

    function update() {
        const isOther = select.value === 'other';
        field.hidden = !isOther;
        input.disabled = !isOther;
        input.required = isOther;
    }

    select.addEventListener('change', update);
    update();
});
