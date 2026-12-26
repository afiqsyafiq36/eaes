"use strict";
// Haiwan berkeliaran dan kesan cuaca pada persekitaran luar. Paparan sahaja.
(() => {
    const win = window;
    const GROUND = -0.6;
    win.eaesLife = (THREE, scene, outside) => {
        const materials = new Map();
        const mat = (color) => {
            if (!materials.has(color))
                materials.set(color, new THREE.MeshLambertMaterial({ color }));
            return materials.get(color);
        };
        const mesh = (parent, geometry, color, x, y, z) => {
            const m = new THREE.Mesh(geometry, mat(color));
            m.position.set(x, y, z);
            m.castShadow = true;
            parent.add(m);
            return m;
        };
        const box = (p, w, h, d, x, y, z, c) => mesh(p, new THREE.BoxGeometry(w, h, d), c, x, y, z);
        const between = (a, b) => a + Math.random() * (b - a);
        /* ---------- Barang luar: boleh bergoyang, diliputi salji dan diterbangkan ---------- */
        const props = [];
        // soft: berapa banyak ia bergoyang bila angin
        const prop = (node, soft) => {
            const item = { node, soft, caps: [], state: "home", time: 0, angle: 0, radius: 0, hold: 0, home: node.position.clone(), turn: node.rotation.clone() };
            props.push(item);
            return item;
        };
        // Lapisan salji pada bahagian atas sesuatu objek
        const cap = (item, geometry, x, y, z) => {
            const snow = mesh(item.node, geometry, 0xf7fbff, x, y, z);
            snow.userData.ghost = true;
            snow.visible = false;
            item.caps.push(snow);
        };
        const dome = (r) => new THREE.SphereGeometry(r, 12, 8, 0, Math.PI * 2, 0, Math.PI * 0.42);
        const slab = (w, d) => new THREE.BoxGeometry(w, 0.14, d);
        /* ---------- Haiwan ---------- */
        const pets = [];
        const animal = (color, patch, scale, dog) => {
            const node = new THREE.Group();
            box(node, 0.32, 0.3, 0.7, 0, 0.42, 0, color);
            box(node, 0.34, 0.12, 0.24, 0, 0.53, -0.08, patch);
            box(node, 0.34, 0.3, 0.3, 0, 0.68, 0.42, color);
            box(node, 0.2, 0.12, 0.1, 0, 0.61, 0.6, patch);
            [-0.08, 0.08].forEach((x) => box(node, 0.05, 0.05, 0.02, x, 0.72, 0.58, 0x1d2233));
            [-0.11, 0.11].forEach((x) => {
                if (dog)
                    box(node, 0.09, 0.24, 0.12, x * 1.7, 0.7, 0.4, patch);
                else
                    mesh(node, new THREE.ConeGeometry(0.08, 0.17, 4), color, x, 0.9, 0.4);
            });
            const legs = [[-0.11, 0.24], [0.11, 0.24], [-0.11, -0.24], [0.11, -0.24]].map(([x, z]) => {
                const leg = new THREE.Group();
                leg.position.set(x, 0.3, z);
                box(leg, 0.1, 0.3, 0.1, 0, -0.15, 0, color);
                node.add(leg);
                return leg;
            });
            const tail = new THREE.Group();
            tail.position.set(0, 0.55, -0.34);
            box(tail, 0.09, dog ? 0.3 : 0.55, 0.09, 0, dog ? 0.14 : 0.26, 0, color);
            tail.rotation.x = -0.6;
            node.add(tail);
            node.scale.setScalar(scale);
            node.traverse((part) => (part.userData.ghost = true)); // haiwan tidak menghalang pemain
            scene.add(node); // haiwan dan cleaner kekal nampak walaupun lapisan persekitaran ditutup
            return { node, legs, tail };
        };
        /* ---------- Laluan: bilik <-> koridor <-> luar bangunan ---------- */
        // [x tengah, arah (-1 atas, 1 bawah), lebar]
        const rooms = [[-12, -1, 12], [0, -1, 12], [12, -1, 12], [-13.5, 1, 9], [-4.5, 1, 9], [9, 1, 18]];
        const nodes = { CW: [-18.5, 0], CE: [18.5, 0], W: [-21, 0], E: [21, 0], NW: [-21, -13], NE: [21, -13], SW: [-21, 13], SE: [21, 13] };
        rooms.forEach(([x, side], i) => {
            nodes[`in${i}`] = [x, side * 3.2];
            nodes[`out${i}`] = [x, 0];
        });
        const corridor = ["CW", "CE", ...rooms.map((_, i) => `out${i}`)];
        const links = [["W", "CW"], ["E", "CE"], ["W", "NW"], ["W", "SW"], ["E", "NE"], ["E", "SE"], ["NW", "NE"], ["SW", "SE"]];
        rooms.forEach((_, i) => links.push([`in${i}`, `out${i}`]));
        corridor.forEach((a, i) => corridor.slice(i + 1).forEach((b) => links.push([a, b])));
        const regionOf = ([x, z]) => {
            if (Math.abs(x) <= 18.6 && Math.abs(z) < 2)
                return "hall";
            if (Math.abs(x) <= 18.6 && Math.abs(z) < 11.6) {
                const i = rooms.findIndex(([at, side, w]) => side === Math.sign(z) && Math.abs(x - at) <= w / 2);
                return i < 0 ? "hall" : `room${i}`;
            }
            return z <= -11.6 ? "N" : z >= 11.6 ? "S" : x < 0 ? "west" : "east";
        };
        const portals = (region) => {
            if (region === "hall")
                return corridor;
            if (region.startsWith("room"))
                return [`in${region.slice(4)}`];
            return { N: ["NW", "NE"], S: ["SW", "SE"], west: ["W", "NW", "SW"], east: ["E", "NE", "SE"] }[region];
        };
        // Laluan terpendek melalui pintu supaya tidak menembusi dinding
        const route = (from, to) => {
            const start = regionOf(from);
            const goal = regionOf(to);
            if (start === goal)
                return [to];
            const all = { ...nodes, from, to };
            const edges = [...links, ...portals(start).map((n) => ["from", n]), ...portals(goal).map((n) => [n, "to"])];
            const cost = { from: 0 };
            const back = {};
            const open = new Set(Object.keys(all));
            while (open.size) {
                let best = "";
                open.forEach((n) => {
                    if (n in cost && (!best || cost[n] < cost[best]))
                        best = n;
                });
                if (!best || best === "to")
                    break;
                open.delete(best);
                edges.forEach(([a, b]) => {
                    const next = a === best ? b : b === best ? a : "";
                    if (!next || !open.has(next))
                        return;
                    const total = cost[best] + Math.hypot(all[next][0] - all[best][0], all[next][1] - all[best][1]);
                    if (!(next in cost) || total < cost[next]) {
                        cost[next] = total;
                        back[next] = best;
                    }
                });
            }
            const path = [];
            for (let n = "to"; n !== "from" && back[n]; n = back[n])
                path.unshift(all[n]);
            return path;
        };
        const roomSpot = (i) => {
            const [x, side, w] = rooms[i];
            return [x + between(-(w / 2 - 1.8), w / 2 - 1.8), side * between(3, 6.5)];
        };
        const anywhere = (indoorOnly) => {
            const roll = Math.random() * (indoorOnly ? 0.45 : 1);
            if (roll < 0.1)
                return [between(-17, 17), between(-0.9, 0.9)];
            if (roll < 0.45)
                return roomSpot(Math.floor(Math.random() * rooms.length));
            const zone = [[-38, 38, -23, -13], [-38, 38, 12.5, 17], [-38, -20.5, -11, 11], [20.5, 38, -11, 11]][Math.floor(Math.random() * 4)];
            return [between(zone[0], zone[1]), between(zone[2], zone[3])];
        };
        const inBuilding = (x, z) => Math.abs(x) < 18.6 && Math.abs(z) < 11.6;
        const release = (color, patch, scale = 1.25, dog = false) => {
            const parts = animal(color, patch, scale, dog);
            const at = anywhere(false);
            parts.node.position.set(at[0], inBuilding(at[0], at[1]) ? 0 : GROUND, at[1]);
            pets.push({ ...parts, path: [], wait: between(0, 3), speed: dog ? 2.6 : 1.8, indoor: inBuilding(at[0], at[1]) });
        };
        release(0xf29a3a, 0xfff1dc);
        release(0x6b7390, 0xf2f4fa);
        release(0x2b2f3d, 0xf2f4fa);
        release(0xf2f4fa, 0xe59a12);
        release(0xf29a3a, 0x2b2f3d);
        release(0xb98a5a, 0x7a5236, 1.6, true);
        const birds = Array.from({ length: 7 }, (_, i) => {
            const node = new THREE.Group();
            box(node, 0.16, 0.12, 0.45, 0, 0, 0, [0x2b2f3d, 0xf2f4fa, 0x2446c7][i % 3]);
            const wings = [-1, 1].map((side) => {
                const wing = new THREE.Group();
                box(wing, 0.55, 0.04, 0.24, side * 0.3, 0, 0, [0x2b2f3d, 0xf2f4fa, 0x2446c7][i % 3]);
                node.add(wing);
                return wing;
            });
            node.traverse((part) => (part.userData.ghost = true));
            outside.add(node);
            return { node, wings, radius: between(16, 32), height: between(7, 12), phase: between(0, 6.3), speed: between(0.18, 0.34) };
        });
        // Gerakkan objek sepanjang laluannya; pulangkan true jika sedang berjalan
        const travel = (node, path, speed, delta) => {
            const next = path[0];
            let moving = false;
            if (next) {
                const dx = next[0] - node.position.x;
                const dz = next[1] - node.position.z;
                const distance = Math.hypot(dx, dz);
                const step = speed * delta;
                if (distance <= step) {
                    node.position.x = next[0];
                    node.position.z = next[1];
                    path.shift();
                }
                else {
                    node.position.x += (dx / distance) * step;
                    node.position.z += (dz / distance) * step;
                    node.rotation.y = Math.atan2(dx, dz);
                    moving = true;
                }
            }
            // Elak kolam
            const px = node.position.x - 27;
            const pz = node.position.z - 1.5;
            const pond = Math.hypot(px, pz);
            if (pond < 5.7) {
                node.position.x = 27 + (px / (pond || 1)) * 5.7;
                node.position.z = 1.5 + (pz / (pond || 1)) * 5.7;
                // Sasaran di dalam kolam: anggap sudah sampai
                if (path[0] && Math.hypot(path[0][0] - 27, path[0][1] - 1.5) < 5.9)
                    path.shift();
            }
            node.position.y = inBuilding(node.position.x, node.position.z) ? 0 : GROUND;
            return moving;
        };
        /* ---------- Cleaner ---------- */
        const cleaner = (() => {
            const group = win.eaesAvatar(THREE, "cleaner", "Cleaner");
            group.traverse((part) => (part.userData.ghost = true));
            group.position.set(-15, 0, 0);
            scene.add(group);
            const tool = (build) => {
                const g = new THREE.Group();
                build(g);
                g.visible = false;
                g.traverse((part) => (part.userData.ghost = true));
                group.add(g);
                return g;
            };
            const stick = (g, head, w) => {
                box(g, 0.05, 1.25, 0.05, 0.2, 0.65, 0.5, 0x8a6a4a).rotation.x = -0.25;
                box(g, w, 0.14, 0.2, 0.2, 0.07, 0.66, head);
            };
            const tools = {
                penyapu: tool((g) => stick(g, 0xe59a12, 0.55)),
                mop: tool((g) => {
                    stick(g, 0xe8eef7, 0.45);
                    box(g, 0.35, 0.35, 0.35, -0.55, 0.18, 0.4, 0x2446c7);
                    box(g, 0.32, 0.55, 0.05, 0.85, 0.28, 0.3, 0xffd34d); // papan lantai basah
                }),
                kain: tool((g) => void box(g, 0.24, 0.06, 0.24, 0.1, 0.95, 0.52, 0xffd34d)),
                penyiram: tool((g) => {
                    box(g, 0.26, 0.22, 0.18, 0.2, 0.92, 0.45, 0x2f9e68);
                    box(g, 0.05, 0.05, 0.26, 0.2, 1, 0.65, 0x2f9e68).rotation.x = 0.4;
                }),
                sampah: tool((g) => void mesh(g, new THREE.SphereGeometry(0.26, 10, 8), 0x2b2b33, 0.42, 0.55, 0.15)),
                cawan: tool((g) => void box(g, 0.14, 0.18, 0.14, 0.18, 1.12, 0.45, 0xffffff)),
            };
            const tasks = [
                { text: "Menyapu koridor", tool: "penyapu", area: "hall" },
                { text: "Mop lantai lobi", tool: "mop", area: "room0" },
                { text: "Mop bilik rekod", tool: "mop", area: "room2" },
                { text: "Lap meja survey", tool: "kain", at: [-3, -8.4] },
                { text: "Lap meja kafe", tool: "kain", at: [5, 7.4] },
                { text: "Siram pokok", tool: "penyiram", at: [-7.2, -8.9] },
                { text: "Siram pokok koridor", tool: "penyiram", at: [6, -0.6] },
                { text: "Buang sampah", tool: "sampah", at: [-21.6, 4.6], outdoor: true },
                { text: "Sapu halaman depan", tool: "penyapu", at: [3, 13], outdoor: true },
                { text: "Sapu daun belakang", tool: "penyapu", at: [8, -15], outdoor: true },
                { text: "Rehat minum kopi", tool: "cawan", at: [5.5, 8.9] },
            ];
            // Tong sampah berhampiran pintu masuk
            box(outside, 0.8, 1, 0.8, -21.6, GROUND + 0.5, 5.6, 0x2f9e68);
            box(outside, 0.9, 0.1, 0.9, -21.6, GROUND + 1.05, 5.6, 0x1d2233);
            let task = tasks[0];
            let path = [];
            let busy = 0;
            let sweep = 0;
            const next = (bad) => {
                var _a;
                const choices = tasks.filter((t) => t !== task && !(bad && t.outdoor));
                task = choices[Math.floor(Math.random() * choices.length)];
                const goal = (_a = task.at) !== null && _a !== void 0 ? _a : (task.area === "hall" ? [between(-14, 14), 0] : roomSpot(Number(task.area.slice(4))));
                path = route([group.position.x, group.position.z], goal);
                busy = between(6, 12);
                sweep = 0;
                Object.values(tools).forEach((g) => (g.visible = false));
                // Sampah diangkut semasa berjalan; alatan lain dibawa terus
                tools[task.tool].visible = true;
            };
            const state = {
                group,
                label: "Cleaner",
                update(delta, time, bad) {
                    if (bad && task.outdoor)
                        next(true);
                    const walking = travel(group, path, 2.4, delta);
                    const working = !path.length;
                    if (working) {
                        busy -= delta;
                        sweep += delta;
                        if (busy <= 0)
                            next(bad);
                    }
                    const cleaning = working && task.tool !== "cawan" && task.tool !== "sampah";
                    if (cleaning)
                        group.rotation.y += Math.cos(sweep * 2.2) * delta * 1.2;
                    if (working && task.tool === "sampah")
                        tools.sampah.visible = false;
                    group.userData.legs.forEach((leg, i) => (leg.rotation.x = walking ? Math.sin(time * 9 + i * Math.PI) * 0.6 : 0));
                    group.userData.arms.forEach((arm, i) => (arm.rotation.x = cleaning ? -0.9 + Math.sin(time * 6 + i) * 0.35 : walking ? -0.5 : -0.2));
                    state.label = `🧹 ${working ? task.text : `Pergi ${task.text.toLowerCase()}`}`;
                },
            };
            next(false);
            return state;
        })();
        let time = 0;
        let snow = 0;
        const update = (delta, weather) => {
            time += delta;
            const tornado = weather.extra === "puting";
            const bad = tornado || weather.wind > 5 || !!(weather.fall && weather.fall !== "daun");
            // Salji terkumpul perlahan-lahan dan cair bila cuaca berubah
            snow = Math.max(0, Math.min(1, snow + (weather.fall === "salji" ? delta / 7 : -delta / 4)));
            pets.forEach((pet) => {
                // Cuaca buruk: cari tempat berteduh dalam bangunan
                if (bad && !pet.indoor) {
                    const goal = anywhere(true);
                    pet.path = route([pet.node.position.x, pet.node.position.z], goal);
                    pet.indoor = true;
                    pet.wait = 0;
                }
                if (!pet.path.length) {
                    pet.wait -= delta;
                    if (pet.wait <= 0) {
                        const goal = anywhere(bad);
                        pet.indoor = inBuilding(goal[0], goal[1]);
                        pet.path = route([pet.node.position.x, pet.node.position.z], goal);
                        pet.wait = between(1.5, 6);
                    }
                }
                const hurry = bad && pet.path.length > 0 && !inBuilding(pet.node.position.x, pet.node.position.z);
                const moving = travel(pet.node, pet.path, pet.speed * (hurry ? 2.4 : 1), delta);
                pet.legs.forEach((leg, i) => (leg.rotation.x = moving ? Math.sin(time * (hurry ? 16 : 10) + (i % 3 ? Math.PI : 0)) * 0.6 : 0));
                pet.tail.rotation.z = Math.sin(time * (moving ? 6 : 2) + pet.speed * 9) * 0.35;
            });
            cleaner.update(delta, time, bad);
            birds.forEach((bird, i) => {
                bird.node.visible = !bad;
                const a = bird.phase + time * bird.speed;
                bird.node.position.set(Math.cos(a) * bird.radius, bird.height + Math.sin(time + i) * 0.6, Math.sin(a) * bird.radius * 0.7);
                bird.node.rotation.y = Math.atan2(-Math.sin(a), Math.cos(a) * 0.7);
                bird.wings.forEach((wing, side) => (wing.rotation.z = Math.sin(time * 9 + i) * 0.6 * (side ? 1 : -1)));
            });
            const eye = weather.twister;
            props.forEach((item, i) => {
                const { node } = item;
                item.caps.forEach((part) => {
                    part.visible = snow > 0.03;
                    part.scale.set(0.6 + 0.4 * snow, Math.max(snow, 0.05), 0.6 + 0.4 * snow);
                });
                if (!tornado && (item.state === "flying" || item.state === "fallen"))
                    item.state = "returning";
                if (tornado && item.state === "home" && item.soft >= 0 && Math.hypot(node.position.x - eye.x, node.position.z - eye.z) < 7) {
                    item.state = "flying";
                    item.home.copy(node.position); // kereta bergerak kembali ke tempat ia disambar
                    item.time = 0;
                    item.angle = Math.atan2(node.position.z - eye.z, node.position.x - eye.x);
                    item.radius = Math.hypot(node.position.x - eye.x, node.position.z - eye.z);
                    item.hold = between(3.5, 7);
                }
                if (item.state === "flying") {
                    item.time += delta;
                    item.angle += delta * 3.2;
                    const rise = Math.min(item.time / 2.5, 1);
                    const height = rise * (3 + (i % 5) * 1.7);
                    // Berpusing di luar corong supaya jelas kelihatan
                    const radius = item.radius * (1 - rise) + (1.8 + height * 0.36 + (i % 3) * 0.7) * rise;
                    const goal = new THREE.Vector3(eye.x + Math.cos(item.angle) * radius, GROUND + height, eye.z + Math.sin(item.angle) * radius);
                    node.position.lerp(goal, Math.min(1, delta * 6));
                    node.rotation.x += delta * 2.1;
                    node.rotation.z += delta * 1.4;
                    if (item.time > item.hold) {
                        item.state = "fallen";
                        item.time = 0;
                    }
                }
                else if (item.state === "fallen") {
                    // Tercampak keluar lalu jatuh terbaring
                    item.time += delta;
                    if (node.position.y > GROUND + 0.4) {
                        node.position.y -= delta * (6 + item.time * 10);
                        node.position.x += Math.cos(item.angle) * delta * 7;
                        node.position.z += Math.sin(item.angle) * delta * 7;
                    }
                    else {
                        node.position.y = GROUND + 0.4;
                        node.rotation.x = 0;
                        node.rotation.z = Math.PI / 2;
                    }
                    if (item.time > 14)
                        item.state = "returning";
                }
                else if (item.state === "returning") {
                    node.position.lerp(item.home, Math.min(1, delta * 2));
                    node.rotation.x += (item.turn.x - node.rotation.x) * Math.min(1, delta * 3);
                    node.rotation.z += (item.turn.z - node.rotation.z) * Math.min(1, delta * 3);
                    if (node.position.distanceTo(item.home) < 0.05) {
                        node.position.copy(item.home);
                        node.rotation.copy(item.turn);
                        item.state = "home";
                    }
                }
                else if (item.soft > 0) {
                    const gust = 0.7 + Math.sin(time * 1.7 + i) * 0.3;
                    const lean = Math.min(weather.wind, 22) * 0.011 * gust * item.soft;
                    node.rotation.z = item.turn.z - lean - Math.sin(time * (2 + weather.wind * 0.25) + i * 1.3) * (0.012 + lean * 0.3) * item.soft;
                }
            });
        };
        return { prop, cap, dome, slab, update, cleaner, ground: GROUND };
    };
})();
