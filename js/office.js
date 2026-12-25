"use strict";
(() => {
    const stage = document.getElementById("ofStage");
    const info = document.getElementById("ofInfo");
    if (!stage || !info)
        return;
    if (typeof THREE === "undefined") {
        stage.textContent = "Library 3D gagal dimuatkan.";
        return;
    }
    // Unit ialah meter; koridor berada di z = 0
    const rooms = [
        { key: "lobby", title: "Lobi · Dashboard", x: -12, z: -6.5, w: 12, d: 9, color: 0xe8dcc2 },
        { key: "survey", title: "Bilik Survey", x: 0, z: -6.5, w: 12, d: 9, color: 0xcfdcf7 },
        { key: "rekod", title: "Bilik Rekod", x: 12, z: -6.5, w: 12, d: 9, color: 0xdcd3f5 },
        { key: "profil", title: "Sudut Profil", x: -13.5, z: 6.5, w: 9, d: 9, color: 0xcdebdd },
        { key: "urus", title: "Bilik Pentadbir", x: -4.5, z: 6.5, w: 9, d: 9, color: 0xf6d5d5 },
        { key: "kafe", title: "Kafe · Offline", x: 9, z: 6.5, w: 18, d: 9, color: 0xe9d3b4 },
    ];
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true });
    }
    catch {
        stage.textContent = "Browser ini tidak menyokong paparan 3D (WebGL).";
        return;
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    stage.append(renderer.domElement);
    const labels = document.createElement("div");
    labels.className = "of-labels";
    stage.append(labels);
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xcfe6fb);
    scene.fog = new THREE.Fog(0xcfe6fb, 90, 190);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    const camera = new THREE.PerspectiveCamera(40, 1, 1, 300);
    scene.add(new THREE.HemisphereLight(0xffffff, 0x7f9a78, 1.9));
    const sun = new THREE.DirectionalLight(0xffffff, 1.4);
    sun.position.set(14, 32, 20);
    sun.castShadow = true;
    sun.shadow.mapSize.set(1024, 1024);
    Object.assign(sun.shadow.camera, { left: -45, right: 45, top: 35, bottom: -35, near: 1, far: 100 });
    sun.shadow.bias = -0.0008;
    scene.add(sun);
    const walls = new THREE.Group();
    const furniture = new THREE.Group();
    const floors = [];
    scene.add(walls, furniture);
    const material = (color, opacity = 1) => new THREE.MeshLambertMaterial({ color, transparent: opacity < 1, opacity, depthWrite: opacity >= 1 });
    const boxAt = (parent, w, h, d, x, y, z, color, opacity = 1, edges = true) => {
        const geometry = new THREE.BoxGeometry(w, h, d);
        const mesh = new THREE.Mesh(geometry, material(color, opacity));
        mesh.position.set(x, y, z);
        if (edges) {
            mesh.add(new THREE.LineSegments(new THREE.EdgesGeometry(geometry), new THREE.LineBasicMaterial({ color: 0x39446b, transparent: true, opacity: 0.55 })));
        }
        parent.add(mesh);
        return mesh;
    };
    const tags = [];
    const addTag = (className, text) => {
        const node = document.createElement("div");
        node.className = className;
        node.textContent = text;
        labels.append(node);
        return node;
    };
    // Struktur: papak asas, lantai bilik, dinding dengan bukaan pintu
    boxAt(scene, 37, 0.4, 23, 0, -0.3, 0, 0xb9c0d4);
    const WALL = 2.2;
    const wall = (w, d, x, z) => {
        boxAt(walls, w, WALL, d, x, WALL / 2, z, 0x8d9ac4, 0.28);
    };
    rooms.forEach((room) => {
        const floor = boxAt(scene, room.w - 0.15, 0.1, room.d - 0.15, room.x, -0.05, room.z, room.color);
        floor.userData.room = room.key;
        floors.push(floor);
        const front = room.z < 0 ? room.z + room.d / 2 : room.z - room.d / 2; // sisi menghadap koridor
        const back = room.z < 0 ? room.z - room.d / 2 : room.z + room.d / 2;
        wall(room.w, 0.2, room.x, back);
        wall(0.2, room.d, room.x - room.w / 2, room.z);
        wall(0.2, room.d, room.x + room.w / 2, room.z);
        const side = (room.w - 2.6) / 2;
        wall(side, 0.2, room.x - 1.3 - side / 2, front);
        wall(side, 0.2, room.x + 1.3 + side / 2, front);
        const tag = addTag("of-room-tag", room.title);
        tags.push({ node: tag, at: new THREE.Vector3(room.x, WALL + 0.6, back) });
    });
    // Perabot asas; hiasan tambahan dan persekitaran luar ada dalam office-scene.ts
    const desk = (x, z) => {
        boxAt(furniture, 2.2, 0.12, 1.1, x, 0.85, z, 0xb98a5a);
        [-0.95, 0.95].forEach((dx) => boxAt(furniture, 0.12, 0.8, 0.9, x + dx, 0.4, z, 0x6b7390, 1, false));
        boxAt(furniture, 0.9, 0.55, 0.08, x, 1.25, z - 0.3, 0x222b45);
    };
    const sofa = (x, z) => {
        boxAt(furniture, 3, 0.5, 1.1, x, 0.3, z, 0x4b63b8);
        boxAt(furniture, 3, 0.7, 0.3, x, 0.85, z - 0.45, 0x3d5199);
    };
    const plant = (x, z) => {
        boxAt(furniture, 0.6, 0.6, 0.6, x, 0.3, z, 0xa9633f);
        const leaves = new THREE.Mesh(new THREE.SphereGeometry(0.55, 10, 8), material(0x2f9e68));
        leaves.position.set(x, 1.05, z);
        furniture.add(leaves);
    };
    const shelf = (x, z) => {
        boxAt(furniture, 3, 1.8, 0.6, x, 0.9, z, 0x8a6a4a);
        [0.55, 1.15].forEach((y) => boxAt(furniture, 2.8, 0.12, 0.66, x, y, z, 0xd9c2a0, 1, false));
    };
    const table = (x, z) => {
        const top = new THREE.Mesh(new THREE.CylinderGeometry(0.9, 0.9, 0.12, 20), material(0xc99a63));
        top.position.set(x, 0.85, z);
        furniture.add(top);
        boxAt(furniture, 0.2, 0.8, 0.2, x, 0.4, z, 0x6b7390, 1, false);
    };
    sofa(-15, -10);
    plant(-7.2, -10);
    desk(-3, -9.8);
    desk(3, -9.8);
    shelf(9, -10.4);
    shelf(15, -10.4);
    desk(-16, 10);
    plant(-10, 10.2);
    desk(-6, 10);
    shelf(-1.8, 10.5);
    table(5, 8.8);
    table(11, 8.8);
    sofa(15.5, 10.2);
    plant(1.2, 10.2);
    const outdoors = new THREE.Group();
    scene.add(outdoors);
    const animate = window.eaesDecorate(THREE, scene, furniture, outdoors);
    furniture.traverse((node) => {
        if (node.isMesh)
            node.castShadow = node.receiveShadow = true;
    });
    floors.forEach((floor) => (floor.receiveShadow = true));
    // Watak
    const shirt = { Pelajar: 0x2446c7, Pensyarah: 0x0e8f6a, Admin: 0xb92d3c };
    const part = (group, geometry, color, y, x = 0) => {
        const mesh = new THREE.Mesh(geometry, material(color));
        mesh.position.set(x, y, 0);
        group.add(mesh);
        return mesh;
    };
    const createActor = (person) => {
        var _a;
        const group = new THREE.Group();
        const legs = [-0.18, 0.18].map((x) => part(group, new THREE.BoxGeometry(0.24, 0.6, 0.28), 0x222b45, 0.3, x));
        part(group, new THREE.CylinderGeometry(0.34, 0.42, 0.85, 12), (_a = shirt[person.role]) !== null && _a !== void 0 ? _a : 0x2446c7, 1.02);
        [-0.46, 0.46].forEach((x) => { var _a; return part(group, new THREE.BoxGeometry(0.15, 0.65, 0.18), (_a = shirt[person.role]) !== null && _a !== void 0 ? _a : 0x2446c7, 1.05, x); });
        part(group, new THREE.SphereGeometry(0.33, 16, 12), 0xd08b5b, 1.76);
        part(group, new THREE.SphereGeometry(0.35, 16, 8, 0, Math.PI * 2, 0, Math.PI / 2.2), 0x2c1b18, 1.8);
        group.traverse((node) => {
            if (node.isMesh)
                node.castShadow = true;
        });
        group.userData.legs = legs;
        group.userData.id = person.id;
        group.position.set(-17.5, 0, 0); // masuk melalui pintu koridor
        scene.add(group);
        const label = addTag("of-person-tag", "");
        return { group, label, person, state: "online", room: "", home: [-17.5, 0], path: [], spin: 0 };
    };
    const actors = new Map();
    let latest = { online: [], idle: [], offline: [] };
    let selected = null;
    const roomOf = (key) => { var _a; return (_a = rooms.find((r) => r.key === key)) !== null && _a !== void 0 ? _a : rooms[0]; };
    const doorOf = (room) => [room.x, room.z < 0 ? room.z + room.d / 2 : room.z - room.d / 2];
    const stateText = { online: "Online", idle: "Idle", offline: "Offline" };
    const members = (key) => ["online", "idle", "offline"].flatMap((state) => latest[state]
        .filter((p) => (state === "offline" ? "kafe" : rooms.some((r) => r.key === p.room) ? p.room : "lobby") === key)
        .map((p) => [p, state]));
    // Panel "properties" seperti pemilih elemen dalam BIM
    const showInfo = () => {
        const heading = document.createElement("h4");
        const list = document.createElement("ul");
        const item = (text) => {
            const li = document.createElement("li");
            li.textContent = text;
            list.append(li);
        };
        const actor = (selected === null || selected === void 0 ? void 0 : selected.type) === "person" ? actors.get(selected.key) : undefined;
        if (actor) {
            heading.textContent = actor.person.name;
            item(`Peranan: ${actor.person.role}`);
            item(`Status: ${stateText[actor.state]}`);
            item(`Lokasi: ${roomOf(actor.room).title}`);
        }
        else if ((selected === null || selected === void 0 ? void 0 : selected.type) === "room") {
            const inside = members(selected.key);
            heading.textContent = `${roomOf(selected.key).title} (${inside.length})`;
            inside.slice(0, 30).forEach(([p, s]) => item(`${p.name} · ${p.role} · ${stateText[s]}`));
            if (!inside.length)
                item("Tiada sesiapa");
        }
        else {
            heading.textContent = "Maklumat";
            item("Klik bilik atau watak untuk lihat butiran.");
        }
        info.replaceChildren(heading, list);
    };
    const update = () => {
        const seen = new Set();
        rooms.forEach((room) => {
            const list = members(room.key).sort((a, b) => a[0].id.localeCompare(b[0].id));
            const columns = Math.max(1, Math.floor((room.w - 1.5) / 2.5));
            list.slice(0, columns * 3).forEach(([person, state], i) => {
                seen.add(person.id);
                let actor = actors.get(person.id);
                if (!actor) {
                    actor = createActor(person);
                    actors.set(person.id, actor);
                }
                const home = [room.x - ((columns - 1) * 2.5) / 2 + (i % columns) * 2.5, room.z - 1.8 + Math.floor(i / columns) * 2.1];
                actor.person = person;
                actor.state = state;
                actor.label.textContent = `${state === "idle" ? "💤 " : ""}${person.name.split(/\s+/)[0]}`;
                actor.label.dataset.state = state;
                actor.group.traverse((node) => {
                    if (node.material) {
                        node.material.transparent = state === "offline";
                        node.material.opacity = state === "offline" ? 0.45 : 1;
                    }
                });
                const moved = actor.room !== room.key;
                if (moved || actor.home[0] !== home[0] || actor.home[1] !== home[1]) {
                    // Laluan: pintu bilik lama -> koridor -> pintu bilik baru -> tempat
                    const path = [];
                    if (moved) {
                        if (actor.room) {
                            const from = doorOf(roomOf(actor.room));
                            path.push(from, [from[0], 0]);
                        }
                        const to = doorOf(room);
                        path.push([to[0], 0], to);
                    }
                    path.push(home);
                    actor.path = path;
                    actor.room = room.key;
                    actor.home = home;
                    if (calm) {
                        actor.group.position.set(home[0], 0, home[1]);
                        actor.path = [];
                    }
                }
            });
        });
        actors.forEach((actor, id) => {
            if (seen.has(id))
                return;
            scene.remove(actor.group);
            actor.label.remove();
            actors.delete(id);
        });
        showInfo();
    };
    // Kamera orbit: seret untuk pusing, roda / cubit untuk zoom
    const view = { theta: 0.55, phi: 0.82, zoom: 1 };
    // Mod pemain: pandangan mata, bergerak sendiri di dalam bangunan
    const walk = { on: false, x: -21, z: 0, yaw: Math.PI / 2, pitch: -0.05 };
    const keys = new Set();
    let obstacles = [];
    // Kolam berbentuk bulat; jalan raya berada di luar sempadan (z > 17.6)
    const blocked = (x, z) => x < -45 || x > 45 || z < -24 || z > 17.6 ||
        Math.hypot(x - 27, z - 1.5) < 5.6 ||
        obstacles.some((b) => x > b.min.x - 0.4 && x < b.max.x + 0.4 && z > b.min.z - 0.4 && z < b.max.z + 0.4);
    // Orang lain juga pejal, tetapi sentiasa boleh berundur daripadanya
    const bumps = (x, z) => [...actors.values()].some((actor) => {
        const at = actor.group.position;
        const next = Math.hypot(at.x - x, at.z - z);
        return next < 0.75 && next < Math.hypot(at.x - walk.x, at.z - walk.z);
    });
    const step = (delta) => {
        const held = (...codes) => (codes.some((c) => keys.has(c)) ? 1 : 0);
        walk.yaw += (held("ArrowLeft", "KeyQ") - held("ArrowRight", "KeyE")) * 2 * delta;
        const ahead = held("KeyW", "ArrowUp") - held("KeyS", "ArrowDown");
        const side = held("KeyD") - held("KeyA");
        const speed = (held("ShiftLeft", "ShiftRight") ? 8 : 4.5) * delta;
        // Dipecahkan kepada langkah kecil supaya tidak terlompat dinding bila frame lambat
        const parts = Math.max(1, Math.ceil(speed / 0.1));
        for (let i = 0; i < parts; i++) {
            const x = walk.x + ((Math.sin(walk.yaw) * ahead - Math.cos(walk.yaw) * side) * speed) / parts;
            const z = walk.z + ((Math.cos(walk.yaw) * ahead + Math.sin(walk.yaw) * side) * speed) / parts;
            if (!blocked(x, walk.z) && !bumps(x, walk.z))
                walk.x = x;
            if (!blocked(walk.x, z) && !bumps(walk.x, z))
                walk.z = z;
        }
    };
    const placeCamera = () => {
        if (walk.on) {
            camera.position.set(walk.x, 1.7, walk.z);
            camera.lookAt(walk.x + Math.sin(walk.yaw) * Math.cos(walk.pitch), 1.7 + Math.sin(walk.pitch), walk.z + Math.cos(walk.yaw) * Math.cos(walk.pitch));
            camera.updateMatrixWorld();
            return;
        }
        const aspect = stage.clientWidth / stage.clientHeight;
        const radius = (aspect < 1 ? 70 / Math.max(aspect, 0.55) : 58) * view.zoom;
        camera.position.set(radius * Math.sin(view.phi) * Math.sin(view.theta), radius * Math.cos(view.phi), radius * Math.sin(view.phi) * Math.cos(view.theta));
        camera.lookAt(0, 0, 0);
        camera.updateMatrixWorld();
    };
    const resize = () => {
        renderer.setSize(stage.clientWidth, stage.clientHeight);
        camera.aspect = stage.clientWidth / stage.clientHeight;
        camera.updateProjectionMatrix();
    };
    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
    const pointers = new Map();
    let dragged = 0;
    const canvas = renderer.domElement;
    const spread = () => {
        const [a, b] = [...pointers.values()];
        return Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
    };
    canvas.addEventListener("pointerdown", (e) => {
        canvas.setPointerCapture(e.pointerId);
        pointers.set(e.pointerId, e);
        if (pointers.size === 1)
            dragged = 0;
    });
    canvas.addEventListener("pointermove", (e) => {
        const last = pointers.get(e.pointerId);
        if (!last)
            return;
        const before = pointers.size === 2 ? spread() : 0;
        pointers.set(e.pointerId, e);
        dragged += Math.abs(e.clientX - last.clientX) + Math.abs(e.clientY - last.clientY);
        if (walk.on) {
            walk.yaw -= (e.clientX - last.clientX) * 0.005;
            walk.pitch = clamp(walk.pitch - (e.clientY - last.clientY) * 0.004, -0.8, 0.8);
            return;
        }
        if (pointers.size === 2) {
            view.zoom = clamp((view.zoom * before) / Math.max(spread(), 1), 0.4, 2);
        }
        else {
            view.theta -= (e.clientX - last.clientX) * 0.006;
            view.phi = clamp(view.phi - (e.clientY - last.clientY) * 0.005, 0.02, 1.35);
        }
    });
    const release = (e) => {
        pointers.delete(e.pointerId);
    };
    canvas.addEventListener("pointercancel", release);
    canvas.addEventListener("pointerup", (e) => {
        release(e);
        if (dragged > 8)
            return;
        const rect = canvas.getBoundingClientRect();
        const point = new THREE.Vector2(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
        const ray = new THREE.Raycaster();
        ray.setFromCamera(point, camera);
        const groups = [...actors.values()].map((a) => a.group);
        const person = ray.intersectObjects(groups, true)[0];
        const floor = ray.intersectObjects(floors, false)[0];
        let node = person === null || person === void 0 ? void 0 : person.object;
        while (node && !node.userData.id)
            node = node.parent;
        selected = node ? { type: "person", key: node.userData.id } : floor ? { type: "room", key: floor.object.userData.room } : null;
        showInfo();
    });
    canvas.addEventListener("wheel", (e) => {
        e.preventDefault();
        view.zoom = clamp(view.zoom * (e.deltaY > 0 ? 1.08 : 0.92), 0.4, 2);
    }, { passive: false });
    const pad = document.getElementById("ofPad");
    const where = document.getElementById("ofWhere");
    const setWalk = (on) => {
        walk.on = on;
        keys.clear();
        pad.hidden = where.hidden = !on;
        camera.fov = on ? 70 : 40;
        camera.near = on ? 0.1 : 1;
        camera.updateProjectionMatrix();
        // Dinding jadi lebih pejal apabila berjalan di dalam
        walls.children.forEach((wallMesh) => (wallMesh.material.opacity = on ? 0.8 : 0.28));
        stage.classList.toggle("is-walking", on);
        if (on) {
            walls.visible = true;
            scene.updateMatrixWorld(true);
            // Setiap bahagian objek dikira; lantai dan permaidani yang leper diabaikan
            const solid = [];
            const collect = (root, headroom) => root.traverse((node) => {
                if (!node.isMesh)
                    return;
                const b = new THREE.Box3().setFromObject(node);
                if (b.max.y - b.min.y > 0.08 && b.max.y > -0.3 && b.min.y < headroom)
                    solid.push(b);
            });
            collect(walls, 1.6);
            collect(furniture, 1.6);
            collect(outdoors, 0.45); // daun pokok tinggi tidak menghalang, batangnya sahaja
            obstacles = solid;
            Object.assign(walk, { x: -21, z: 0, yaw: Math.PI / 2, pitch: -0.05 });
            canvas.focus();
        }
    };
    canvas.tabIndex = 0;
    const controls = ["KeyW", "KeyA", "KeyS", "KeyD", "KeyQ", "KeyE", "ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight", "ShiftLeft", "ShiftRight"];
    window.addEventListener("keydown", (e) => {
        if (!walk.on)
            return;
        if (e.code === "Escape")
            setWalk(false);
        if (controls.includes(e.code)) {
            keys.add(e.code);
            e.preventDefault();
        }
    });
    window.addEventListener("keyup", (e) => keys.delete(e.code));
    window.addEventListener("blur", () => keys.clear());
    pad.querySelectorAll("[data-key]").forEach((button) => {
        const code = button.dataset.key;
        button.addEventListener("pointerdown", (e) => {
            button.setPointerCapture(e.pointerId);
            keys.add(code);
        });
        ["pointerup", "pointercancel", "lostpointercapture"].forEach((name) => button.addEventListener(name, () => keys.delete(code)));
        button.addEventListener("contextmenu", (e) => e.preventDefault());
    });
    // Butang pandangan dan lapisan
    document.querySelectorAll("[data-view]").forEach((button) => {
        button.addEventListener("click", () => {
            setWalk(button.dataset.view === "walk");
            if (walk.on)
                return;
            const top = button.dataset.view === "top";
            Object.assign(view, { theta: top ? 0 : 0.55, phi: top ? 0.02 : 0.82, zoom: 1 });
        });
    });
    document.querySelectorAll("[data-layer]").forEach((box) => {
        box.addEventListener("change", () => {
            if (box.dataset.layer === "walls")
                walls.visible = box.checked;
            if (box.dataset.layer === "furniture")
                furniture.visible = box.checked;
            if (box.dataset.layer === "outside")
                outdoors.visible = box.checked;
            if (box.dataset.layer === "names")
                labels.hidden = !box.checked;
        });
    });
    const project = (node, at) => {
        const p = at.clone().project(camera);
        // Sembunyikan label di belakang kamera atau terlalu jauh semasa berjalan
        const hide = p.z > 1 || (walk.on && camera.position.distanceTo(at) > 14);
        node.style.visibility = hide ? "hidden" : "visible";
        node.style.transform = `translate(-50%,-100%) translate(${((p.x + 1) / 2) * stage.clientWidth}px,${((1 - p.y) / 2) * stage.clientHeight}px)`;
    };
    const clock = new THREE.Clock();
    const above = new THREE.Vector3();
    const frame = () => {
        const delta = Math.min(clock.getDelta(), 0.1);
        const time = clock.elapsedTime;
        actors.forEach((actor) => {
            const { group } = actor;
            const next = actor.path[0];
            let walking = false;
            if (next) {
                const dx = next[0] - group.position.x;
                const dz = next[1] - group.position.z;
                const distance = Math.hypot(dx, dz);
                const step = 4.5 * delta;
                if (distance <= step) {
                    group.position.set(next[0], 0, next[1]);
                    actor.path.shift();
                }
                else {
                    group.position.x += (dx / distance) * step;
                    group.position.z += (dz / distance) * step;
                    group.rotation.y = Math.atan2(dx, dz);
                    walking = true;
                }
            }
            group.position.y = walking ? Math.abs(Math.sin(time * 9)) * 0.14 : 0;
            group.userData.legs.forEach((leg, i) => (leg.rotation.x = walking ? Math.sin(time * 9 + i * Math.PI) * 0.6 : 0));
        });
        if (!calm)
            animate(delta);
        if (walk.on) {
            step(delta);
            const room = rooms.find((r) => Math.abs(walk.x - r.x) < r.w / 2 && Math.abs(walk.z - r.z) < r.d / 2);
            const place = room ? room.title : Math.abs(walk.x) < 18 && Math.abs(walk.z) < 2 ? "Koridor" : "Luar bangunan";
            const nearby = [...actors.values()].find((a) => Math.hypot(a.group.position.x - walk.x, a.group.position.z - walk.z) < 2.5);
            const text = `📍 ${place}${nearby ? ` · 👋 ${nearby.person.name} (${stateText[nearby.state]})` : ""}`;
            if (where.textContent !== text)
                where.textContent = text;
        }
        placeCamera();
        renderer.render(scene, camera);
        tags.forEach((tag) => project(tag.node, tag.at));
        actors.forEach((actor) => project(actor.label, above.set(actor.group.position.x, 2.35, actor.group.position.z)));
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
            ["online", "idle", "offline"].forEach((state) => set(`of-${state}`, String(latest[state].length)));
            set("ofUpdated", `Dikemas kini ${new Date().toLocaleTimeString("ms-MY")}`);
            update();
        }
        catch {
            set("ofUpdated", "Gagal ambil data. Muat semula page.");
        }
    };
    new ResizeObserver(resize).observe(stage);
    resize();
    showInfo();
    renderer.setAnimationLoop(frame);
    void refresh();
    window.setInterval(() => void refresh(), 10000);
})();
