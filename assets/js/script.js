/* =====================================================
   BookEasy - JavaScript
   1. Mobile menu toggle
   2. Client-side form validation (PHP validates again on the server)
   3. Confirmation popups for delete / cancel / reject buttons
   ===================================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ---------- 1. Mobile menu ----------
    var toggle = document.getElementById('navToggle');
    var links = document.getElementById('navLinks');
    if (toggle && links) {
        toggle.addEventListener('click', function () {
            links.classList.toggle('open');
        });
    }

    // ---------- 2. Form validation ----------
    // Any <form class="validate-form"> is checked before it is sent to PHP.
    var forms = document.querySelectorAll('.validate-form');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!validateForm(form)) {
                event.preventDefault(); // stop the form from submitting
            }
        });
    });

    // ---------- 3. Confirmation popups ----------
    // Any button with data-confirm="message" asks the user first.
    document.querySelectorAll('[data-confirm]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            if (!confirm(btn.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});

// Checks every field inside the form and shows error messages under wrong fields
function validateForm(form) {
    var isValid = true;

    // Remove old error messages first
    form.querySelectorAll('.field-error').forEach(function (el) { el.remove(); });
    form.querySelectorAll('.invalid').forEach(function (el) { el.classList.remove('invalid'); });

    form.querySelectorAll('input, select, textarea').forEach(function (field) {
        if (field.type === 'hidden') return;
        var value = field.value.trim();
        var message = '';

        if (field.hasAttribute('required') && value === '') {
            message = 'This field is required.';
        } else if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            message = 'Please enter a valid email address.';
        } else if (field.dataset.minlength && value.length < parseInt(field.dataset.minlength, 10)) {
            message = 'Must be at least ' + field.dataset.minlength + ' characters.';
        } else if (field.dataset.match) {
            var other = form.querySelector('[name="' + field.dataset.match + '"]');
            if (other && other.value !== field.value) {
                message = 'Passwords do not match.';
            }
        } else if (field.type === 'date' && field.min && value !== '' && value < field.min) {
            message = 'Please choose today or a future date.';
        } else if (field.type === 'number' && value !== '' && field.min !== '' && parseFloat(value) < parseFloat(field.min)) {
            message = 'Value must be at least ' + field.min + '.';
        }

        if (message !== '') {
            isValid = false;
            field.classList.add('invalid');
            var error = document.createElement('span');
            error.className = 'field-error';
            error.textContent = message;
            field.insertAdjacentElement('afterend', error);
        }
    });

    return isValid;
}
