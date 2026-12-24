// Icons and sidebar toggle for the vendor panel.
document.addEventListener('DOMContentLoaded', function () {
    var parts = document.querySelectorAll('.sidebar-wrapper, .page-header');
    var smallScreen = window.matchMedia('(max-width: 1199px)');

    function setClosed(closed) {
        parts.forEach(function (part) { part.classList.toggle('close_icon', closed); });
    }

    if (window.feather) { window.feather.replace(); }

    // On a phone the sidebar covers the page, so it starts closed.
    setClosed(smallScreen.matches);
    smallScreen.addEventListener('change', function (event) { setClosed(event.matches); });

    document.querySelectorAll('.toggle-sidebar').forEach(function (button) {
        button.addEventListener('click', function () {
            setClosed(!parts[0].classList.contains('close_icon'));
        });
    });

    var body = document.querySelector('.page-body');
    if (body) {
        body.addEventListener('click', function () {
            if (smallScreen.matches) { setClosed(true); }
        });
    }
});
