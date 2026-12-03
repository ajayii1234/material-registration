// Shows or hides the value of a password input so people can check what they typed.
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-password-toggle]');

    if (!button) {
        return;
    }

    var input = document.getElementById(button.getAttribute('data-password-toggle'));

    if (!input) {
        return;
    }

    var show = input.type === 'password';

    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', show ? 'true' : 'false');
    button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    button.setAttribute('title', show ? 'Hide password' : 'Show password');
});
