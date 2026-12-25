(() => {
  type State = "online" | "idle" | "offline";
  interface Person { name: string; role: string; image: string }
  interface Course { code: string; name: string; entrance: number; exit: number; entranceScore: number; exitScore: number }
  interface Slice { label: string; n: string | number }
  interface Data {
    people: Record<State, Person[]>;
    courses: Course[];
    students: number;
    browsers: Slice[];
    devices: Slice[];
    server: { dbMs: number; phpMs: number; memoryMb: number; memoryLimit: string; dbKb: number | null; load: number | null; php: string };
  }

  const $ = (id: string): HTMLElement => document.getElementById(id) as HTMLElement;
  const el = (tag: string, className = "", text = ""): HTMLElement => {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
  };
  const history: number[] = [];

  const meter = (label: string, value: number, max: number, display: string, tone = ""): HTMLElement => {
    const row = el("div", "ov-meter");
    const head = el("div", "ov-meter-head");
    head.append(el("span", "", label), el("strong", "", display));
    const track = el("div", "ov-track");
    const fill = el("i", tone);
    fill.style.width = `${max > 0 ? Math.min(100, (value / max) * 100) : 0}%`;
    track.append(fill);
    row.append(head, track);
    return row;
  };

  const renderPeople = (people: Data["people"]): void => {
    const total = people.online.length + people.idle.length + people.offline.length;
    const a = total ? (people.online.length / total) * 100 : 0;
    const b = total ? a + (people.idle.length / total) * 100 : 0;
    $("ovDonut").style.background = `conic-gradient(var(--on) 0 ${a}%, var(--idle) ${a}% ${b}%, var(--off) ${b}% 100%)`;
    $("ovTotal").textContent = String(total);

    (["online", "idle", "offline"] as State[]).forEach((state) => {
      $(`ov-${state}-count`).textContent = String(people[state].length);
      const box = $(`ov-${state}`);
      box.replaceChildren();
      people[state].slice(0, 40).forEach((person) => {
        const chip = el("div", "ov-player");
        const initials = person.name.trim().split(/\s+/).slice(0, 2).map((w) => w.charAt(0)).join("").toUpperCase();
        const text = el("span");
        text.append(el("b", "", person.name), el("small", "", person.role));
        const avatar = person.image ? el("img", "ov-avatar") : el("span", "ov-avatar", initials || "?");
        if (person.image) avatar.setAttribute("src", person.image);
        chip.append(avatar, text);
        box.append(chip);
      });
      if (people[state].length > 40) box.append(el("p", "ov-empty", `+${people[state].length - 40} lagi`));
      if (!people[state].length) box.append(el("p", "ov-empty", "Tiada sesiapa di sini"));
    });
  };

  const renderGame = (data: Data): void => {
    const entrance = data.courses.reduce((sum, c) => sum + c.entrance, 0);
    const exit = data.courses.reduce((sum, c) => sum + c.exit, 0);
    const xp = entrance * 10 + exit * 15;
    const level = Math.floor(xp / 100) + 1;
    $("ovLevel").textContent = String(level);
    $("ovXpText").textContent = `${xp % 100} / 100 XP ke Level ${level + 1} · jumlah ${xp} XP`;
    $("ovXp").style.width = `${xp % 100}%`;

    const covered = data.courses.filter((c) => c.entrance + c.exit > 0).length;
    const badges: [string, string, string, boolean][] = [
      ["🌱", "Langkah Pertama", "Survey pertama dihantar", entrance + exit >= 1],
      ["🔥", "Semangat", "10 survey dihantar", entrance + exit >= 10],
      ["💎", "Legenda", "100 survey dihantar", entrance + exit >= 100],
      ["🗺️", "Penjelajah", "Semua kursus ada jawapan", data.courses.length > 0 && covered === data.courses.length],
      ["🏁", "Penamat", "Exit mencecah jumlah Entrance", entrance > 0 && exit >= entrance],
      ["👥", "Parti Penuh", "5 pengguna online serentak", data.people.online.length >= 5],
    ];
    $("ovBadges").replaceChildren(
      ...badges.map(([icon, title, hint, done]) => {
        const card = el("div", done ? "ov-badge is-done" : "ov-badge");
        card.append(el("span", "", done ? icon : "🔒"), el("b", "", title), el("small", "", hint));
        return card;
      }),
    );
  };

  const renderSurvey = (data: Data): void => {
    const ranked = [...data.courses].sort((x, y) => y.entrance + y.exit - (x.entrance + x.exit));
    const top = Math.max(1, ...ranked.map((c) => Math.max(c.entrance, c.exit)));
    const medals = ["🥇", "🥈", "🥉"];
    $("ovCourses").replaceChildren(
      ...ranked.map((c, i) => {
        const card = el("div", "ov-course");
        const gain = c.entrance && c.exit ? c.exitScore - c.entranceScore : null;
        card.append(el("h4", "", `${(c.entrance + c.exit ? medals[i] : undefined) ?? `#${i + 1}`} ${c.code} ${c.name}`));
        card.append(meter(`Entrance (${data.students ? `${c.entrance}/${data.students} pelajar` : c.entrance})`, c.entrance, data.students || top, `skor ${c.entranceScore || "-"}`));
        card.append(meter(`Exit (${data.students ? `${c.exit}/${data.students} pelajar` : c.exit})`, c.exit, data.students || top, `skor ${c.exitScore || "-"}`, "alt"));
        if (gain !== null) card.append(el("p", "ov-gain", `${gain >= 0 ? "▲ +" : "▼ "}${gain.toFixed(2)} peningkatan skor`));
        return card;
      }),
    );
    if (!ranked.length) $("ovCourses").append(el("p", "ov-empty", "Belum ada kursus"));
  };

  const renderSlices = (id: string, slices: Slice[]): void => {
    const total = slices.reduce((sum, s) => sum + Number(s.n), 0);
    $(id).replaceChildren(...slices.map((s) => meter(s.label, Number(s.n), total, `${Math.round((Number(s.n) / total) * 100)}% (${s.n})`)));
    if (!total) $(id).append(el("p", "ov-empty", "Data terkumpul bermula dari login seterusnya"));
  };

  const renderServer = (server: Data["server"], roundTrip: number): void => {
    history.push(roundTrip);
    if (history.length > 30) history.shift();
    const max = Math.max(200, ...history);
    const points = history.map((v, i) => `${(i / 29) * 300},${70 - (v / max) * 65}`).join(" ");
    $("ovSpark").setAttribute("points", points);
    // HP: ditolak apabila respons atau pangkalan data perlahan
    const hp = Math.round(Math.max(0, 100 - Math.max(0, roundTrip - 300) / 20 - Math.max(0, server.dbMs - 5)));
    $("ovHp").textContent = `${hp} HP`;
    $("ovHpBar").style.width = `${hp}%`;
    $("ovHpBar").className = hp > 70 ? "good" : hp > 40 ? "warn" : "bad";
    const stats: [string, string][] = [
      ["Respons ke browser anda", `${roundTrip} ms`],
      ["Masa proses PHP", `${server.phpMs} ms`],
      ["Ping pangkalan data", `${server.dbMs} ms`],
      ["Memori PHP (puncak)", `${server.memoryMb} MB${server.memoryLimit === "-1" ? "" : ` / ${server.memoryLimit}`}`],
      ["Saiz pangkalan data", server.dbKb === null ? "tidak disediakan" : `${server.dbKb} KB`],
      ["Beban CPU", server.load === null ? "tidak disediakan hosting" : String(server.load)],
      ["Versi PHP", server.php],
    ];
    $("ovStats").replaceChildren(
      ...stats.map(([label, value]) => {
        const row = el("li");
        row.append(el("span", "", label), el("strong", "", value));
        return row;
      }),
    );
  };

  const refresh = async (): Promise<void> => {
    if (document.hidden) return;
    const start = performance.now();
    try {
      const response = await fetch("overview_data.php", { credentials: "same-origin", cache: "no-store" });
      const data = (await response.json()) as Data;
      const roundTrip = Math.round(performance.now() - start);
      renderPeople(data.people);
      renderGame(data);
      renderSurvey(data);
      renderSlices("ovBrowsers", data.browsers);
      renderSlices("ovDevices", data.devices);
      renderServer(data.server, roundTrip);
      $("ovUpdated").textContent = `Dikemas kini ${new Date().toLocaleTimeString("ms-MY")}`;
    } catch {
      $("ovUpdated").textContent = "Gagal ambil data. Muat semula page jika sesi sudah tamat.";
    }
  };

  void refresh();
  window.setInterval(() => void refresh(), 10000);
})();
