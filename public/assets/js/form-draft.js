(function () {
    var prefix = 'bank-sampah-form-draft:';
    var clearMeta = document.querySelector('meta[name="form-draft-clear"]');
    if (clearMeta) {
        try {
            window.sessionStorage.removeItem(prefix + clearMeta.content);
        } catch (error) {
            // Storage may be unavailable in restricted browser contexts.
        }
    }

    function fieldsFor(form) {
        return Array.prototype.filter.call(
            form.querySelectorAll('input, select, textarea'),
            function (field) {
                var type = (field.type || '').toLowerCase();
                return field.name && !['password', 'hidden', 'submit', 'button', 'reset', 'file'].includes(type);
            }
        );
    }

    document.querySelectorAll('form[data-form-draft]').forEach(function (form) {
        var key = prefix + form.getAttribute('data-form-draft');
        var fields = fieldsFor(form);

        try {
            var stored = window.sessionStorage.getItem(key);
            if (stored) {
                var draft = JSON.parse(stored);
                if (Array.isArray(draft)) {
                    draft.forEach(function (saved, index) {
                        var field = fields[index];
                        if (!field || saved.name !== field.name || saved.type !== field.type) return;

                        if (field.type === 'checkbox' || field.type === 'radio') {
                            field.checked = Boolean(saved.checked);
                        } else {
                            field.value = saved.value;
                        }
                    });
                    fields.forEach(function (field) {
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
            }
        } catch (error) {
            try {
                window.sessionStorage.removeItem(key);
            } catch (storageError) {
                // Storage may be unavailable in restricted browser contexts.
            }
        }

        function saveDraft() {
            var draft = fields.map(function (field) {
                var saved = { name: field.name, type: field.type };
                if (field.type === 'checkbox' || field.type === 'radio') {
                    saved.checked = field.checked;
                } else {
                    saved.value = field.value;
                }
                return saved;
            });

            try {
                window.sessionStorage.setItem(key, JSON.stringify(draft));
            } catch (error) {
                // Storage may be unavailable in restricted browser contexts.
            }
        }

        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);
    });
})();
