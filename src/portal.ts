type Theme = "light" | "dark";

const THEME_KEY = "eaes-theme";
const root = document.documentElement;

function readTheme(): Theme {
  try {
    const saved = localStorage.getItem(THEME_KEY);
    if (saved === "light" || saved === "dark") return saved;
  } catch {
    // storage mungkin disekat oleh browser
  }
  return window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
}

function applyTheme(theme: Theme): void {
  root.dataset.theme = theme;
}

function initTheme(): void {
  applyTheme(readTheme());
  document.querySelector<HTMLButtonElement>("#themeToggle")?.addEventListener("click", () => {
    const next: Theme = root.dataset.theme === "dark" ? "light" : "dark";
    applyTheme(next);
    try {
      localStorage.setItem(THEME_KEY, next);
    } catch {
      // abaikan
    }
  });
}

function initMenu(): void {
  const button = document.querySelector<HTMLButtonElement>("#menuToggle");
  const nav = document.querySelector<HTMLElement>("#nav");
  if (!button || !nav) return;

  const setOpen = (open: boolean): void => {
    nav.classList.toggle("is-open", open);
    button.setAttribute("aria-expanded", String(open));
  };

  button.addEventListener("click", () => setOpen(!nav.classList.contains("is-open")));
  nav.addEventListener("click", (event) => {
    if (event.target instanceof HTMLAnchorElement) setOpen(false);
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") setOpen(false);
  });
}

function greetingFor(hour: number): string {
  if (hour < 12) return "Selamat pagi";
  if (hour < 14) return "Selamat tengah hari";
  if (hour < 19) return "Selamat petang";
  return "Selamat malam";
}

function initGreeting(): void {
  const el = document.querySelector<HTMLElement>("#greeting");
  if (!el) return;
  const now = new Date();
  const date = new Intl.DateTimeFormat("ms-MY", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(now);
  el.textContent = `${greetingFor(now.getHours())} · ${date}`;
}

initTheme();
initMenu();
initGreeting();
