"use strict";
// Langit pejabat maya: masa (ikut jam peranti atau pilihan) dan cuaca. Paparan sahaja.
(() => {
    window.eaesSky = (THREE, scene, mat) => {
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
        const times = [["Masa sebenar", null], ["Pagi", 8], ["Tengah hari", 13], ["Petang", 18.5], ["Malam", 22]];
        const list = [
            { name: "Cerah", icon: "☀️", light: 1, fog: [90, 190] },
            { name: "Berawan", icon: "⛅", tint: [0xc3d2e2, 0.3], light: 0.85, fog: [90, 190], clouds: 0xffffff },
            { name: "Mendung", icon: "☁️", tint: [0x8b95a5, 0.75], light: 0.55, fog: [60, 160], clouds: 0x7b8494 },
            { name: "Hujan renyai", icon: "🌦️", tint: [0x97a5b8, 0.65], light: 0.65, fog: [45, 140], clouds: 0x9aa3b2, fall: "hujan", amount: 500, wind: 1 },
            { name: "Hujan lebat", icon: "🌧️", tint: [0x67728a, 0.8], light: 0.45, fog: [25, 100], clouds: 0x616a7d, fall: "hujan", amount: 2400, wind: 3 },
            { name: "Ribut petir", icon: "⛈️", tint: [0x3d4459, 0.85], light: 0.35, fog: [25, 100], clouds: 0x434a5c, fall: "hujan", amount: 2400, wind: 8, extra: "petir" },
            { name: "Hujan batu", icon: "🧊", tint: [0x78849a, 0.75], light: 0.55, fog: [35, 120], clouds: 0x6b7488, fall: "batu", amount: 450, wind: 2 },
            { name: "Salji", icon: "❄️", tint: [0xd6dee9, 0.7], light: 0.9, fog: [30, 120], clouds: 0xe6ebf2, fall: "salji", amount: 1400, wind: 1.5 },
            { name: "Kabus", icon: "🌫️", tint: [0xd3d8de, 0.85], light: 0.7, fog: [3, 34] },
            { name: "Jerebu", icon: "😷", tint: [0xc3ab8b, 0.8], light: 0.7, fog: [8, 62] },
            { name: "Angin kencang", icon: "💨", tint: [0xb7c6d6, 0.3], light: 0.9, fog: [80, 180], clouds: 0xdfe5ec, fall: "daun", amount: 350, wind: 16 },
            { name: "Ribut pasir", icon: "🏜️", tint: [0xc4904f, 0.9], light: 0.6, fog: [6, 55], fall: "pasir", amount: 2200, wind: 20 },
            { name: "Pelangi", icon: "🌈", light: 1, fog: [90, 190], clouds: 0xffffff, extra: "pelangi" },
            { name: "Puting beliung", icon: "🌪️", tint: [0x5d6470, 0.8], light: 0.45, fog: [50, 160], clouds: 0x4d5462, fall: "daun", amount: 350, wind: 22, extra: "puting" },
        ];
        const lights = scene.children.filter((c) => c.isLight);
        const hemi = lights.find((c) => c.isHemisphereLight);
        const sun = lights.find((c) => c.isDirectionalLight);
        const orb = new THREE.Mesh(new THREE.SphereGeometry(6, 24, 16), new THREE.MeshBasicMaterial({ fog: false }));
        scene.add(orb);
        const random = (n) => Math.abs(Math.sin(n * 12.9898) * 43758.5453) % 1;
        const geometryOf = (points) => new THREE.BufferGeometry().setAttribute("position", new THREE.Float32BufferAttribute(points, 3));
        const starPoints = [];
        for (let i = 0; i < 350; i++) {
            const turn = random(i + 1) * Math.PI * 2;
            const up = 0.08 + random(i + 500) * 0.9;
            const flatness = Math.sqrt(1 - up * up);
            starPoints.push(Math.cos(turn) * flatness * 170, up * 170, Math.sin(turn) * flatness * 170);
        }
        const stars = new THREE.Points(geometryOf(starPoints), new THREE.PointsMaterial({ color: 0xffffff, size: 1.6, sizeAttenuation: false, fog: false }));
        scene.add(stars);
        const lamps = [[-12, -6.5], [0, -6.5], [12, -6.5], [-9, 6.5], [9, 6.5]].map(([x, z]) => {
            const lamp = new THREE.PointLight(0xffd9a0, 0, 14, 1.4);
            lamp.position.set(x, 3, z);
            scene.add(lamp);
            return lamp;
        });
        // Awan mengelilingi kawasan, jauh dari bangunan
        const cloudMaterial = new THREE.MeshLambertMaterial({ color: 0xffffff, fog: false });
        const clouds = new THREE.Group();
        const puff = new THREE.SphereGeometry(1, 10, 8);
        for (let i = 0; i < 22; i++) {
            const angle = (i / 22) * Math.PI * 2;
            const radius = 62 + random(i) * 30;
            for (let j = 0; j < 5; j++) {
                const part = new THREE.Mesh(puff, cloudMaterial);
                part.position.set(Math.cos(angle) * radius + j * 3.4 - 7, 17 + random(i + 40) * 14 + (j % 2) * 1.4, Math.sin(angle) * radius);
                part.scale.set(4 + random(i * 7 + j) * 2, 2.2 + random(i * 3 + j), 3.5);
                clouds.add(part);
            }
        }
        scene.add(clouds);
        const rainbow = new THREE.Group();
        [0xe5484d, 0xf7941d, 0xffd93d, 0x4cbb5c, 0x3b82f6, 0x7c4dff].forEach((color, i) => {
            rainbow.add(new THREE.Mesh(new THREE.TorusGeometry(26 - i * 0.9, 0.46, 6, 80, Math.PI), new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0.6, fog: false })));
        });
        rainbow.position.set(0, -3, -23);
        scene.add(rainbow);
        const twister = new THREE.Group();
        for (let i = 0; i < 18; i++) {
            const ring = new THREE.Mesh(new THREE.TorusGeometry(0.6 + i * 0.38, 0.35 + i * 0.03, 6, 18), new THREE.MeshLambertMaterial({ color: 0x8a8f99, transparent: true, opacity: 0.45, depthWrite: false }));
            ring.rotation.x = Math.PI / 2;
            ring.position.y = i * 1.05;
            twister.add(ring);
        }
        scene.add(twister);
        // Hujan, salji dan lain-lain hanya turun di luar bangunan
        const spot = () => {
            for (;;) {
                const x = Math.random() * 100 - 50;
                const z = Math.random() * 70 - 35;
                if (Math.abs(x) > 18.6 || Math.abs(z) > 11.6)
                    return [x, z];
            }
        };
        const MAX = 2400;
        const positions = new Float32Array(MAX * 3);
        const dots = new THREE.Points(new THREE.BufferGeometry(), new THREE.PointsMaterial({ transparent: true, opacity: 0.9 }));
        dots.geometry.setAttribute("position", new THREE.BufferAttribute(positions, 3));
        const round = document.createElement("canvas");
        round.width = round.height = 32;
        const brush = round.getContext("2d");
        brush.fillStyle = "#ffffff";
        brush.beginPath();
        brush.arc(16, 16, 15, 0, Math.PI * 2);
        brush.fill();
        dots.material.map = new THREE.CanvasTexture(round);
        dots.material.alphaTest = 0.4;
        const streakData = new Float32Array(MAX * 6);
        const streaks = new THREE.LineSegments(new THREE.BufferGeometry(), new THREE.LineBasicMaterial({ color: 0xbcd8ff, transparent: true, opacity: 0.75 }));
        streaks.geometry.setAttribute("position", new THREE.BufferAttribute(streakData, 3));
        dots.frustumCulled = streaks.frustumCulled = false;
        scene.add(dots, streaks);
        const drops = Array.from({ length: MAX }, () => {
            const [x, z] = spot();
            return { x, z, y: Math.random() * 20, pace: 0.7 + Math.random() * 0.6 };
        });
        // [kelajuan jatuh, saiz titik, warna]
        const looks = {
            hujan: [22, 0, 0xbcd8ff],
            salji: [2.2, 0.2, 0xffffff],
            batu: [26, 0.26, 0xeaf4ff],
            pasir: [1.2, 0.12, 0xd9a762],
            daun: [1.5, 0.18, 0x7ea84a],
        };
        const timeButton = document.getElementById("ofTime");
        const weatherButton = document.getElementById("ofWeather");
        let time = 0;
        let weather = 0;
        let night = false;
        let base = { sky: new THREE.Color(), hemi: 1 };
        let flash = 0;
        let elapsed = 0;
        let twisted = 0;
        let refreshed = 0;
        const update = () => {
            var _a, _b;
            const now = new Date();
            const [timeName, fixed] = times[time];
            const hour = fixed !== null && fixed !== void 0 ? fixed : now.getHours() + now.getMinutes() / 60;
            const next = frames.findIndex((f) => f[0] > hour);
            const from = frames[next - 1];
            const to = frames[next];
            const t = (hour - from[0]) / (to[0] - from[0]);
            const sky = list[weather];
            night = hour >= 19.25 || hour < 6.75;
            const background = new THREE.Color(from[1]).lerp(new THREE.Color(to[1]), t);
            if (sky.tint) {
                const tint = new THREE.Color(sky.tint[0]);
                if (night)
                    tint.multiplyScalar(0.25);
                background.lerp(tint, sky.tint[1]);
            }
            scene.background = background;
            scene.fog.color.copy(background);
            sun.color.copy(new THREE.Color(from[2]).lerp(new THREE.Color(to[2]), t));
            sun.intensity = (from[3] + (to[3] - from[3]) * t) * sky.light;
            hemi.intensity = (from[4] + (to[4] - from[4]) * t) * (0.45 + 0.55 * sky.light);
            base = { sky: background.clone(), hemi: hemi.intensity };
            // Matahari naik di timur (+x) pukul 7 dan terbenam di barat pukul 19.30; selepas itu bulan
            const day = hour >= 7 && hour < 19.5;
            const progress = day ? (hour - 7) / 12.5 : ((hour + 4.5) % 24) / 11.5;
            const angle = Math.PI * (0.06 + 0.88 * progress);
            const direction = new THREE.Vector3(Math.cos(angle), Math.sin(angle) * 0.85, 0.3).normalize();
            orb.position.copy(direction).multiplyScalar(150);
            orb.material.color.set(!day ? 0xe8eeff : hour < 8.5 || hour > 18 ? 0xffa24d : 0xfff3a6);
            orb.scale.setScalar(day ? 1 : 0.65);
            orb.visible = sky.light >= 0.7 && sky.fog[1] > 100;
            sun.position.copy(direction).multiplyScalar(40);
            sun.position.y = Math.max(sun.position.y, 10);
            const dark = night || sky.light < 0.5;
            stars.visible = night && sky.light >= 0.85 && sky.fog[1] > 100;
            lamps.forEach((lamp) => (lamp.intensity = dark ? 14 : 0));
            mat(0xffe9a8).emissive.set(dark ? 0xffd86b : 0x000000);
            mat(0x3fd0a0).emissive.set(dark ? 0x1f7a5c : 0x000000);
            // Rumput bertukar warna bila bersalji, jerebu atau ribut pasir
            mat(0x9fce8a).color.set(sky.fall === "salji" ? 0xeef3f8 : sky.fall === "pasir" ? 0xc9a56b : 0x9fce8a);
            clouds.visible = sky.clouds !== undefined;
            cloudMaterial.color.set((_a = sky.clouds) !== null && _a !== void 0 ? _a : 0xffffff);
            if (night)
                cloudMaterial.color.multiplyScalar(0.35);
            rainbow.visible = sky.extra === "pelangi" && !night;
            twister.visible = sky.extra === "puting";
            const fall = sky.fall;
            streaks.visible = fall === "hujan";
            dots.visible = !!fall && fall !== "hujan";
            if (fall) {
                dots.material.size = looks[fall][1];
                dots.material.color.set(looks[fall][2]);
                dots.geometry.setDrawRange(0, sky.amount);
                streaks.geometry.setDrawRange(0, ((_b = sky.amount) !== null && _b !== void 0 ? _b : 0) * 2);
            }
            const period = night ? "🌙" : hour < 12 ? "🌅" : hour < 14 ? "☀️" : "🌇";
            const clock = now.toLocaleTimeString("ms-MY", { hour: "numeric", minute: "2-digit" });
            if (timeButton)
                timeButton.textContent = fixed === null ? `${period} ${clock}` : `${period} ${timeName}`;
            if (weatherButton)
                weatherButton.textContent = `${sky.icon} ${sky.name} (${weather + 1}/${list.length})`;
        };
        timeButton === null || timeButton === void 0 ? void 0 : timeButton.addEventListener("click", () => {
            time = (time + 1) % times.length;
            update();
        });
        weatherButton === null || weatherButton === void 0 ? void 0 : weatherButton.addEventListener("click", () => {
            weather = (weather + 1) % list.length;
            update();
        });
        update();
        const animate = (delta, camera) => {
            var _a, _b, _c;
            const sky = list[weather];
            elapsed += delta;
            refreshed += delta;
            if (refreshed > 30) {
                refreshed = 0;
                update();
            }
            // Kabus dikira dari kamera; dalam pandangan 3D jaraknya dianjak supaya bangunan masih nampak
            const offset = camera.position.y < 2 ? 0 : Math.max(camera.position.length() - 22, 0);
            scene.fog.near = offset + sky.fog[0];
            scene.fog.far = offset + sky.fog[1];
            if (clouds.visible)
                clouds.rotation.y += delta * (0.004 + ((_a = sky.wind) !== null && _a !== void 0 ? _a : 0) * 0.002);
            if (twister.visible) {
                // Mengelilingi bangunan supaya melalui pokok, kereta, bangku dan lampu
                const turn = twisted * 0.17 - 2.2;
                twister.position.set(Math.cos(turn) * 29, 0, Math.sin(turn) * 21);
                twisted += delta;
                twister.children.forEach((ring, i) => {
                    ring.position.x = Math.sin(elapsed * 4 + i * 0.5) * i * 0.09;
                    ring.position.z = Math.cos(elapsed * 4 + i * 0.5) * i * 0.09;
                });
            }
            if (sky.extra === "petir") {
                if (flash <= 0 && Math.random() < delta * 0.35)
                    flash = 0.22;
                const lit = flash > 0 && Math.sin(flash * 80) > -0.3;
                flash -= delta;
                hemi.intensity = lit ? 3.2 : base.hemi;
                scene.background.copy(base.sky);
                if (lit)
                    scene.background.lerp(new THREE.Color(0xe8eeff), 0.7);
            }
            const fall = sky.fall;
            if (!fall)
                return;
            const speed = looks[fall][0];
            const wind = (_b = sky.wind) !== null && _b !== void 0 ? _b : 0;
            const sideways = fall === "pasir" || fall === "daun";
            for (let i = 0; i < ((_c = sky.amount) !== null && _c !== void 0 ? _c : 0); i++) {
                const d = drops[i];
                d.y -= speed * d.pace * delta;
                d.x += wind * d.pace * delta;
                const inside = Math.abs(d.x) < 18.6 && Math.abs(d.z) < 11.6 && d.y < 3;
                if (d.y < -0.5 || d.x > 50 || inside) {
                    const [x, z] = spot();
                    d.z = z;
                    d.x = sideways && d.y >= -0.5 ? -50 : x;
                    d.y = sideways ? Math.random() * 8 : 14 + Math.random() * 6;
                }
                const wobble = fall === "salji" || fall === "daun" ? Math.sin(elapsed * 2 + i) * 0.4 : 0;
                if (fall === "hujan")
                    streakData.set([d.x, d.y, d.z, d.x - wind * 0.04, d.y + 0.75, d.z], i * 6);
                else
                    positions.set([d.x, d.y + wobble, d.z + wobble], i * 3);
            }
            (fall === "hujan" ? streaks : dots).geometry.attributes.position.needsUpdate = true;
        };
        animate.state = () => { var _a; return ({ fall: list[weather].fall, wind: (_a = list[weather].wind) !== null && _a !== void 0 ? _a : 0, extra: list[weather].extra, twister: twister.position }); };
        return animate;
    };
})();
