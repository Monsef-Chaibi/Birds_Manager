import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.addEventListener('admin-toast', (event) => {
    Swal.fire({
        toast: true,
        position: document.documentElement.dir === 'rtl' ? 'top-start' : 'top-end',
        icon: event.detail.type,
        title: event.detail.message,
        showConfirmButton: false,
        timer: 3200,
        timerProgressBar: true,
    });
});

const pendingClicks = new WeakSet();
const approvedClicks = new WeakSet();
const pendingForms = new WeakSet();
const approvedForms = new WeakSet();

function showConfirmation(element) {
    return Swal.fire({
        title: element.dataset.swalConfirm,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: document.documentElement.dataset.swalConfirmButton,
        cancelButtonText: document.documentElement.dataset.swalCancelButton,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        reverseButtons: document.documentElement.dir === 'rtl',
        focusCancel: true,
    });
}

document.addEventListener('click', async (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const trigger = event.target.closest('button[data-swal-confirm], a[data-swal-confirm]');

    if (!trigger) {
        return;
    }

    if (approvedClicks.delete(trigger)) {
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    if (pendingClicks.has(trigger)) {
        return;
    }

    pendingClicks.add(trigger);

    try {
        const result = await showConfirmation(trigger);

        if (result.isConfirmed) {
            approvedClicks.add(trigger);
            trigger.click();
        }
    } finally {
        pendingClicks.delete(trigger);
    }
}, true);

document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-swal-confirm')) {
        return;
    }

    if (approvedForms.delete(form)) {
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    if (pendingForms.has(form)) {
        return;
    }

    pendingForms.add(form);

    try {
        const result = await showConfirmation(form);

        if (result.isConfirmed) {
            approvedForms.add(form);

            if (event.submitter instanceof HTMLElement && event.submitter.form === form) {
                form.requestSubmit(event.submitter);
            } else {
                form.requestSubmit();
            }
        }
    } finally {
        pendingForms.delete(form);
    }
}, true);
