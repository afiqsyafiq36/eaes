"use strict";
// Hiasan pejabat maya: perabot dalaman dan persekitaran luar. Hanya paparan, tiada data.
(() => {
    const win = window;
    win.eaesDecorate = (THREE, scene, inside, outside) => {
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
            m.receiveShadow = true;
            parent.add(m);
            return m;
        };
        const box = (p, w, h, d, x, y, z, c) => mesh(p, new THREE.BoxGeometry(w, h, d), c, x, y, z);
        const cyl = (p, top, bottom, h, x, y, z, c) => mesh(p, new THREE.CylinderGeometry(top, bottom, h, 16), c, x, y, z);
        const ball = (p, r, x, y, z, c) => mesh(p, new THREE.SphereGeometry(r, 12, 10), c, x, y, z);
        const flat = (p, w, d, x, y, z, c) => {
            const m = box(p, w, 0.04, d, x, y, z, c);
            m.castShadow = false;
            return m;
        };
        /* ---------- Dalam bangunan ---------- */
        const chair = (x, z, color = 0x2f3b66, turn = 0) => {
            const g = new THREE.Group();
            box(g, 0.7, 0.12, 0.7, 0, 0.55, 0, color);
            box(g, 0.7, 0.75, 0.12, 0, 0.98, 0.3, color);
            cyl(g, 0.08, 0.08, 0.5, 0, 0.27, 0, 0x6b7390);
            cyl(g, 0.35, 0.35, 0.06, 0, 0.04, 0, 0x6b7390);
            g.position.set(x, 0, z);
            g.rotation.y = turn;
            inside.add(g);
        };
        const rug = (x, z, w, d, c, edge) => {
            flat(inside, w, d, x, 0.02, z, edge);
            flat(inside, w - 0.5, d - 0.5, x, 0.035, z, c);
        };
        const board = (x, z, color) => {
            box(inside, 3.2, 1.3, 0.08, x, 1.35, z, 0x55618f);
            box(inside, 3, 1.1, 0.1, x, 1.35, z, color);
            [-0.9, -0.3, 0.3, 0.9].forEach((dx, i) => box(inside, 0.35, 0.3 + (i % 3) * 0.18, 0.13, x + dx, 1.1 + (i % 3) * 0.09, z, [0x2446c7, 0x0e8f9e, 0xe59a12, 0xb92d3c][i]));
        };
        const books = (x, z) => {
            for (let i = 0; i < 11; i++) {
                box(inside, 0.18, 0.42, 0.3, x - 1.2 + i * 0.24, 1.44, z + 0.2, [0x2446c7, 0xb92d3c, 0x0e8f6a, 0xe59a12, 0x6d4bc3][i % 5]);
            }
        };
        const cabinet = (x, z) => {
            box(inside, 1, 1.5, 0.8, x, 0.75, z, 0x9aa4bd);
            [0.45, 0.85, 1.25].forEach((y) => box(inside, 0.4, 0.07, 0.04, x, y, z - 0.42, 0x39446b));
        };
        const cooler = (x, z) => {
            box(inside, 0.6, 1.1, 0.6, x, 0.55, z, 0xf2f4fa);
            cyl(inside, 0.26, 0.26, 0.6, x, 1.42, z, 0x7cc4f0);
        };
        // Lobi: kaunter penyambut tetamu, permaidani, papan tanda
        rug(-12, -6, 6, 4, 0xc9d3f2, 0x2446c7);
        box(inside, 3.4, 1.05, 0.9, -10.2, 0.52, -10, 0x2446c7);
        box(inside, 3.6, 0.1, 1.1, -10.2, 1.1, -10, 0xf2f4fa);
        box(inside, 0.8, 0.5, 0.08, -10.6, 1.42, -10, 0x222b45);
        cooler(-17.3, -6);
        // Bilik survey: meja, kerusi, papan putih
        [-3, 3].forEach((x) => chair(x, -8.9));
        board(0, -10.8, 0xffffff);
        rug(0, -5.6, 8, 4.2, 0xbfd0f7, 0x8aa4ff);
        // Bilik rekod: buku, kabinet, meja baca
        books(9, -10.4);
        books(15, -10.4);
        cabinet(17.2, -7);
        cabinet(17.2, -5.8);
        box(inside, 2.4, 0.12, 1.4, 14.8, 0.85, -4.2, 0xb98a5a);
        cyl(inside, 0.1, 0.1, 0.8, 14.8, 0.42, -4.2, 0x6b7390);
        // Profil: cermin, gambar berbingkai
        box(inside, 1.2, 1.8, 0.1, -12.6, 1.1, 10.8, 0x8a6a4a);
        box(inside, 1, 1.6, 0.12, -12.6, 1.1, 10.8, 0xbfe6f5);
        rug(-13.5, 6.4, 5, 4, 0xbfe8d6, 0x0e8f6a);
        chair(-16, 9.1, 0x0e8f6a, Math.PI);
        // Pentadbir: skrin pemantauan, pencetak
        chair(-6, 9.2, 0xb92d3c, Math.PI);
        [-7.2, -6, -4.8].forEach((x) => {
            box(inside, 1.05, 0.7, 0.08, x, 1.75, 10.8, 0x222b45);
            box(inside, 0.9, 0.55, 0.1, x, 1.75, 10.79, 0x3fd0a0);
        });
        cabinet(-8.2, 8);
        // Kafe: kaunter kopi, mesin layan diri, kerusi keliling meja
        box(inside, 4.4, 1.05, 0.9, 5.5, 0.52, 10.3, 0x7a5236);
        box(inside, 4.6, 0.1, 1.05, 5.5, 1.1, 10.3, 0xf0dcc0);
        box(inside, 0.8, 0.7, 0.6, 4.4, 1.5, 10.3, 0x39446b);
        [5.6, 6.1, 6.6].forEach((x) => cyl(inside, 0.14, 0.11, 0.3, x, 1.3, 10.2, 0xffffff));
        box(inside, 1.1, 2, 0.8, 17.2, 1, 7, 0xb92d3c);
        box(inside, 0.08, 1.4, 0.55, 16.62, 1.15, 7, 0xbfe6f5);
        [5, 11].forEach((x) => {
            chair(x - 1.35, 8.8, 0x7a5236, -Math.PI / 2);
            chair(x + 1.35, 8.8, 0x7a5236, Math.PI / 2);
            cyl(inside, 0.16, 0.12, 0.3, x + 0.2, 1.06, 8.8, 0xffffff);
        });
        rug(9, 6, 12, 3.6, 0xe4c79c, 0xa9774a);
        // Koridor: jalur karpet dan pasu
        flat(inside, 35, 1.3, 0, -0.08, 0, 0x55618f);
        [-6, 6].forEach((x) => {
            cyl(inside, 0.3, 0.22, 0.5, x, 0.25, -1.55, 0xa9633f);
            ball(inside, 0.45, x, 0.8, -1.55, 0x2f9e68);
        });
        /* ---------- Persekitaran luar ---------- */
        const life = win.eaesLife(THREE, scene, outside);
        // Kumpulan berpangsi di aras tanah supaya boleh bergoyang dan diterbangkan
        const stand = (x, z, soft) => {
            const g = new THREE.Group();
            g.position.set(x, life.ground, z);
            outside.add(g);
            return { g, item: life.prop(g, soft) };
        };
        const snowSheet = (w, d, x, z) => {
            const sheet = flat(outside, w, d, x, -0.48, z, 0xf2f6fb);
            sheet.userData.ghost = true;
            sheet.visible = false;
            return sheet;
        };
        flat(outside, 130, 100, 0, -0.62, 0, 0x9fce8a);
        flat(outside, 43, 29, 0, -0.57, 0, 0xd9d6cc);
        // Laluan masuk dari barat dan gerbang pintu
        flat(outside, 14, 3.4, -25, -0.54, 0, 0xc9c2b2);
        [-1.9, 1.9].forEach((z) => box(outside, 0.45, 3.4, 0.45, -19.4, 1.2, z, 0x2446c7));
        box(outside, 1.4, 0.3, 4.8, -19.2, 3, 0, 0x172a86);
        const sign = document.createElement("canvas");
        sign.width = 512;
        sign.height = 128;
        const pen = sign.getContext("2d");
        pen.fillStyle = "#172a86";
        pen.fillRect(0, 0, 512, 128);
        pen.fillStyle = "#ffffff";
        pen.font = "bold 68px sans-serif";
        pen.textAlign = "center";
        pen.textBaseline = "middle";
        pen.fillText("KV DSAZI · EAES", 256, 68);
        const banner = new THREE.Mesh(new THREE.PlaneGeometry(6.4, 1.6), new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(sign), side: THREE.DoubleSide }));
        banner.position.set(-12, 1.7, 15.4);
        outside.add(banner);
        [-14.8, -9.2].forEach((x) => box(outside, 0.2, 1.6, 0.2, x, 0.3, 15.4, 0x6b7390));
        // Jalan raya dan garisan
        flat(outside, 130, 6.5, 0, -0.55, 21.5, 0x4a5068);
        flat(outside, 130, 1.6, 0, -0.53, 17.4 + 8.6, 0xd9d6cc);
        for (let x = -62; x <= 62; x += 5)
            flat(outside, 2.4, 0.18, x, -0.5, 21.5, 0xffe08a);
        // Tempat letak kereta
        flat(outside, 11, 16, -30, -0.55, -10, 0x6a7188);
        for (let z = -17; z <= -3; z += 3.5)
            flat(outside, 6, 0.14, -30, -0.52, z, 0xffffff);
        const car = (color, x, z, soft = 0) => {
            const g = new THREE.Group();
            box(g, 3.2, 0.7, 1.6, 0, 0.55, 0, color);
            box(g, 1.7, 0.65, 1.5, -0.2, 1.2, 0, 0xbfe6f5);
            box(g, 1.75, 0.1, 1.55, -0.2, 1.55, 0, color);
            [-1.05, 1.05].forEach((x) => [-0.82, 0.82].forEach((z) => {
                cyl(g, 0.36, 0.36, 0.25, x, 0.3, z, 0x1d2233).rotation.x = Math.PI / 2;
            }));
            g.position.set(x, life.ground, z);
            outside.add(g);
            const item = life.prop(g, soft);
            life.cap(item, life.slab(1.7, 1.45), -0.2, 1.68, 0);
            life.cap(item, life.slab(0.8, 1.45), 1.15, 0.97, 0);
            g.userData.item = item;
            return g;
        };
        [[-15.3, 0x2446c7], [-11.8, 0xb92d3c], [-4.8, 0xf2f4fa]].forEach(([z, c]) => car(c, -30, z));
        const moving = [car(0xe59a12, -50, 20), car(0x0e8f9e, 40, 23)];
        moving[1].rotation.y = Math.PI;
        // Pokok, semak, lampu, bangku
        const tree = (x, z, s) => {
            const { g, item } = stand(x, z, 1);
            cyl(g, 0.22 * s, 0.3 * s, 1.6 * s, 0, 0.8 * s, 0, 0x7a5236);
            ball(g, 1.15 * s, 0, 2.3 * s, 0, 0x3c9a5f);
            ball(g, 0.85 * s, 0.5 * s, 3 * s, 0.2 * s, 0x4bb170);
            life.cap(item, life.dome(1.2 * s), 0, 2.3 * s, 0);
            life.cap(item, life.dome(0.9 * s), 0.5 * s, 3 * s, 0.2 * s);
        };
        [[-24, -20, 1.2], [-17, -18, 1], [-10, -19, 1.3], [-2, -17.5, 0.9], [6, -19, 1.2], [14, -18, 1], [22, -20, 1.4], [27, -11, 1], [26, 14, 1.1], [33, 4, 1.3], [-24, 9, 1.2], [-31, 7, 0.9], [-27, 15, 1.1], [34, -17, 1.2], [-38, -22, 1.3], [39, 13, 1]].forEach(([x, z, s]) => tree(x, z, s));
        for (let x = -16; x <= 16; x += 4) {
            const bush = stand(x, -13.2, 0.7);
            ball(bush.g, 0.55, 0, 0.35, 0, 0x2f9e68);
            life.cap(bush.item, life.dome(0.6), 0, 0.35, 0);
            const flower = stand(x + 1.2, -13.2, 1.6);
            ball(flower.g, 0.22, 0, 0.2, 0, [0xe0607a, 0xffd34d, 0xb58bf0][Math.abs(x / 4) % 3]);
        }
        [-18, -8, 8, 18].forEach((x) => {
            const { g, item } = stand(x, 16.2, 0.15);
            cyl(g, 0.08, 0.1, 3.2, 0, 1.6, 0, 0x39446b);
            ball(g, 0.28, 0, 3.3, 0, 0xffe9a8);
            life.cap(item, life.dome(0.34), 0, 3.3, 0);
        });
        [6, 12].forEach((x) => {
            const { g, item } = stand(x, 15, 0);
            box(g, 2.4, 0.12, 0.7, 0, 0.55, 0, 0xb98a5a);
            box(g, 2.4, 0.6, 0.12, 0, 0.95, -0.35, 0xb98a5a);
            [-1, 1].forEach((d) => box(g, 0.15, 0.5, 0.6, d, 0.27, 0, 0x39446b));
            life.cap(item, life.slab(2.4, 0.7), 0, 0.68, 0);
        });
        // Kolam dan air pancut
        cyl(outside, 5.2, 5.2, 0.3, 27, -0.5, 1.5, 0xd9d6cc);
        const water = cyl(outside, 4.7, 4.7, 0.14, 27, -0.29, 1.5, 0x6cc3e8);
        water.material = new THREE.MeshLambertMaterial({ color: 0x6cc3e8, transparent: true, opacity: 0.6, depthWrite: false });
        water.castShadow = false;
        const fish = [0xf7941d, 0xe5484d, 0xffffff, 0xf7941d, 0xffd93d, 0xe5484d, 0x2b2f3d].map((color, i) => {
            const node = new THREE.Group();
            ball(node, 0.2, 0, 0, 0, color).scale.set(0.7, 0.55, 1.8);
            const tail = new THREE.Group();
            tail.position.z = -0.34;
            box(tail, 0.05, 0.16, 0.24, 0, 0, -0.1, color);
            node.add(tail);
            node.traverse((part) => (part.userData.ghost = true));
            outside.add(node);
            return { node, tail, radius: 1.3 + (i % 4) * 0.8, phase: i * 0.9, speed: 0.35 + (i % 3) * 0.15 };
        });
        cyl(outside, 0.5, 0.7, 0.9, 27, 0.1, 1.5, 0xd9d6cc);
        const drop = ball(outside, 0.35, 27, 0.9, 1.5, 0xbfe6f5);
        // Tiang bendera
        cyl(outside, 0.09, 0.09, 6, -22, 2.4, 4, 0xb9c0d4);
        const flag = new THREE.Group();
        flag.position.set(-22, 4.8, 4);
        outside.add(flag);
        const cloth = [0, 1, 2, 3].map((i) => box(flag, 0.5, 1.1, 0.06, 0.3 + i * 0.5, 0, 0, 0x2446c7));
        const white = [
            snowSheet(14, 3.4, -25, 0), snowSheet(130, 6.5, 0, 21.5), snowSheet(130, 1.6, 0, 26),
            snowSheet(11, 16, -30, -10), snowSheet(43, 2.5, 0, 13), snowSheet(43, 2.5, 0, -13),
        ];
        const gateSnow = box(outside, 1.5, 0.16, 4.9, -19.2, 3.23, 0, 0xf2f6fb);
        const ice = cyl(outside, 4.72, 4.72, 0.06, 27, -0.19, 1.5, 0xe4f4fb);
        [gateSnow, ice].forEach((part) => (part.userData.ghost = true));
        white.push(gateSnow, ice);
        const sky = win.eaesSky(THREE, scene, mat);
        let time = 0;
        let cover = 0;
        const animate = (delta, camera) => {
            time += delta;
            sky(delta, camera);
            const weather = sky.state();
            life.update(delta, weather);
            cover = Math.max(0, Math.min(1, cover + (weather.fall === "salji" ? delta / 7 : -delta / 4)));
            white.forEach((part) => {
                part.visible = cover > 0.35;
            });
            drop.visible = !ice.visible;
            cloth.forEach((part, i) => {
                const speed = 2 + weather.wind * 0.6;
                part.position.z = Math.sin(time * speed - i * 1.1) * (0.03 + weather.wind * 0.012) * (i + 1) * 0.5;
                part.position.y = -Math.max(0, 6 - weather.wind) * 0.03 * i;
            });
            // Kereta yang disambar puting beliung berhenti bergerak sehingga turun semula
            if (moving[0].userData.item.state === "home")
                moving[0].position.x += delta * 6;
            if (moving[1].userData.item.state === "home")
                moving[1].position.x -= delta * 4.5;
            fish.forEach((one, i) => {
                const way = i % 2 ? 1 : -1;
                const a = one.phase + time * one.speed * way;
                const leap = Math.max(0, Math.sin(time * 0.7 + i * 2.1) - 0.93) / 0.07; // sekali-sekala melompat
                one.node.position.set(27 + Math.cos(a) * one.radius, -0.27 + Math.sin(leap * Math.PI * 0.5) * 0.9, 1.5 + Math.sin(a) * one.radius);
                one.node.rotation.set(-leap * 0.8, Math.atan2(-Math.sin(a) * way, Math.cos(a) * way), 0);
                one.tail.rotation.y = Math.sin(time * 9 + i) * 0.5;
            });
            if (moving[0].position.x > 62)
                moving[0].position.x = -62;
            if (moving[1].position.x < -62)
                moving[1].position.x = 62;
            drop.position.y = 0.9 + Math.abs(Math.sin(time * 2.4)) * 0.6;
        };
        animate.cleaner = life.cleaner;
        return animate;
    };
})();
