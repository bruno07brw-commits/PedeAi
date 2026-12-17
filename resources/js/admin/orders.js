/* ========================================
   PEDEAI - CENTRAL DE PEDIDOS EM TEMPO REAL
   ETAPA 8D.4.5
======================================== */

function initOrdersLive() {
    const page = document.getElementById("orders-live-page");

    if (!page) return;

    const endpoint = page.dataset.updatesUrl;

    const connection = document.getElementById("orders-connection");
    const connectionText = document.getElementById("orders-connection-text");

    const soundButton = document.getElementById("orders-sound-toggle");
    const soundLabel = document.getElementById("orders-sound-label");

    const refreshButton = document.getElementById("orders-refresh");
    const notifications = document.getElementById("orders-notifications");

    const INTERVAL = 10000;

    let latestId = null;
    let busy = false;
    let timer = null;
    let audioContext = null;
    let soundEnabled = false;
    let stopped = false;
    let submitting = false;

    /* Preferências */

    try {
        soundEnabled = localStorage.getItem("pedeai-orders-sound") === "true";
    } catch {
        soundEnabled = false;
    }

    function updateSoundButton() {
        const active = soundEnabled && audioContext?.state === "running";

        soundButton.setAttribute("aria-pressed", String(Boolean(active)));

        soundLabel.textContent = active ? "Som ativado" : "Ativar som";

        soundButton.classList.toggle("is-enabled", Boolean(active));
    }

    /* Conexão */

    function setConnection(state, message) {
        connection.dataset.state = state;
        connectionText.textContent = message;
    }

    /* Áudio */

    async function prepareAudio() {
        const AudioContextClass =
            window.AudioContext || window.webkitAudioContext;

        if (!AudioContextClass) {
            throw new Error("Áudio não suportado.");
        }

        if (!audioContext) {
            audioContext = new AudioContextClass();
        }

        if (audioContext.state === "suspended") {
            await audioContext.resume();
        }
    }

    function playNotificationSound() {
        if (
            !soundEnabled ||
            !audioContext ||
            audioContext.state !== "running"
        ) {
            return;
        }

        const start = audioContext.currentTime;

        [660, 880, 1046].forEach((frequency, index) => {
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            const time = start + index * 0.17;

            oscillator.type = "sine";
            oscillator.frequency.value = frequency;

            gain.gain.setValueAtTime(0.001, time);

            gain.gain.exponentialRampToValueAtTime(0.12, time + 0.025);

            gain.gain.exponentialRampToValueAtTime(0.001, time + 0.22);

            oscillator.connect(gain);
            gain.connect(audioContext.destination);

            oscillator.start(time);
            oscillator.stop(time + 0.24);

            oscillator.onended = () => {
                oscillator.disconnect();
                gain.disconnect();
            };
        });
    }

    soundButton.addEventListener("click", async () => {
        const active = soundEnabled && audioContext?.state === "running";

        if (active) {
            soundEnabled = false;
        } else {
            try {
                await prepareAudio();

                soundEnabled = true;

                playNotificationSound();
            } catch {
                soundEnabled = false;

                showNotification(
                    "Áudio indisponível",
                    "Não foi possível ativar o som.",
                    "warning",
                );
            }
        }

        try {
            localStorage.setItem("pedeai-orders-sound", String(soundEnabled));
        } catch {
            // A preferência continua válida nesta página.
        }

        updateSoundButton();
    });

    /* Notificações */

    function showNotification(title, message, type = "success") {
        const toast = document.createElement("div");

        toast.className = `orders-toast orders-toast--${type}`;

        const content = document.createElement("div");

        content.className = "orders-toast-content";

        const heading = document.createElement("strong");

        heading.textContent = title;

        const description = document.createElement("p");

        description.textContent = message;

        const close = document.createElement("button");

        close.type = "button";
        close.className = "orders-toast-close";
        close.textContent = "×";

        close.setAttribute("aria-label", "Fechar notificação");

        content.append(heading, description);

        toast.append(content, close);

        notifications.appendChild(toast);

        close.addEventListener("click", () => {
            toast.remove();
        });

        while (notifications.children.length > 3) {
            notifications.firstElementChild.remove();
        }

        window.setTimeout(() => {
            toast.remove();
        }, 8000);
    }

    /* Preservação dos formulários */

    page.addEventListener("submit", (event) => {
        queueMicrotask(() => {
            if (!event.defaultPrevented) {
                submitting = true;
            }
        });
    });

    window.addEventListener("pageshow", (event) => {
        if (event.persisted) {
            submitting = false;
            poll();
        }
    });

    function isInteracting() {
        const active = document.activeElement;

        const results = document.getElementById("orders-results-region");

        const editing =
            active &&
            active.matches('input, textarea, select, [contenteditable="true"]');

        const focusedAction = results?.contains(active);

        const openDetails = results?.querySelector("details[open]");

        return Boolean(editing || focusedAction || openDetails || submitting);
    }

    /* Requisições */

    async function request(url, accept) {
        const controller = new AbortController();

        const timeout = window.setTimeout(() => {
            controller.abort();
        }, 8000);

        try {
            const response = await fetch(url, {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store",

                headers: {
                    Accept: accept,
                    "X-Requested-With": "XMLHttpRequest",
                },

                signal: controller.signal,
            });

            if (
                response.status === 401 ||
                response.status === 403 ||
                response.redirected
            ) {
                stopped = true;

                throw new Error("SESSION_EXPIRED");
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            return accept === "application/json"
                ? await response.json()
                : await response.text();
        } finally {
            window.clearTimeout(timeout);
        }
    }

    /* Atualizar indicadores e cartões */

    async function refreshOrders() {
        if (isInteracting()) return;

        const html = await request(window.location.href, "text/html");

        const parser = new DOMParser();

        const incoming = parser.parseFromString(html, "text/html");

        const newIndicators = incoming.querySelector(".orders-indicators");

        const newResults = incoming.getElementById("orders-results-region");

        const currentIndicators = page.querySelector(".orders-indicators");

        const currentResults = document.getElementById("orders-results-region");

        if (!newIndicators || !newResults) {
            throw new Error("Resposta inválida.");
        }

        // Confere novamente, pois o usuário pode ter
        // começado a preencher um formulário.
        if (isInteracting()) return;

        if (
            currentIndicators &&
            currentIndicators.innerHTML !== newIndicators.innerHTML
        ) {
            currentIndicators.replaceChildren(...newIndicators.childNodes);
        }

        if (
            currentResults &&
            currentResults.innerHTML !== newResults.innerHTML
        ) {
            currentResults.replaceChildren(...newResults.childNodes);
        }
    }

    /* Monitoramento */

    async function poll(manual = false) {
        if (busy || stopped || submitting || (!manual && document.hidden)) {
            return;
        }

        if (!navigator.onLine) {
            setConnection("offline", "Sem conexão");

            return;
        }

        busy = true;

        refreshButton.disabled = true;

        try {
            const url = new URL(endpoint, window.location.origin);

            if (latestId !== null) {
                url.searchParams.set("after_id", String(latestId));
            }

            const data = await request(url.toString(), "application/json");

            const incomingId = Number(data.latest_id);
            const newOrders = Number(data.new_orders);

            if (
                !Number.isSafeInteger(incomingId) ||
                !Number.isSafeInteger(newOrders)
            ) {
                throw new Error("Dados inválidos.");
            }

            if (latestId !== null && newOrders > 0) {
                showNotification(
                    newOrders === 1
                        ? "Novo pedido recebido!"
                        : `${newOrders} novos pedidos!`,

                    "Confira os pedidos na central.",
                );

                playNotificationSound();
            }

            latestId = incomingId;

            await refreshOrders();

            setConnection("online", "Atualização automática");
        } catch (error) {
            if (error.message === "SESSION_EXPIRED") {
                setConnection("offline", "Sessão encerrada");

                showNotification(
                    "Sessão encerrada",
                    "Atualize a página para entrar novamente.",
                    "warning",
                );

                window.clearInterval(timer);
            } else {
                setConnection("offline", "Tentando reconectar...");
            }
        } finally {
            busy = false;

            refreshButton.disabled = false;
        }
    }

    /* Eventos */

    refreshButton.addEventListener("click", () => {
        poll(true);
    });

    window.addEventListener("offline", () => {
        setConnection("offline", "Sem conexão");
    });

    window.addEventListener("online", () => {
        poll();
    });

    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) {
            poll();
        }
    });

    updateSoundButton();

    poll();

    timer = window.setInterval(() => {
        poll();
    }, INTERVAL);
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initOrdersLive);
} else {
    initOrdersLive();
}
