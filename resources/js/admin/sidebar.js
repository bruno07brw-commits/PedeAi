function initializeAdminSidebar() {
    const navigation = document.querySelector("[data-admin-navigation]");

    if (!navigation) return;

    const sidebar = document.getElementById("admin-sidebar");

    const overlay = document.getElementById("admin-sidebar-overlay");

    const openButton = document.getElementById("admin-menu-button");

    const closeButton = document.getElementById("admin-sidebar-close");

    if (!sidebar || !overlay || !openButton || !closeButton) {
        return;
    }

    const desktop = window.matchMedia("(min-width: 1024px)");

    let isOpen = false;

    function openMenu() {
        if (desktop.matches || isOpen) return;

        isOpen = true;

        sidebar.inert = false;

        sidebar.classList.add("is-open");

        overlay.hidden = false;

        document.body.classList.add("admin-menu-open");

        openButton.setAttribute("aria-expanded", "true");

        closeButton.focus();
    }

    function closeMenu(restoreFocus = true) {
        const wasOpen = isOpen;

        isOpen = false;

        if (wasOpen && restoreFocus && !desktop.matches) {
            openButton.focus();
        }

        sidebar.classList.remove("is-open");

        overlay.hidden = true;

        document.body.classList.remove("admin-menu-open");

        openButton.setAttribute("aria-expanded", "false");

        sidebar.inert = !desktop.matches;
    }

    function synchronizeLayout() {
        closeMenu(false);

        sidebar.inert = !desktop.matches;
    }

    openButton.addEventListener("click", openMenu);

    closeButton.addEventListener("click", () => {
        closeMenu();
    });

    overlay.addEventListener("click", () => {
        closeMenu();
    });

    document.addEventListener("keydown", (event) => {
        if (!isOpen) return;

        if (event.key === "Escape") {
            closeMenu();
        }

        if (event.key === "Tab") {
            const focusable = Array.from(
                sidebar.querySelectorAll("a[href], button:not([disabled])"),
            ).filter((element) => element.getClientRects().length);

            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (!sidebar.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    desktop.addEventListener("change", synchronizeLayout);

    synchronizeLayout();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeAdminSidebar);
} else {
    initializeAdminSidebar();
}
