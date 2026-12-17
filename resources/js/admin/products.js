/**
 * PEDEAI - Gerenciamento de produtos
 * Etapa 8D.5.3
 */

function initProductCatalog() {
    const page = document.querySelector(".catalog-modern");

    if (!page) return;

    const storageKey = "pedeai-admin-products-view";

    let timer = null;
    let activeRequest = null;

    function getPreference() {
        try {
            return localStorage.getItem(storageKey);
        } catch {
            return null;
        }
    }

    function savePreference(value) {
        if (!["grid", "list"].includes(value)) return;

        try {
            localStorage.setItem(storageKey, value);
        } catch {
            // O catálogo continua funcionando sem localStorage.
        }
    }

    const currentUrl = new URL(window.location.href);
    const currentView = currentUrl.searchParams.get("view");
    const savedView = getPreference();

    if (currentView) {
        savePreference(currentView);
    } else if (savedView === "list") {
        currentUrl.searchParams.set("view", savedView);
        window.location.replace(currentUrl.toString());
        return;
    }

    function cancelPendingSearch() {
        clearTimeout(timer);

        if (activeRequest) {
            activeRequest.abort();
            activeRequest = null;
        }

        page.classList.remove("is-searching");
        page.removeAttribute("aria-busy");
    }

    async function updateCatalog(form) {
        cancelPendingSearch();

        const url = new URL(form.action, window.location.origin);
        const formData = new FormData(form);

        for (const [key, value] of formData.entries()) {
            if (typeof value === "string" && value.trim() !== "") {
                url.searchParams.set(key, value);
            }
        }

        const controller = new AbortController();
        activeRequest = controller;

        page.classList.add("is-searching");
        page.setAttribute("aria-busy", "true");

        const timeout = setTimeout(() => controller.abort(), 10000);

        try {
            const response = await fetch(url.toString(), {
                method: "GET",
                credentials: "same-origin",
                signal: controller.signal,
                headers: {
                    Accept: "text/html",
                },
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok) {
                throw new Error("Falha ao atualizar os produtos.");
            }

            const html = await response.text();

            if (controller.signal.aborted) return;

            const parsed = new DOMParser().parseFromString(html, "text/html");

            const newPage = parsed.querySelector(".catalog-modern");

            if (!newPage) {
                throw new Error("Catálogo não encontrado.");
            }

            const activeElement = document.activeElement;
            const focusedId = page.contains(activeElement)
                ? activeElement.id
                : null;

            const cursor =
                focusedId === "product-search"
                    ? activeElement.selectionStart
                    : null;

            page.innerHTML = newPage.innerHTML;

            window.history.replaceState(
                window.history.state,
                "",
                url.toString(),
            );

            if (focusedId) {
                const newInput = document.getElementById(focusedId);

                if (newInput) {
                    newInput.focus({ preventScroll: true });

                    if (
                        cursor !== null &&
                        typeof newInput.setSelectionRange === "function"
                    ) {
                        newInput.setSelectionRange(cursor, cursor);
                    }
                }
            }
        } catch (error) {
            if (error.name !== "AbortError") {
                console.warn("PedeAí:", error.message);

                // Alternativa caso a pesquisa dinâmica falhe.
                window.location.assign(url.toString());
            }
        } finally {
            clearTimeout(timeout);

            if (activeRequest === controller) {
                activeRequest = null;
                page.classList.remove("is-searching");
                page.removeAttribute("aria-busy");
            }
        }
    }

    // Pesquisa automática após 500 ms.
    page.addEventListener("input", (event) => {
        if (event.target.id !== "product-search") return;

        const form = event.target.closest(".catalog-filters");

        if (!form) return;

        cancelPendingSearch();

        timer = setTimeout(() => {
            updateCatalog(form);
        }, 500);
    });

    // Atualização automática dos filtros.
    page.addEventListener("change", (event) => {
        if (!event.target.matches(".catalog-filters select")) {
            return;
        }

        const form = event.target.closest(".catalog-filters");

        if (form) {
            updateCatalog(form);
        }
    });

    // Mantém o botão Filtrar funcionando.
    page.addEventListener("submit", (event) => {
        if (!event.target.matches(".catalog-filters")) return;

        event.preventDefault();

        updateCatalog(event.target);
    });

    // Salva a preferência entre grade e lista.
    page.addEventListener("click", (event) => {
        const link = event.target.closest(".catalog-view-option");

        if (!link) return;

        const url = new URL(link.href);

        savePreference(url.searchParams.get("view"));

        cancelPendingSearch();
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initProductCatalog, {
        once: true,
    });
} else {
    initProductCatalog();
}
