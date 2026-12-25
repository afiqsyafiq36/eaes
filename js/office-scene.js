"use strict";
// Hiasan pejabat maya: perabot dalaman dan persekitaran luar. Hanya paparan, tiada data.
(() => {
    const win = window;
    // Suasana ikut jam peranti: warna langit, kedudukan matahari/bulan, bintang dan lampu
    const dayNight = (THREE, scene, mat) => {
        // [jam, langit, warna cahaya, matahari, cahaya sekeliling]
        const frames = [
            [0, 0x0b1230, 0x9db4ff, 0.25, 0.55],
            [5.5, 0x1b2450, 0x9db4ff, 0.25, 0.6],
            [7, 0xffd2a8, 0xffb066, 1.0, 1.2],
            [9, 0xcfe6fb, 0xfff1d6, 1.35, 1.8],
            [13, 0x9fd3ff, 0xffffff, 1.6, 2.0],
            [16.5, 0xc6defa, 0xffe6b8, 1.35, 1.8],
            [18.75, 0xff9a6a, 0xff7a3d, 0.9, 1.1],
            [20, 0x141c42, 0x9db4ff, 0.25, 0.6],
            [24, 0x0b1230, 0x9db4ff, 0.25, 0.55],
        ];
        const lights = scene.children.filter((c) => c.isLight);
        const hemi = lights.find((c) => c.isHemisphereLight);
        const sun = lights.find((c) => c.isDirectionalLight);
        const orb = new THREE.Mesh(new THREE.SphereGeometry(6, 24, 16), new THREE.MeshBasicMaterial({ fog: false }));
        scene.add(orb);
        const points = [];
        for (let i = 0; i < 350; i++) {
            const random = (n) => Math.abs(Math.sin(n * 12.9898) * 43758.5453) % 1;
            const turn = random(i + 1) * Math.PI * 2;
            const up = 0.08 + random(i + 500) * 0.9;
            const flatness = Math.sqrt(1 - up * up);
            points.push(Math.cos(turn) * flatness * 170, up * 170, Math.sin(turn) * flatness * 170);
        }
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute("position", new THREE.Float32BufferAttribute(points, 3));
        const stars = new THREE.Points(geometry, new THREE.PointsMaterial({ color: 0xffffff, size: 1.6, sizeAttenuation: false, fog: false }));
        scene.add(stars);
        const lamps = [[-12, -6.5], [0, -6.5], [12, -6.5], [-9, 6.5], [9, 6.5]].map(([x, z]) => {
            const lamp = new THREE.PointLight(0xffd9a0, 0, 14, 1.4);
            lamp.position.set(x, 3, z);
            scene.add(lamp);
            return lamp;
        });
        const select = document.getElementById("ofTime");
        const badge = document.getElementById("ofClock");
        const mix = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t);
        const update = () => {
            const now = new Date();
            const hour = select && select.value !== "auto" ? Number(select.value) : now.getHours() + now.getMinutes() / 60;
            const next = frames.findIndex((f) => f[0] > hour);
            const from = frames[next - 1];
            const to = frames[next];
            const t = (hour - from[0]) / (to[0] - from[0]);
            const background = mix(from[1], to[1], t);
            scene.background = background;
            scene.fog.color.copy(background);
            sun.color.copy(mix(from[2], to[2], t));
            sun.intensity = from[3] + (to[3] - from[3]) * t;
            hemi.intensity = from[4] + (to[4] - from[4]) * t;
            // Matahari naik di timur (+x) pukul 7 dan terbenam di barat pukul 19.30; selepas itu bulan
            const day = hour >= 7 && hour < 19.5;
            const progress = day ? (hour - 7) / 12.5 : ((hour + 4.5) % 24) / 11.5;
            const angle = Math.PI * (0.06 + 0.88 * progress);
            const direction = new THREE.Vector3(Math.cos(angle), Math.sin(angle) * 0.85, 0.3).normalize();
            orb.position.copy(direction).multiplyScalar(150);
            orb.material.color.set(!day ? 0xe8eeff : hour < 8.5 || hour > 18 ? 0xffa24d : 0xfff3a6);
            orb.scale.setScalar(day ? 1 : 0.65);
            sun.position.copy(direction).multiplyScalar(40);
            sun.position.y = Math.max(sun.position.y, 10);
            const night = hour >= 19.25 || hour < 6.75;
            stars.visible = night;
            lamps.forEach((lamp) => (lamp.intensity = night ? 14 : 0));
            // Kepala lampu jalan dan skrin monitor menyala pada waktu malam
            mat(0xffe9a8).emissive.set(night ? 0xffd86b : 0x000000);
            mat(0x3fd0a0).emissive.set(night ? 0x1f7a5c : 0x000000);
            if (badge) {
                const name = night ? "🌙 Malam" : hour < 12 ? "🌅 Pagi" : hour < 14 ? "☀️ Tengah hari" : "🌇 Petang";
                badge.textContent = `${name} · ${now.toLocaleTimeString("ms-MY", { hour: "numeric", minute: "2-digit" })}`;
                if (select && select.value !== "auto")
                    badge.textContent = `${name} (pratonton)`;
            }
        };
        select === null || select === void 0 ? void 0 : select.addEventListener("change", update);
        update();
        return update;
    };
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
        const car = (color) => {
            const g = new THREE.Group();
            box(g, 3.2, 0.7, 1.6, 0, 0.55, 0, color);
            box(g, 1.7, 0.65, 1.5, -0.2, 1.2, 0, 0xbfe6f5);
            box(g, 1.75, 0.1, 1.55, -0.2, 1.55, 0, color);
            [-1.05, 1.05].forEach((x) => [-0.82, 0.82].forEach((z) => {
                cyl(g, 0.36, 0.36, 0.25, x, 0.3, z, 0x1d2233).rotation.x = Math.PI / 2;
            }));
            g.position.y = -0.52;
            outside.add(g);
            return g;
        };
        [[-15.3, 0x2446c7], [-11.8, 0xb92d3c], [-4.8, 0xf2f4fa]].forEach(([z, c]) => car(c).position.set(-30, -0.52, z));
        const moving = [car(0xe59a12), car(0x0e8f9e)];
        moving[0].position.set(-50, -0.52, 20);
        moving[1].position.set(40, -0.52, 23);
        moving[1].rotation.y = Math.PI;
        // Pokok, semak, lampu, bangku
        const tree = (x, z, s) => {
            cyl(outside, 0.22 * s, 0.3 * s, 1.6 * s, x, 0.2 * s, z, 0x7a5236);
            ball(outside, 1.15 * s, x, 1.7 * s, z, 0x3c9a5f);
            ball(outside, 0.85 * s, x + 0.5 * s, 2.4 * s, z + 0.2 * s, 0x4bb170);
        };
        [[-24, -20, 1.2], [-17, -18, 1], [-10, -19, 1.3], [-2, -17.5, 0.9], [6, -19, 1.2], [14, -18, 1], [22, -20, 1.4], [27, -11, 1], [26, 14, 1.1], [33, 4, 1.3], [-24, 9, 1.2], [-31, 7, 0.9], [-27, 15, 1.1], [34, -17, 1.2], [-38, -22, 1.3], [39, 13, 1]].forEach(([x, z, s]) => tree(x, z, s));
        for (let x = -16; x <= 16; x += 4) {
            ball(outside, 0.55, x, -0.25, -13.2, 0x2f9e68);
            ball(outside, 0.22, x + 1.2, -0.4, -13.2, [0xe0607a, 0xffd34d, 0xb58bf0][Math.abs(x / 4) % 3]);
        }
        [-18, -8, 8, 18].forEach((x) => {
            cyl(outside, 0.08, 0.1, 3.2, x, 1, 16.2, 0x39446b);
            ball(outside, 0.28, x, 2.7, 16.2, 0xffe9a8);
        });
        [6, 12].forEach((x) => {
            box(outside, 2.4, 0.12, 0.7, x, -0.05, 15, 0xb98a5a);
            box(outside, 2.4, 0.6, 0.12, x, 0.35, 14.65, 0xb98a5a);
            [-1, 1].forEach((d) => box(outside, 0.15, 0.5, 0.6, x + d, -0.33, 15, 0x39446b));
        });
        // Kolam dan air pancut
        cyl(outside, 5.2, 5.2, 0.3, 27, -0.5, 1.5, 0xd9d6cc);
        cyl(outside, 4.7, 4.7, 0.32, 27, -0.48, 1.5, 0x6cc3e8);
        cyl(outside, 0.5, 0.7, 0.9, 27, 0.1, 1.5, 0xd9d6cc);
        const drop = ball(outside, 0.35, 27, 0.9, 1.5, 0xbfe6f5);
        // Tiang bendera
        cyl(outside, 0.09, 0.09, 6, -22, 2.4, 4, 0xb9c0d4);
        box(outside, 2, 1.1, 0.06, -20.95, 4.8, 4, 0x2446c7);
        const sky = dayNight(THREE, scene, mat);
        let time = 0;
        let clock = 0;
        return (delta) => {
            time += delta;
            clock += delta;
            if (clock > 30) {
                clock = 0;
                sky();
            }
            moving[0].position.x += delta * 6;
            moving[1].position.x -= delta * 4.5;
            if (moving[0].position.x > 62)
                moving[0].position.x = -62;
            if (moving[1].position.x < -62)
                moving[1].position.x = 62;
            drop.position.y = 0.9 + Math.abs(Math.sin(time * 2.4)) * 0.6;
        };
    };
})();
