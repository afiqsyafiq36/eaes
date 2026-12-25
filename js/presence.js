"use strict";
// Isyarat kehadiran setiap 30 saat; "active" hanya jika pengguna berinteraksi baru-baru ini.
(() => {
    let lastInput = Date.now();
    const touch = () => {
        lastInput = Date.now();
    };
    ["mousemove", "mousedown", "keydown", "scroll", "touchstart"].forEach((name) => window.addEventListener(name, touch, { passive: true }));
    const beat = () => {
        var _a;
        const active = !document.hidden && Date.now() - lastInput < 60000;
        fetch(`update_last_activity.php?active=${active ? 1 : 0}&page=${encodeURIComponent((_a = location.pathname.split("/").pop()) !== null && _a !== void 0 ? _a : "")}`, { credentials: "same-origin" }).catch(() => undefined);
    };
    beat();
    window.setInterval(beat, 30000);
})();
