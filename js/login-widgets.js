"use strict";
(() => {
    // Page yang dipulihkan daripada cache (butang back / selepas logout) dimuat semula
    window.addEventListener("pageshow", (event) => {
        if (event.persisted)
            window.location.reload();
    });
    const load = (src, ready, done, attempt = 1) => {
        if (ready()) {
            done();
            return;
        }
        const script = document.createElement("script");
        script.src = src;
        script.async = true;
        let finished = false;
        const finish = () => {
            if (finished)
                return;
            finished = true;
            window.clearTimeout(timer);
            if (ready()) {
                done();
            }
            else if (attempt < 4) {
                script.remove();
                window.setTimeout(() => load(src, ready, done, attempt + 1), attempt * 1000);
            }
        };
        const timer = window.setTimeout(finish, 8000);
        script.onload = finish;
        script.onerror = finish;
        document.head.append(script);
    };
    const box = document.querySelector(".cf-turnstile");
    if (box) {
        load("https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit", () => typeof turnstile !== "undefined" && !!turnstile.render, () => {
            if (!box.childElementCount)
                turnstile.render(box, { sitekey: box.dataset.sitekey, theme: "auto", size: "flexible" });
        });
    }
    const holder = document.getElementById("googleButton");
    const form = document.getElementById("googleForm");
    if (holder && form) {
        load("https://accounts.google.com/gsi/client", () => { var _a; return typeof google !== "undefined" && !!((_a = google.accounts) === null || _a === void 0 ? void 0 : _a.id); }, () => {
            var _a;
            google.accounts.id.initialize({
                client_id: holder.dataset.clientId,
                callback: (response) => {
                    const remember = document.querySelector('input[type="checkbox"][name="remember"]');
                    form.elements.namedItem("credential").value = response.credential;
                    form.elements.namedItem("remember").value = (remember === null || remember === void 0 ? void 0 : remember.checked) ? "1" : "";
                    form.submit();
                },
            });
            google.accounts.id.renderButton(holder, { theme: "outline", size: "large", text: (_a = holder.dataset.text) !== null && _a !== void 0 ? _a : "signin_with", shape: "pill", width: Math.min(holder.clientWidth || 320, 400), locale: "ms" });
        });
    }
})();
