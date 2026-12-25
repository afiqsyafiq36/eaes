"use strict";
window.addEventListener("load", () => {
    const holder = document.getElementById("googleButton");
    const form = document.getElementById("googleForm");
    if (!holder || !form || typeof google === "undefined")
        return;
    google.accounts.id.initialize({
        client_id: holder.dataset.clientId,
        callback: (response) => {
            const remember = document.querySelector('input[type="checkbox"][name="remember"]');
            form.elements.namedItem("credential").value = response.credential;
            form.elements.namedItem("remember").value = (remember === null || remember === void 0 ? void 0 : remember.checked) ? "1" : "";
            form.submit();
        },
    });
    google.accounts.id.renderButton(holder, { theme: "outline", size: "large", text: "signin_with", shape: "pill", width: Math.min(holder.clientWidth, 400), locale: "ms" });
});
