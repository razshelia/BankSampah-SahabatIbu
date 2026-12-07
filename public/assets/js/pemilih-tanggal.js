(function () {
    'use strict';

    function pasangPemilihTanggal() {
        document.querySelectorAll('input[type="date"]').forEach(function (input) {
            input.addEventListener('click', function () {
                if (typeof input.showPicker === 'function') {
                    try {
                        input.showPicker();
                        return;
                    } catch (error) {
                        input.focus();
                        return;
                    }
                }

                input.focus();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangPemilihTanggal, { once: true });
    } else {
        pasangPemilihTanggal();
    }
})();
