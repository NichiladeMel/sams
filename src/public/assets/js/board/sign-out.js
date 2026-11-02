document.addEventListener('click', function (event) {
    var link = event.target.closest('[data-sign-out]');
    if (!link) {
        return;
    }

    event.preventDefault();

    fetch('/api/auth/logout', { method: 'POST' })
        .finally(function () {
            window.location.href = '/login';
        });
});