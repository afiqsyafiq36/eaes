"use strict";
document.querySelectorAll("[data-toggle]").forEach((button) => {
    var _a;
    const input = document.getElementById((_a = button.dataset.toggle) !== null && _a !== void 0 ? _a : "");
    if (!input)
        return;
    button.addEventListener("click", () => {
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.textContent = show ? "Sorok" : "Tunjuk";
        button.setAttribute("aria-pressed", String(show));
    });
});
