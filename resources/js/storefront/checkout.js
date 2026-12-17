function initializeCheckout() {
    const form = document.getElementById("checkout-form");
    const phone = document.getElementById("f-phone");

    if (!form || !phone) return;

    function formatPhone(value) {
        let digits = value.replace(/\D/g, "");

        if (digits.length > 11 && digits.startsWith("55")) {
            digits = digits.slice(2);
        }

        digits = digits.slice(0, 11);

        if (digits.length <= 2) {
            return digits;
        }

        const ddd = digits.slice(0, 2);
        const number = digits.slice(2);
        const split = number.length > 8 ? 5 : 4;

        if (number.length <= split) {
            return `(${ddd}) ${number}`;
        }

        return `(${ddd}) ${number.slice(0, split)}-${number.slice(split)}`;
    }

    phone.setAttribute("autocomplete", "tel-national");

    phone.value = formatPhone(phone.value);

    phone.addEventListener("input", () => {
        phone.value = formatPhone(phone.value);
    });

    form.addEventListener("submit", (event) => {
        event.preventDefault();

        const button = document.getElementById("btn-send");

        if (button && !button.disabled) {
            button.click();
        }
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeCheckout);
} else {
    initializeCheckout();
}
