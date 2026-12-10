/* =========================================================
   GLOWCARE ADMIN — GLOBAL JS
========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    /* =================================================
       SIDEBAR TOGGLE (mobile)
    ================================================== */

    const menuToggle = document.getElementById('adminMenuToggle');
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (menuToggle && sidebar) {

        menuToggle.addEventListener('click', function () {

            sidebar.classList.toggle('show');

            if (overlay) {
                overlay.classList.toggle('show');
            }
        });
    }

    if (overlay && sidebar) {

        overlay.addEventListener('click', function () {

            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }


    /* =================================================
       CLOSE SIDEBAR WHEN CLICKING A LINK (mobile)
    ================================================== */

    if (sidebar) {

        sidebar.querySelectorAll('a').forEach(function (link) {

            link.addEventListener('click', function () {

                if (window.innerWidth <= 900) {

                    sidebar.classList.remove('show');

                    if (overlay) {
                        overlay.classList.remove('show');
                    }
                }
            });
        });
    }


    /* =================================================
       AUTO-HIDE FLASH MESSAGES
    ================================================== */

    document.querySelectorAll('.alert').forEach(function (alertEl) {

        setTimeout(function () {

            alertEl.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            alertEl.style.opacity = '0';
            alertEl.style.transform = 'translateY(-10px)';

            setTimeout(function () {
                alertEl.remove();
            }, 300);

        }, 5000);
    });

});