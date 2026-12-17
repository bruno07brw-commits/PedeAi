async function initializeDashboard() {
    const source = document.getElementById("dashboard-data");

    if (!source) {
        return;
    }

    const { default: Chart } = await import("chart.js/auto");

    const data = JSON.parse(source.textContent);

    const currency = (value) => {
        return Number(value).toLocaleString("pt-BR", {
            style: "currency",
            currency: "BRL",
        });
    };

    Chart.defaults.font.family = "'Inter Variable', sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = "#64748b";

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        animation: reducedMotion ? false : { duration: 600 },
    };

    // Faturamento diário

    const revenueCanvas = document.getElementById("revenueChart");

    if (revenueCanvas) {
        const context = revenueCanvas.getContext("2d");

        const gradient = context.createLinearGradient(0, 0, 0, 280);

        gradient.addColorStop(0, "rgba(249, 115, 22, 0.25)");
        gradient.addColorStop(1, "rgba(249, 115, 22, 0.01)");

        new Chart(revenueCanvas, {
            type: "line",

            data: {
                labels: data.revenue.labels,

                datasets: [
                    {
                        label: "Faturamento",
                        data: data.revenue.values,
                        borderColor: "#ea580c",
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: "#ea580c",
                        pointBorderColor: "#ffffff",
                        pointBorderWidth: 2,
                    },
                ],
            },

            options: {
                ...baseOptions,

                interaction: {
                    intersect: false,
                    mode: "index",
                },

                plugins: {
                    legend: {
                        display: false,
                    },

                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                return currency(context.parsed.y);
                            },
                        },
                    },
                },

                scales: {
                    x: {
                        grid: {
                            display: false,
                        },

                        ticks: {
                            maxTicksLimit: 10,
                        },
                    },

                    y: {
                        beginAtZero: true,

                        grid: {
                            color: "#eef2f7",
                        },

                        ticks: {
                            callback: (value) => currency(value),
                        },
                    },
                },
            },
        });
    }

    // Situação dos pedidos

    const statusCanvas = document.getElementById("statusChart");

    if (statusCanvas) {
        new Chart(statusCanvas, {
            type: "doughnut",

            data: {
                labels: data.statuses.labels,

                datasets: [
                    {
                        data: data.statuses.values,

                        backgroundColor: [
                            "#f59e0b",
                            "#3b82f6",
                            "#8b5cf6",
                            "#16a34a",
                            "#ef4444",
                        ],

                        borderColor: "#ffffff",
                        borderWidth: 3,
                        hoverOffset: 5,
                    },
                ],
            },

            options: {
                ...baseOptions,
                cutout: "72%",

                plugins: {
                    legend: {
                        position: "bottom",

                        labels: {
                            usePointStyle: true,
                            padding: 14,
                            boxWidth: 8,
                        },
                    },
                },
            },
        });
    }

    // Formas de pagamento

    const paymentCanvas = document.getElementById("paymentChart");

    if (paymentCanvas) {
        new Chart(paymentCanvas, {
            type: "bar",

            data: {
                labels: data.payments.labels,

                datasets: [
                    {
                        label: "Valor recebido",
                        data: data.payments.values,

                        backgroundColor: [
                            "#14b8a6",
                            "#3b82f6",
                            "#8b5cf6",
                            "#16a34a",
                        ],

                        borderRadius: 7,
                        maxBarThickness: 26,
                    },
                ],
            },

            options: {
                ...baseOptions,
                indexAxis: "y",

                plugins: {
                    legend: {
                        display: false,
                    },

                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                return currency(context.parsed.x);
                            },
                        },
                    },
                },

                scales: {
                    x: {
                        beginAtZero: true,

                        grid: {
                            color: "#eef2f7",
                        },

                        ticks: {
                            callback: (value) => currency(value),
                        },
                    },

                    y: {
                        grid: {
                            display: false,
                        },
                    },
                },
            },
        });
    }
}

function startDashboard() {
    initializeDashboard().catch((error) => {
        console.error("Erro ao carregar o dashboard:", error);
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", startDashboard);
} else {
    startDashboard();
}
