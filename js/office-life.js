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
            outside.add(node);
            return { node, legs, tail };
        };
        // Zon bermain [x1, x2, z1, z2] dan laluan ke pintu koridor
        const zones = {
            front: { zone: [-17, 17, 12.4, 14.2], gate: [[-21, 13]] },
            back: { zone: [-17, 17, -15.8, -12.4], gate: [[-21, -13]] },
            west: { zone: [-27, -21, -1, 11], gate: [] },
            hall: { zone: [-16, 16, -0.9, 0.9], gate: [] },
        };
        const release = (where, color, patch, scale = 1.25, dog = false) => {
            const { zone, gate } = zones[where];
            const parts = animal(color, patch, scale, dog);
            const inside = where === "hall";
            parts.node.position.set(between(zone[0], zone[1]), inside ? 0 : GROUND, between(zone[2], zone[3]));
            pets.push({ ...parts, zone, gate, path: [], wait: between(0, 3), speed: dog ? 2.4 : 1.6, sheltered: false, inside });
        };
        release("hall", 0xf29a3a, 0xfff1dc);
        release("hall", 0x6b7390, 0xf2f4fa);
        release("front", 0x2b2f3d, 0xf2f4fa);
        release("back", 0xf2f4fa, 0xe59a12);
        release("west", 0xf29a3a, 0x2b2f3d);
        release("front", 0xb98a5a, 0x7a5236, 1.6, true);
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
        const walk = (pet, delta, time, hurry) => {
            const next = pet.path[0];
            let moving = false;
            if (next) {
                const dx = next[0] - pet.node.position.x;
                const dz = next[1] - pet.node.position.z;
                const distance = Math.hypot(dx, dz);
                const step = pet.speed * (hurry ? 2.4 : 1) * delta;
                if (distance <= step) {
                    pet.node.position.x = next[0];
                    pet.node.position.z = next[1];
                    pet.path.shift();
                    if (!pet.path.length)
                        pet.wait = between(1.5, 6);
                }
                else {
                    pet.node.position.x += (dx / distance) * step;
                    pet.node.position.z += (dz / distance) * step;
                    pet.node.rotation.y = Math.atan2(dx, dz);
                    moving = true;
                }
            }
            const inBuilding = Math.abs(pet.node.position.x) < 18.6 && Math.abs(pet.node.position.z) < 11.6;
            pet.node.position.y = inBuilding ? 0 : GROUND;
            pet.legs.forEach((leg, i) => (leg.rotation.x = moving ? Math.sin(time * (hurry ? 16 : 10) + (i % 3 ? Math.PI : 0)) * 0.6 : 0));
            pet.tail.rotation.z = Math.sin(time * (moving ? 6 : 2) + pet.speed * 9) * 0.35;
        };
        let time = 0;
        let snow = 0;
        const update = (delta, weather) => {
            time += delta;
            const tornado = weather.extra === "puting";
            const bad = tornado || weather.wind > 5 || !!(weather.fall && weather.fall !== "daun");
            // Salji terkumpul perlahan-lahan dan cair bila cuaca berubah
            snow = Math.max(0, Math.min(1, snow + (weather.fall === "salji" ? delta / 7 : -delta / 4)));
            pets.forEach((pet) => {
                // Cuaca buruk: haiwan luar berteduh di koridor, kemudian keluar semula
                if (!pet.inside && bad !== pet.sheltered) {
                    pet.sheltered = bad;
                    const shelter = [between(-16, 2), between(-0.9, 0.9)];
                    const home = [between(pet.zone[0], pet.zone[1]), between(pet.zone[2], pet.zone[3])];
                    pet.path = bad ? [...pet.gate, [-21, 0], shelter] : [[-21, 0], ...pet.gate, home];
                    pet.wait = 0;
                }
                if (!pet.path.length) {
                    pet.wait -= delta;
                    if (pet.wait <= 0 && !pet.sheltered)
                        pet.path = [[between(pet.zone[0], pet.zone[1]), between(pet.zone[2], pet.zone[3])]];
                }
                walk(pet, delta, time, bad && !pet.inside && pet.path.length > 0);
            });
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
        return { prop, cap, dome, slab, update, ground: GROUND };
    };
})();
