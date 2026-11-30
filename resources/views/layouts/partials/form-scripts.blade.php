<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }

                form.dataset.submitting = 'true';
                form.setAttribute('aria-busy', 'true');

                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
                    if (button.disabled) {
                        return;
                    }

                    button.dataset.wasEnabled = 'true';
                    button.disabled = true;
                    button.setAttribute('aria-disabled', 'true');

                    if (button.tagName === 'INPUT') {
                        button.dataset.originalValue = button.value;
                        button.value = 'Memproses...';
                    } else {
                        button.dataset.originalContent = button.innerHTML;
                        button.textContent = 'Memproses...';
                    }
                });
            });
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
                form.dataset.submitting = 'false';
                form.removeAttribute('aria-busy');

                form.querySelectorAll('[data-was-enabled="true"]').forEach(function (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-disabled');
                    button.removeAttribute('data-was-enabled');

                    if (button.tagName === 'INPUT' && button.dataset.originalValue !== undefined) {
                        button.value = button.dataset.originalValue;
                        delete button.dataset.originalValue;
                    } else if (button.dataset.originalContent !== undefined) {
                        button.innerHTML = button.dataset.originalContent;
                        delete button.dataset.originalContent;
                    }
                });
            });
        });
    });
</script>
