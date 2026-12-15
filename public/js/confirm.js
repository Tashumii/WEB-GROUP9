(function () {
    'use strict';

    // Proper in-app confirmation dialog (no native window.confirm/alert).
    // Returns a Promise<boolean>. Builds a Bootstrap modal dynamically; text
    // is set via textContent so it is safe from HTML injection.
    function appConfirm(message, options) {
        options = options || {};
        var title = options.title || 'Confirm';
        var confirmText = options.confirmText || 'Confirm';
        var cancelText = options.cancelText || 'Cancel';
        var danger = !!options.danger;
        var okClass = danger ? 'btn-danger' : 'btn-primary';

        return new Promise(function (resolve) {
            var modalEl = document.createElement('div');
            modalEl.className = 'modal fade';
            modalEl.setAttribute('tabindex', '-1');
            modalEl.setAttribute('role', 'dialog');
            modalEl.setAttribute('aria-modal', 'true');
            modalEl.setAttribute('aria-labelledby', 'appConfirmTitle');

            var dialog = document.createElement('div');
            dialog.className = 'modal-dialog modal-dialog-centered';
            var content = document.createElement('div');
            content.className = 'modal-content';

            var header = document.createElement('div');
            header.className = 'modal-header';
            var titleEl = document.createElement('h5');
            titleEl.className = 'modal-title';
            titleEl.id = 'appConfirmTitle';
            titleEl.textContent = title;
            var closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'btn-close';
            closeBtn.setAttribute('aria-label', 'Close');
            closeBtn.setAttribute('data-bs-dismiss', 'modal');
            header.appendChild(titleEl);
            header.appendChild(closeBtn);

            var body = document.createElement('div');
            body.className = 'modal-body';
            body.textContent = message;

            var footer = document.createElement('div');
            footer.className = 'modal-footer';
            var cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-secondary';
            cancelBtn.setAttribute('data-bs-dismiss', 'modal');
            cancelBtn.textContent = cancelText;
            var okBtn = document.createElement('button');
            okBtn.type = 'button';
            okBtn.className = 'btn ' + okClass;
            okBtn.textContent = confirmText;
            footer.appendChild(cancelBtn);
            footer.appendChild(okBtn);

            content.appendChild(header);
            content.appendChild(body);
            content.appendChild(footer);
            dialog.appendChild(content);
            modalEl.appendChild(dialog);
            document.body.appendChild(modalEl);

            var modal = null;
            var resolved = false;

            function removeEl() {
                if (modalEl.parentNode) modalEl.parentNode.removeChild(modalEl);
            }

            function done(result) {
                if (resolved) return;
                resolved = true;
                if (modal) { modal.hide(); } else { removeEl(); }
                resolve(result);
            }

            okBtn.addEventListener('click', function () { done(true); });

            if (window.bootstrap && window.bootstrap.Modal) {
                modal = new window.bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: true });
                // user cancels/closes without confirming -> false; also remove element
                modalEl.addEventListener('hidden.bs.modal', function () { done(false); removeEl(); });
                modal.show();
            } else {
                // Fallback without Bootstrap: never use native dialogs.
                modalEl.classList.add('d-block');
                modalEl.style.background = 'rgba(0,0,0,.5)';
                modalEl.style.position = 'fixed';
                modalEl.style.inset = '0';
                modalEl.style.zIndex = '1055';
                cancelBtn.addEventListener('click', function () { done(false); });
                closeBtn.addEventListener('click', function () { done(false); });
            }
        });
    }

    window.appConfirm = appConfirm;
})();
