// "12 / 70 characters" under a field with a maxlength. data-char-count names the element holding
// the number, in a child marked data-char-count-value.
document.querySelectorAll('[data-char-count]').forEach((field) => {
    const value = document.getElementById(field.dataset.charCount)?.querySelector('[data-char-count-value]');
    if (!value) {
        return;
    }

    const show = () => {
        value.textContent = String(field.value.length);
    };

    field.addEventListener('input', show);
    show();
});
