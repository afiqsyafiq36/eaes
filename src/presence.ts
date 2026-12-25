// Isyarat kehadiran setiap 30 saat; "active" hanya jika pengguna berinteraksi baru-baru ini.
(() => {
  let lastInput = Date.now();
  const touch = (): void => {
    lastInput = Date.now();
  };
  ["mousemove", "mousedown", "keydown", "scroll", "touchstart"].forEach((name) =>
    window.addEventListener(name, touch, { passive: true }),
  );

  const beat = (): void => {
    const active = !document.hidden && Date.now() - lastInput < 60000;
    fetch(`update_last_activity.php?active=${active ? 1 : 0}&page=${encodeURIComponent(location.pathname.split("/").pop() ?? "")}`, { credentials: "same-origin" }).catch(() => undefined);
  };

  beat();
  window.setInterval(beat, 30000);
})();
