// kios3d.js: pemuat model 3D (GLB) dan lingkungan Kios Sahabat Ibu.
// Dipakai bersama oleh beranda, halaman setelah login, dan permainan /garasi.
// Semua berkas model disajikan dari server sendiri (components/models), tanpa sumber luar.
// Bila model gagal dimuat, layar dan tombol alat tetap berfungsi (hanya badan mesinnya yang tidak tampil).
(function () {
    'use strict';
    if (!window.THREE) { return; }

    const BASE = (window.KIOS_BASE || '/components/models/').replace(/\/?$/, '/');
    const cache = {};
    const semua = [];
    const atap = [];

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
                    n.material.side = o.duaSisi ? THREE.DoubleSide : THREE.FrontSide;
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

    function teksturLantai() {
        const c = document.createElement('canvas');
        c.width = c.height = 256;
        const g = c.getContext('2d');
        g.fillStyle = '#c9a981';
        g.fillRect(0, 0, 256, 256);
        g.strokeStyle = '#e8d8bd';
        g.lineWidth = 8;
        for (let i = 0; i <= 4; i++) {
            g.beginPath();
            g.moveTo(i * 64, 0);
            g.lineTo(i * 64, 256);
            g.moveTo(0, i * 64);
            g.lineTo(256, i * 64);
            g.stroke();
        }
        g.strokeStyle = '#b8956e';
        g.lineWidth = 2;
        for (let y = 0; y < 256; y += 64) {
            for (let x = 0; x < 256; x += 64) {
                g.strokeRect(x + 5, y + 5, 54, 54);
            }
        }
        const t = new THREE.CanvasTexture(c);
        t.wrapS = t.wrapT = THREE.RepeatWrapping;
        t.repeat.set(6, 6);
        t.anisotropy = 8;
        return t;
    }

    function papanLabel(parent, text, x, y, z, color, width, height) {
        const c = document.createElement('canvas');
        c.width = 512;
        c.height = 192;
        const g = c.getContext('2d');
        g.fillStyle = color;
        g.fillRect(0, 0, c.width, c.height);
        g.fillStyle = '#fff9e9';
        g.font = '800 48px Trebuchet MS';
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText(text, c.width / 2, c.height / 2, c.width - 24);
        const texture = new THREE.CanvasTexture(c);
        texture.anisotropy = 4;
        const face = new THREE.Mesh(
            new THREE.PlaneGeometry(width, height),
            new THREE.MeshBasicMaterial({ map: texture })
        );
        face.position.set(x, y, z);
        parent.add(face);
    }

    function bangunLingkungan(scene) {
        const bahan = function (warna, kasar) {
            return new THREE.MeshStandardMaterial({ color: warna, roughness: kasar || .78 });
        };
        const tambahKotak = function (induk, w, h, d, material, x, y, z) {
            const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
            mesh.position.set(x, y, z);
            mesh.castShadow = true;
            mesh.receiveShadow = true;
            induk.add(mesh);
            return mesh;
        };
        const tanah = new THREE.Mesh(
            new THREE.BoxGeometry(70, .32, 70),
            bahan(0x66805c, .96)
        );
        tanah.position.set(0, -.33, 6);
        tanah.receiveShadow = true;
        scene.add(tanah);

        const lantai = new THREE.Mesh(
            new THREE.BoxGeometry(24, .24, 25),
            new THREE.MeshStandardMaterial({ color: 0xffffff, map: teksturLantai(), roughness: .82 })
        );
        lantai.position.set(0, -.12, 2.4);
        lantai.receiveShadow = true;
        scene.add(lantai);
        tambahKotak(scene, 20, .14, 9, bahan(0xc9b58e), 0, -.23, 18.5);
        const batuJalan = bahan(0x967f63);
        const natJalan = bahan(0x755f47);
        tambahKotak(scene, 2.7, .1, 12.6, batuJalan, 0, -.02, 21.1);
        for (let z = 15.2; z <= 27.0; z += 1.8) {
            tambahKotak(scene, 2.7, .015, .08, natJalan, 0, .0375, z);
        }
        [-1.31, 1.31].forEach(function (x) {
            tambahKotak(scene, .08, .015, 12.6, natJalan, x, .0375, 21.1);
        });

        const krem = bahan(0xe4d8bd);
        const hijau = bahan(0x668c64);
        const hijauMuda = bahan(0x92ad7b);
        const kayu = bahan(0x76553b);
        const lis = bahan(0xf4e8cf);
        const tinggi = 6.2;
        const tengahZ = 2.7;
        [-12, 12].forEach(function (x) {
            tambahKotak(scene, .38, tinggi, 23.4, krem, x, tinggi / 2, tengahZ);
            tambahKotak(scene, .08, 1.1, 23.4, hijau, x + (x < 0 ? .22 : -.22), .72, tengahZ);
            tambahKotak(scene, .1, .2, 23.4, lis, x + (x < 0 ? .24 : -.24), 1.33, tengahZ);
        });
        tambahKotak(scene, 24.38, tinggi, .38, krem, 0, tinggi / 2, -9);
        tambahKotak(scene, 24.38, .55, .4, hijau, 0, 5.85, -9);

        [-1, 1].forEach(function (sisi) {
            const x = sisi * 7.65;
            if (sisi < 0) {
                tambahKotak(scene, 8.7, tinggi, .4, krem, x, tinggi / 2, 14.3);
            } else {
                const lebarJendela = 3.1;
                const tinggiJendela = 2.2;
                const kiriJendela = x - lebarJendela / 2;
                const kananJendela = x + lebarJendela / 2;
                const bawahJendela = 2.15;
                const atasJendela = bawahJendela + tinggiJendela;
                const batasKiri = x - 4.35;
                const batasKanan = x + 4.35;
                tambahKotak(scene, kiriJendela - batasKiri, tinggi, .4, krem,
                    (batasKiri + kiriJendela) / 2, tinggi / 2, 14.3);
                tambahKotak(scene, batasKanan - kananJendela, tinggi, .4, krem,
                    (kananJendela + batasKanan) / 2, tinggi / 2, 14.3);
                tambahKotak(scene, lebarJendela, bawahJendela, .4, krem,
                    x, bawahJendela / 2, 14.3);
                tambahKotak(scene, lebarJendela, tinggi - atasJendela, .4, krem,
                    x, (tinggi + atasJendela) / 2, 14.3);

                const kaca = new THREE.Mesh(
                    new THREE.BoxGeometry(lebarJendela - .28, tinggiJendela - .28, .04),
                    new THREE.MeshPhysicalMaterial({
                        color: 0x9bcdbb,
                        roughness: .24,
                        metalness: .08,
                        transparent: true,
                        opacity: .34,
                        depthWrite: false,
                        side: THREE.DoubleSide
                    })
                );
                kaca.position.set(x, (bawahJendela + atasJendela) / 2, 14.53);
                scene.add(kaca);
                [
                    { w: .14, h: tinggiJendela + .2, x: kiriJendela },
                    { w: .14, h: tinggiJendela + .2, x: kananJendela },
                    { w: lebarJendela + .14, h: .14, x: x, y: bawahJendela },
                    { w: lebarJendela + .14, h: .14, x: x, y: atasJendela }
                ].forEach(function (bar) {
                    tambahKotak(scene, bar.w, bar.h, .16, kayu,
                        bar.x, bar.y === undefined ? (bawahJendela + atasJendela) / 2 : bar.y, 14.55);
                });
                tambahKotak(scene, .08, tinggiJendela - .28, .1, lis,
                    x, (bawahJendela + atasJendela) / 2, 14.58);
                tambahKotak(scene, lebarJendela - .28, .08, .1, lis,
                    x, (bawahJendela + atasJendela) / 2, 14.58);
            }
            tambahKotak(scene, 8.7, .55, .44, hijau, x, 5.85, 14.3);
            if (sisi < 0) {
                tambahKotak(scene, .16, 2.25, .28, kayu, sisi * 7.55, 3.05, 14.08);
                tambahKotak(scene, 2.5, .16, .28, kayu, sisi * 7.65, 4.08, 14.08);
                tambahKotak(scene, 2.26, 1.65, .12, bahan(0x9ec5b2), sisi * 7.65, 3.08, 14.22);
            }
        });
        tambahKotak(scene, 7.45, .34, .48, hijauMuda, 0, 6.25, 2.7);
        const roof = tambahKotak(scene, 24.4, .45, 25.3, bahan(0x51775a), 0, 6.62, 2.7);
        atap.push(roof);

        // Meja timbang di dekat area setoran.
        tambahKotak(scene, 2.7, .16, 1.35, kayu, 2.2, 1.08, 1.8);
        [-.95, .95].forEach(function (x) {
            tambahKotak(scene, .16, 1.0, .16, kayu, 2.2 + x, .5, 1.8);
        });
        tambahKotak(scene, .95, .12, .95, bahan(0x75837b, .35), 2.2, 1.22, 1.8);
        tambahKotak(scene, .48, .18, .48, bahan(0x35443b, .35), 2.2, 1.36, 1.8);

        [
            { x: -1.05, label: 'ORGANIK', color: 0x39734b },
            { x: .25, label: 'ANORGANIK', color: 0xc49b34 },
            { x: 1.55, label: 'B3', color: 0xb94f42 }
        ].forEach(function (item) {
            const bin = new THREE.Group();
            bin.position.set(item.x, 0, -6.55);
            scene.add(bin);
            const warna = bahan(item.color);
            tambahKotak(bin, 1.05, 1.18, .92, warna, 0, .59, 0);
            tambahKotak(bin, 1.13, .14, 1.0, bahan(0x35443b), 0, 1.25, 0);
            tambahKotak(bin, .54, .06, .48, bahan(0x1f2924), 0, 1.34, 0);
            papanLabel(bin, item.label, 0, .75, .47, '#2f3d32', .94, .28);
        });

        // Pagar dan lanskap memakai aset Nature Kit lokal; bagian daun dirender dua sisi.
        const skalaPagar = 3.8;
        for (let i = 0; i < 4; i++) {
            const x = 3.2 + i * 4.25;
            [-x, x].forEach(function (posX) {
                pasang(scene, 'fence_simple', { x: posX, y: 0, z: 26, s: skalaPagar });
            });
        }
        for (let z = 4.5; z <= 21.5; z += 4.25) {
            pasang(scene, 'fence_simple', { x: -17, y: 0, z: z, s: skalaPagar, ry: Math.PI / 2 });
            pasang(scene, 'fence_simple', { x: 17, y: 0, z: z, s: skalaPagar, ry: Math.PI / 2 });
        }
        [
            { x: -8.5, y: 1.3, z: -13.2, s: 8.5 },
            { x: 0, y: 1.3, z: -14.2, s: 8.5 },
            { x: 8.5, y: 1.3, z: -13.2, s: 8.5 }
        ].forEach(function (p) { pasang(scene, 'tree_oak', { x: p.x, y: 0, z: p.z, s: p.s, duaSisi: true }); });
        [
            [-4.7, 15.35], [-8.7, 15.35], [-12.0, 15.35],
            [4.7, 15.35], [8.7, 15.35], [12.0, 15.35],
            [-13.1, 19.2], [13.1, 19.2]
        ].forEach(function (p, i) {
            pasang(scene, 'plant_bush', { x: p[0], y: 0, z: p[1], s: i % 2 ? 3.8 : 4.1, duaSisi: true });
        });
        [
            [-6.7, 15.55], [-10.4, 15.55], [6.7, 15.55], [10.4, 15.55]
        ].forEach(function (p, i) {
            pasang(scene, 'rock_smallA', { x: p[0], y: 0, z: p[1], s: 2.8 + (i % 2) * .3 });
        });
    }

    function perbaruiAtap(kamera) {
        const diDalam = Math.abs(kamera.position.x) < 12.5 &&
            kamera.position.z > -9.5 && kamera.position.z < 15.5;
        atap.forEach(function (bagian) {
            bagian.visible = !diDalam && kamera.position.y > 7.2;
        });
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

    window.KIOS = {
        muat: muat,
        pasang: pasang,
        sorot: sorot,
        detak: detak,
        pudar: pudar,
        bangunLingkungan: bangunLingkungan,
        perbaruiAtap: perbaruiAtap,
        daftar: semua
    };
})();
