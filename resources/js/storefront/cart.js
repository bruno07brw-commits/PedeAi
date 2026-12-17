function initializeCartLayout() {
    const drawer = document.getElementById("drawer");
    const overlay = document.getElementById("overlay");
    const header = document.querySelector("#topo > header");

    if (!drawer || !overlay || !header) return;

    const desktop = window.matchMedia("(min-width: 1200px)");

    function updateHeaderHeight() {
        const height = Math.ceil(header.getBoundingClientRect().height);

        document.documentElement.style.setProperty(
            "--storefront-sticky-top",
            `${height + 16}px`,
        );
    }

    function syncLayout() {
        updateHeaderHeight();

        if (desktop.matches) {
            drawer.classList.remove("translate-x-full");
            drawer.setAttribute("aria-hidden", "false");
            drawer.setAttribute("role", "complementary");
            drawer.removeAttribute("aria-modal");
            drawer.inert = false;

            overlay.classList.add("pointer-events-none", "opacity-0");

            overlay.classList.remove("opacity-100");

            document.body.classList.remove("overflow-hidden");
        } else {
            drawer.classList.add("translate-x-full");
            drawer.setAttribute("aria-hidden", "true");
            drawer.setAttribute("role", "dialog");
            drawer.setAttribute("aria-modal", "true");
            drawer.inert = true;

            overlay.classList.add("pointer-events-none", "opacity-0");

            overlay.classList.remove("opacity-100");

            document.body.classList.remove("overflow-hidden");
        }
    }

    desktop.addEventListener("change", syncLayout);

    if ("ResizeObserver" in window) {
        const observer = new ResizeObserver(updateHeaderHeight);
        observer.observe(header);
    }

    syncLayout();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeCartLayout);
} else {
    initializeCartLayout();
}
