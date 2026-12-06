// kios3d.js: pemuat model 3D (GLB) untuk Kios Arcade Sahabat Ibu.
// Dipakai bersama oleh beranda, halaman setelah login, dan permainan /garasi.
// Semua berkas model disajikan dari server sendiri (assets/models), tanpa sumber luar.
// Bila model gagal dimuat, layar dan tombol alat tetap berfungsi (hanya badan mesinnya yang tidak tampil).
(function () {
    'use strict';
    if (!window.THREE) { return; }

    const BASE = (window.KIOS_BASE || '/components/models/').replace(/\/?$/, '/');
    const cache = {};
    const semua = [];

    function muat(nama) {
        if (!cache[nama]) {
            cache[nama] = new Promise(function (ok, gagal) {
                if (!THREE.GLTFLoader) { gagal(new Error('GLTFLoader tidak tersedia')); return; }
                new THREE.GLTFLoader().load(BASE + nama + '.glb', ok, undefined, gagal);
            });
        }
        return cache[nama];
    }

    // Menaruh satu model ke dalam grup. Mengembalikan pemegang (Group) saat itu juga;
    // isi model menyusul setelah berkas selesai dimuat (h.siap berisi Promise).
    // opsi: s = skala, x/y/z = posisi, ry = putaran, sembunyi = nama bagian yang disembunyikan.
    function pasang(induk, nama, o) {
        o = o || {};
        const h = new THREE.Group();
        h.position.set(o.x || 0, o.y || 0, o.z || 0);
        h.rotation.y = o.ry || 0;
        h.scale.setScalar(o.s || 1);
        h.name = 'kios-' + nama;
        induk.add(h);
        h.userData.nama = nama;
        h.siap = muat(nama).then(function (g) {
            const m = g.scene.clone(true);
            m.traverse(function (n) {
                if (n.name === '(%ignore)') { n.visible = false; }
                if (n.isMesh) {
                    n.castShadow = true;
                    n.receiveShadow = true;
                    n.material = n.material.clone();
                    n.material.side = THREE.FrontSide;
                    if (n.material.map) { n.material.map.anisotropy = 4; }
                }
            });
            (o.sembunyi || []).forEach(function (nm) {
                const x = m.getObjectByName(nm);
                if (x) { x.visible = false; }
            });
            // Capit bawaan model claw-machine ikut menyatu dengan badan mesin; di sini dibuang
            // agar capit buatan sendiri (yang bisa bergerak) tidak kembar dengannya.
            if (o.tanpaCapit) {
                m.traverse(function (n) {
                    if (!n.isMesh || n.name !== 'claw-machine') { return; }
                    const geo = n.geometry.clone();
                    const p = geo.attributes.position, idx = geo.index.array, sisa = [];
                    const dlm = function (i) {
                        return Math.abs(p.getX(i)) < .125 && Math.abs(p.getZ(i)) < .125 && p.getY(i) > .28 && p.getY(i) < .64;
                    };
                    for (let t = 0; t < idx.length; t += 3) {
                        if (!(dlm(idx[t]) && dlm(idx[t + 1]) && dlm(idx[t + 2]))) { sisa.push(idx[t], idx[t + 1], idx[t + 2]); }
                    }
                    geo.setIndex(sisa);
                    n.geometry = geo;
                });
            }
            // Bagian yang berputar terus (lampu di atas mesin tiket dan papan di atas mesin capit).
            if (o.putar) {
                h.userData.putar = m.getObjectByName(o.putar);
                h.userData.kec = o.kec || 1.6;
            }
            h.add(m);
            h.model = m;
            h.userData.siap = true;
            return h;
        }).catch(function () {
            h.userData.gagal = true;
            return h;
        });
        semua.push(h);
        return h;
    }

    // Menyorot satu mesin (dipakai saat kursor/jari berada di atasnya atau saat alat sedang aktif).
    function sorot(h, kuat) {
        if (!h || !h.model) { return; }
        const e = Math.max(0, Math.min(1, kuat || 0));
        h.model.traverse(function (n) {
            if (n.isMesh && n.material && n.material.emissive) {
                n.material.emissive.setRGB(.95 * e * .28, .8 * e * .28, .3 * e * .28);
            }
        });
    }

    // Dipanggil tiap bingkai: memutar bagian yang berputar dan menyalakan bohlam hias.
    function detak(t, dt, bohlam, neon) {
        semua.forEach(function (h) {
            if (h.userData.putar && !h.userData.tahan) { h.userData.putar.rotation.y += dt * h.userData.kec; }
        });
        if (bohlam) {
            const f = Math.floor(t * 3);
            bohlam.forEach(function (m, i) { m.color.setHex(((f + i) % 3 === 0) ? 0xffffff : (i % 2 ? 0xf3c64f : 0xe8705f)); });
        }
        if (neon) {
            neon.forEach(function (m, i) { m.color.setHex(Math.sin(t * 2 + i) > -.92 ? (i % 2 ? 0xf3c64f : 0x6fe0a2) : 0x2f7d5b); });
        }
    }

    // Memudarkan satu kelompok (tembok depan dan gapura) saat kamera mendekat dari luar.
    function pudar(kel, a) {
        a = Math.max(0, Math.min(1, a));
        kel.visible = a > .02;
        if (!kel.visible) { return; }
        kel.traverse(function (n) {
            if (!n.isMesh || !n.material || n.isSprite) { return; }
            const ms = Array.isArray(n.material) ? n.material : [n.material];
            ms.forEach(function (mt) {
                if (mt.userData.asli === undefined) { mt.userData.asli = mt.opacity; mt.userData.tp = mt.transparent; }
                mt.transparent = a < .99 || mt.userData.tp;
                mt.opacity = mt.userData.asli * a;
                mt.depthWrite = a > .98;
            });
        });
    }

    window.KIOS = { muat: muat, pasang: pasang, sorot: sorot, detak: detak, pudar: pudar, daftar: semua };
})();
