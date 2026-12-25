// Butang "Sign in with Google": token dihantar melalui borang kita sendiri (bersama token CSRF).
declare const google: any;

window.addEventListener("load", () => {
  const holder = document.getElementById("googleButton");
  const form = document.getElementById("googleForm") as HTMLFormElement | null;
  if (!holder || !form || typeof google === "undefined") return;
  google.accounts.id.initialize({
    client_id: holder.dataset.clientId,
    callback: (response: { credential: string }) => {
      const remember = document.querySelector<HTMLInputElement>('input[type="checkbox"][name="remember"]');
      (form.elements.namedItem("credential") as HTMLInputElement).value = response.credential;
      (form.elements.namedItem("remember") as HTMLInputElement).value = remember?.checked ? "1" : "";
      form.submit();
    },
  });
  google.accounts.id.renderButton(holder, { theme: "outline", size: "large", text: "signin_with", shape: "pill", width: Math.min(holder.clientWidth, 400), locale: "ms" });
});
