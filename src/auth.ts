document.querySelectorAll<HTMLButtonElement>("[data-toggle]").forEach((button) => {
  const input = document.getElementById(button.dataset.toggle ?? "") as HTMLInputElement | null;
  if (!input) return;
  button.addEventListener("click", () => {
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    button.textContent = show ? "Sorok" : "Tunjuk";
    button.setAttribute("aria-pressed", String(show));
  });
});

