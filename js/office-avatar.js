"use strict";
// Watak pejabat maya: bulat, bermuka, dengan gaya rambut dan aksesori yang tetap bagi setiap pengguna.
(() => {
    window.eaesAvatar = (THREE, id, role) => {
        let seed = 2166136261;
        for (const ch of id)
            seed = Math.imul(seed ^ ch.charCodeAt(0), 16777619) >>> 0;
        const pick = (list, shift) => list[(seed >>> shift) % list.length];
        const group = new THREE.Group();
        // Bahan berasingan bagi setiap mesh supaya watak offline boleh dipudarkan
        const add = (parent, geometry, color, x, y, z) => {
            const mesh = new THREE.Mesh(geometry, new THREE.MeshLambertMaterial({ color }));
            mesh.position.set(x, y, z);
            mesh.castShadow = true;
            parent.add(mesh);
            return mesh;
        };
        const ball = (r) => new THREE.SphereGeometry(r, 20, 14);
        const capsule = (r, length) => new THREE.CapsuleGeometry(r, length, 6, 14);
        const pivot = (x, y) => {
            const joint = new THREE.Group();
            joint.position.set(x, y, 0);
            group.add(joint);
            return joint;
        };
        const skin = pick([0xf1c7a0, 0xe0ac7e, 0xc98d5f, 0xa86f48], 0);
        const hair = pick([0x1c1412, 0x2c1b18, 0x4a2f22, 0x6b4423], 3);
        const top = role === "Cleaner" ? 0x0f9bb5 : role === "Admin" ? pick([0xb92d3c, 0x8e2440], 5) : role === "Pensyarah" ? pick([0x0e8f6a, 0x0b6e66], 5) : pick([0x2446c7, 0x3b6fe0, 0x5a43b5], 5);
        const trousers = pick([0x222b45, 0x39446b, 0x4a4a52, 0x6b5a44], 7);
        // Kaki dan lengan berpusing pada pinggul dan bahu
        const legs = [-0.15, 0.15].map((x) => {
            const leg = pivot(x, 0.72);
            add(leg, capsule(0.11, 0.42), trousers, 0, -0.32, 0);
            add(leg, ball(0.13), 0x2b2b33, 0, -0.62, 0.05).scale.set(1, 0.7, 1.5);
            return leg;
        });
        add(group, capsule(0.27, 0.38), top, 0, 1.08, 0).scale.set(1, 1, 0.78);
        const arms = [-1, 1].map((side) => {
            const arm = pivot(side * 0.34, 1.34);
            arm.rotation.z = side * 0.14;
            add(arm, capsule(0.085, 0.38), top, 0, -0.22, 0);
            add(arm, ball(0.095), skin, 0, -0.53, 0);
            return arm;
        });
        add(group, new THREE.CylinderGeometry(0.1, 0.11, 0.14, 12), skin, 0, 1.47, 0);
        add(group, ball(0.3), skin, 0, 1.76, 0);
        [-0.3, 0.3].forEach((x) => add(group, ball(0.065), skin, x, 1.74, 0));
        [-0.105, 0.105].forEach((x) => {
            add(group, ball(0.055), 0xffffff, x, 1.79, 0.265);
            add(group, ball(0.03), 0x1c1412, x, 1.79, 0.31);
            add(group, new THREE.BoxGeometry(0.1, 0.022, 0.02), hair, x, 1.87, 0.285);
        });
        add(group, ball(0.035), skin, 0, 1.72, 0.3);
        const smile = add(group, new THREE.TorusGeometry(0.075, 0.014, 6, 14, Math.PI), 0x8a3b32, 0, 1.66, 0.28);
        smile.rotation.z = Math.PI;
        // Rambut: kubah senget ke belakang supaya muka tidak tertutup
        const style = role === "Cleaner" ? "topi" : pick(["pendek", "panjang", "sanggul", "jambul", "topi"], 10);
        const cap = add(group, new THREE.SphereGeometry(0.325, 20, 12, 0, Math.PI * 2, 0, Math.PI / 2), style === "topi" ? top : hair, 0, 1.8, -0.015);
        cap.rotation.x = -0.32;
        if (style === "panjang")
            add(group, capsule(0.24, 0.22), hair, 0, 1.6, -0.14).scale.set(1.15, 1, 0.6);
        if (style === "sanggul")
            add(group, ball(0.15), hair, 0, 2.08, -0.14);
        if (style === "jambul")
            [-0.12, 0, 0.12].forEach((x, i) => add(group, ball(0.11), hair, x, 2.04 + (i === 1 ? 0.04 : 0), 0.11));
        if (style === "topi")
            add(group, new THREE.BoxGeometry(0.34, 0.045, 0.22), top, 0, 1.94, 0.33);
        // Aksesori: cermin mata atau fon kepala, dan barang mengikut peranan
        const extra = pick(["cermin", "fon", "tiada", "tiada"], 14);
        if (extra === "cermin") {
            [-0.105, 0.105].forEach((x) => add(group, new THREE.TorusGeometry(0.075, 0.012, 6, 18), 0x222b45, x, 1.79, 0.33));
            add(group, new THREE.BoxGeometry(0.07, 0.015, 0.015), 0x222b45, 0, 1.8, 0.33);
        }
        if (extra === "fon") {
            add(group, new THREE.TorusGeometry(0.33, 0.025, 8, 24, Math.PI), 0x222b45, 0, 1.8, 0);
            [-0.33, 0.33].forEach((x) => add(group, ball(0.09), 0xe59a12, x, 1.76, 0).scale.set(0.6, 1, 1));
        }
        if (role === "Pelajar")
            add(group, new THREE.BoxGeometry(0.38, 0.46, 0.18), pick([0xe59a12, 0xb92d3c, 0x0e8f9e, 0x39446b], 18), 0, 1.12, -0.3);
        if (role === "Pensyarah")
            add(group, new THREE.BoxGeometry(0.07, 0.36, 0.03), 0x172a86, 0, 1.17, 0.23);
        if (role === "Admin")
            add(group, new THREE.BoxGeometry(0.13, 0.1, 0.03), 0xffd34d, 0.12, 1.22, 0.23);
        group.userData.legs = legs;
        group.userData.arms = arms;
        return group;
    };
})();
