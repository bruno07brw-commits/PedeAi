function initProductForm() {
    const input = document.getElementById("product-upload");
    const preview = document.getElementById("product-image-preview");
    const placeholder = document.getElementById("product-image-placeholder");

    if (!input || !preview || !placeholder) return;

    const originalSrc = preview.getAttribute("src");

    let objectUrl = null;

    function resetPreview() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        if (originalSrc) {
            preview.src = originalSrc;
            preview.hidden = false;
            placeholder.hidden = true;
        } else {
            preview.removeAttribute("src");
            preview.hidden = true;
            placeholder.hidden = false;
        }
    }

    input.addEventListener("change", () => {
        input.setCustomValidity("");

        const file = input.files[0];

        if (!file) {
            resetPreview();
            return;
        }

        const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

        if (!allowedTypes.includes(file.type)) {
            input.value = "";
            resetPreview();
            input.setCustomValidity("Utilize JPG, PNG ou WebP.");
            input.reportValidity();
            return;
        }

        if (file.size > 4 * 1024 * 1024) {
            input.value = "";
            resetPreview();
            input.setCustomValidity("A fotografia deve ter até 4 MB.");
            input.reportValidity();
            return;
        }

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }

        objectUrl = URL.createObjectURL(file);

        preview.src = objectUrl;
        preview.hidden = false;
        placeholder.hidden = true;

        const remove = document.querySelector('input[name="remove_image"]');

        if (remove) {
            remove.checked = false;
        }
    });

    const remove = document.querySelector('input[name="remove_image"]');

    remove?.addEventListener("change", () => {
        if (remove.checked) {
            input.value = "";
            input.setCustomValidity("");
            resetPreview();
            preview.hidden = true;
            placeholder.hidden = false;
        } else {
            resetPreview();
        }
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initProductForm, {
        once: true,
    });
} else {
    initProductForm();
}
