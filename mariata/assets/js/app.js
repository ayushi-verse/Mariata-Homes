// Mariata Homes – small progressive enhancements (the site works without JavaScript).
document.addEventListener('DOMContentLoaded', () => {
    // Age is calculated live from the date of birth (it is never stored).
    document.querySelectorAll('[data-age-target]').forEach((dob) => {
        const out = document.getElementById(dob.dataset.ageTarget);
        const update = () => {
            if (!dob.value) { out.value = ''; return; }
            const b = new Date(dob.value), t = new Date();
            let age = t.getFullYear() - b.getFullYear();
            if (t.getMonth() < b.getMonth() || (t.getMonth() === b.getMonth() && t.getDate() < b.getDate())) age--;
            out.value = age >= 0 ? age : '';
        };
        dob.addEventListener('input', update);
    });

    // Photo preview before upload.
    document.querySelectorAll('input[type=file][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const box = document.getElementById(input.dataset.preview);
            const file = input.files[0];
            if (!file) return;
            const msg = input.closest('div').querySelector('.js-photo-error') || Object.assign(document.createElement('p'), { className: 'field-error js-photo-error' });
            if (file.size > 2 * 1024 * 1024) {           // quick check in the browser; PHP checks again
                msg.textContent = 'The photograph must be 2 MB or smaller.';
                input.closest('div').appendChild(msg);
                input.value = '';
                return;
            }
            msg.remove();
            box.innerHTML = '';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = 'Selected photograph';
            box.appendChild(img);
        });
    });

    // Illness cards: show the notes box when ticked.
    document.querySelectorAll('.illness input[type=checkbox]').forEach((cb) => {
        cb.addEventListener('change', () => cb.closest('.illness').classList.toggle('is-on', cb.checked));
    });

    // Show / hide password.
    document.querySelectorAll('.pw-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const f = document.getElementById(btn.dataset.target);
            f.type = f.type === 'password' ? 'text' : 'password';
            btn.textContent = f.type === 'password' ? 'Show' : 'Hide';
        });
    });

    // Delete confirmation dialog.
    const dlg = document.getElementById('deleteDialog');
    if (dlg) {
        document.querySelectorAll('[data-delete]').forEach((btn) => {
            btn.addEventListener('click', () => {
                dlg.querySelector('[name=id]').value = btn.dataset.id;
                dlg.querySelector('[name=kind]').value = btn.dataset.kind;
                dlg.querySelector('[data-name]').textContent = btn.dataset.name;
                dlg.querySelector('[data-detail]').hidden = btn.dataset.kind !== 'client';
                dlg.showModal();
            });
        });
        dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());
    }
});
