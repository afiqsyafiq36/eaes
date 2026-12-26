// Muatkan Cloudflare Turnstile dan butang Google pada page login, dengan cubaan semula jika gagal.
declare const google: any;
declare const turnstile: any;

(() => {
  // Page yang dipulihkan daripada cache (butang back / selepas logout) dimuat semula
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) window.location.reload();
  });

  const load = (src: string, ready: () => boolean, done: () => void, attempt = 1): void => {
    if (ready()) {
      done();
      return;
    }
    const script = document.createElement("script");
    script.src = src;
    script.async = true;
    let finished = false;
    const finish = (): void => {
      if (finished) return;
      finished = true;
      window.clearTimeout(timer);
      if (ready()) {
        done();
      } else if (attempt < 4) {
        script.remove();
        window.setTimeout(() => load(src, ready, done, attempt + 1), attempt * 1000);
      }
    };
    const timer = window.setTimeout(finish, 8000);
    script.onload = finish;
    script.onerror = finish;
    document.head.append(script);
  };

  const box = document.querySelector<HTMLElement>(".cf-turnstile");
  if (box) {
    load(
      "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit",
      () => typeof turnstile !== "undefined" && !!turnstile.render,
      () => {
        if (!box.childElementCount) turnstile.render(box, { sitekey: box.dataset.sitekey, theme: "auto", size: "flexible" });
      },
    );
  }

  const holder = document.getElementById("googleButton");
  const form = document.getElementById("googleForm") as HTMLFormElement | null;
  if (holder && form) {
    load(
      "https://accounts.google.com/gsi/client",
      () => typeof google !== "undefined" && !!google.accounts?.id,
      () => {
        google.accounts.id.initialize({
          client_id: holder.dataset.clientId,
          callback: (response: { credential: string }) => {
            const remember = document.querySelector<HTMLInputElement>('input[type="checkbox"][name="remember"]');
            (form.elements.namedItem("credential") as HTMLInputElement).value = response.credential;
            (form.elements.namedItem("remember") as HTMLInputElement).value = remember?.checked ? "1" : "";
            form.submit();
          },
        });
        google.accounts.id.renderButton(holder, { theme: "outline", size: "large", text: holder.dataset.text ?? "signin_with", shape: "pill", width: Math.min(holder.clientWidth || 320, 400), locale: "ms" });
      },
    );
  }
})();
