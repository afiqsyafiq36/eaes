"use strict";
// Pejabat maya: setiap pengguna ialah watak yang berjalan antara bilik melalui koridor.
(() => {
    const floor = document.getElementById("ofFloor");
    if (!floor)
        return;
    const rooms = [
        ["lobby", "Lobi · Dashboard", "🪴"],
        ["survey", "Bilik Survey", "📝"],
        ["rekod", "Bilik Rekod", "🗄️"],
        ["profil", "Sudut Profil", "🪞"],
        ["urus", "Bilik Pentadbir", "🖥️"],
        ["kafe", "Kafe · Offline", "☕"],
    ];
    const deco = {
        lobby: "🛋️ 🪴", survey: "🖥️ 📋 🖥️", rekod: "📚 🗂️", profil: "🪑 🖼️", urus: "🖨️ 🗄️", kafe: "🫖 🍪 🛋️ 🪴",
    };
    const wide = {
        lobby: [0, 0, 33, 40], survey: [33.5, 0, 33, 40], rekod: [67, 0, 33, 40],
        profil: [0, 52, 24, 48], urus: [24.5, 52, 25, 48], kafe: [50, 52, 50, 48],
    };
    const narrow = {
        lobby: [0, 0, 49.5, 27], survey: [50.5, 0, 49.5, 27],
        rekod: [0, 34, 49.5, 27], profil: [50.5, 34, 49.5, 27],
        urus: [0, 62, 39, 38], kafe: [40, 62, 60, 38],
    };
    const isNarrow = window.matchMedia("(max-width: 767px)");
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const layout = () => (isNarrow.matches ? narrow : wide);
    const corridorY = () => (isNarrow.matches ? 30.5 : 46);
    const make = (className, text = "") => {
        const node = document.createElement("div");
        node.className = className;
        node.textContent = text;
        return node;
    };
    const roomNodes = new Map();
    rooms.forEach(([key, title, icon]) => {
        const node = make(`of-room of-${key}`);
        node.append(make("of-title", `${icon} ${title}`), make("of-deco", deco[key]), make("of-more"));
        floor.append(node);
        roomNodes.set(key, node);
    });
    floor.append(make("of-corridor", "koridor"));
    const placeRooms = () => {
        floor.classList.toggle("is-narrow", isNarrow.matches);
        roomNodes.forEach((node, key) => {
            const [x, y, w, h] = layout()[key];
            Object.assign(node.style, { left: `${x}%`, top: `${y}%`, width: `${w}%`, height: `${h}%` });
        });
    };
    const actors = new Map();
    let latest = null;
    const moveTo = (actor, x, y) => {
        actor.node.style.left = `${x}%`;
        actor.node.style.top = `${y}%`;
    };
    const walk = (actor, to, viaCorridor) => {
        window.clearTimeout(actor.timer);
        actor.node.classList.add("is-walking");
        const stop = () => actor.node.classList.remove("is-walking");
        if (viaCorridor && !calm) {
            moveTo(actor, parseFloat(actor.node.style.left), corridorY());
            actor.timer = window.setTimeout(() => {
                moveTo(actor, to[0], corridorY());
                actor.timer = window.setTimeout(() => {
                    moveTo(actor, to[0], to[1]);
                    actor.timer = window.setTimeout(stop, 1200);
                }, 1200);
            }, 1200);
        }
        else {
            moveTo(actor, to[0], to[1]);
            actor.timer = window.setTimeout(stop, 1200);
        }
    };
    const createActor = (person) => {
        const node = make("of-actor");
        const body = make("of-body");
        body.append(make("of-head"), make("of-torso"), make("of-zz", "💤"));
        node.append(body, make("of-name", person.name.split(/\s+/)[0]));
        node.title = `${person.name} (${person.role})`;
        floor.append(node);
        // Watak baru masuk melalui koridor
        node.style.left = "2%";
        node.style.top = `${corridorY()}%`;
        return { node, room: "", home: [2, corridorY()] };
    };
    const render = (people) => {
        const groups = new Map();
        ["online", "idle", "offline"].forEach((state) => {
            people[state].forEach((person) => {
                var _a;
                const room = state === "offline" ? "kafe" : person.room in wide ? person.room : "lobby";
                groups.set(room, [...((_a = groups.get(room)) !== null && _a !== void 0 ? _a : []), [person, state]]);
            });
        });
        const seen = new Set();
        roomNodes.forEach((roomNode, key) => {
            var _a;
            const members = ((_a = groups.get(key)) !== null && _a !== void 0 ? _a : []).sort((a, b) => a[0].id.localeCompare(b[0].id));
            const [x, y, w, h] = layout()[key];
            const px = floor.clientWidth / 100;
            const py = floor.clientHeight / 100;
            const columns = Math.max(1, Math.floor((w * px) / 52));
            const rowsFit = Math.max(1, Math.floor((h * py - 34) / 58));
            const capacity = columns * rowsFit;
            const shown = members.slice(0, capacity);
            roomNode.querySelector(".of-more").textContent =
                members.length > shown.length ? `+${members.length - shown.length}` : "";
            shown.forEach(([person, state], i) => {
                seen.add(person.id);
                let actor = actors.get(person.id);
                if (!actor) {
                    actor = createActor(person);
                    actors.set(person.id, actor);
                }
                const home = [
                    x + ((i % columns) + 0.5) * (w / columns),
                    y + (34 + Math.floor(i / columns) * 58 + 24) / py,
                ];
                actor.node.dataset.state = state;
                actor.node.dataset.role = person.role;
                const changed = actor.room !== key;
                const shifted = Math.abs(actor.home[0] - home[0]) + Math.abs(actor.home[1] - home[1]) > 0.5;
                const viaCorridor = changed && actor.room !== "";
                actor.room = key;
                actor.home = home;
                if (changed || shifted) {
                    const target = actor;
                    requestAnimationFrame(() => requestAnimationFrame(() => walk(target, home, viaCorridor)));
                }
            });
        });
        actors.forEach((actor, id) => {
            if (seen.has(id))
                return;
            window.clearTimeout(actor.timer);
            actor.node.remove();
            actors.delete(id);
        });
    };
    const set = (id, text) => {
        const node = document.getElementById(id);
        if (node)
            node.textContent = text;
    };
    const refresh = async () => {
        if (document.hidden)
            return;
        try {
            const response = await fetch("overview_data.php", { credentials: "same-origin", cache: "no-store" });
            latest = (await response.json()).people;
            ["online", "idle", "offline"].forEach((state) => { var _a; return set(`of-${state}`, String((_a = latest === null || latest === void 0 ? void 0 : latest[state].length) !== null && _a !== void 0 ? _a : 0)); });
            set("ofUpdated", `Dikemas kini ${new Date().toLocaleTimeString("ms-MY")}`);
            render(latest);
        }
        catch {
            set("ofUpdated", "Gagal ambil data. Muat semula page.");
        }
    };
    // ResizeObserver: saiz lantai berubah juga bila sidebar dibuka atau ditutup
    let pending = 0;
    new ResizeObserver(() => {
        window.clearTimeout(pending);
        pending = window.setTimeout(() => {
            placeRooms();
            if (latest)
                render(latest);
        }, 200);
    }).observe(floor);
    // Yang online bergerak sikit di sekitar meja
    if (!calm) {
        window.setInterval(() => {
            const free = [...actors.values()].filter((a) => a.node.dataset.state === "online" && !a.node.classList.contains("is-walking"));
            const actor = free[Math.floor(Math.random() * free.length)];
            if (actor)
                walk(actor, [actor.home[0] + (Math.random() - 0.5) * 3, actor.home[1] + (Math.random() - 0.5) * 2], false);
        }, 2500);
    }
    placeRooms();
    void refresh();
    window.setInterval(() => void refresh(), 10000);
})();
