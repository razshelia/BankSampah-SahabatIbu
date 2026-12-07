/* Hiasan 3D: model GLB (public/components/models) yang bereaksi pada kursor.
   Satu kanvas transparan menutup layar dan menggambar tiap elemen [data-3d] di tempatnya (scissor),
   jadi halaman hanya memakai satu konteks WebGL berapa pun jumlah kotak 3D-nya.
   Tidak ada model buatan kode: hanya berkas .glb yang disediakan. Kalau WebGL atau model gagal,
   kotak tetap tampil sebagai bingkai kosong dan seluruh isi halaman tetap bisa dipakai.

   Gerak disusun bertumpuk (additive overlap): pegas kursor + ayunan diam + dorongan klik dijumlahkan,
   jadi kecepatan tidak pernah jatuh ke nol dan belokan selalu melengkung. */
(function () {
    'use strict';
    if (!window.THREE || !THREE.GLTFLoader) { return; }

    var BASE = (window.KIOS_BASE || '/components/models/').replace(/\/?$/, '/');
    var REDUCED = matchMedia('(prefers-reduced-motion: reduce)');
    var FINE = matchMedia('(hover:hover) and (pointer:fine)');

    /* Komposisi tiap kotak: item = {m: nama model, t: tinggi (satuan dunia), x, z, ry, dalam (paralaks)}.
       aksi menentukan apa yang terjadi saat model diklik. */
    var PRESET = {
        hero: {
            kamera: { y: .42, jarak: 1.0, fov: 25 },
            item: [
                { m: 'arcade-machine', t: 4.5, x: 0, z: 0, ry: -.18, aksi: 'koin', dalam: 1,
                    display: {
                        kicker: 'BANK SAMPAH',
                        lines: ['SAHABAT', 'IBU'],
                        colors: ['#f3faf5', '#f3c64f'],
                        x: 0, y: .48, z: .265, width: .42, height: .155,
                        sizes: [58, 78], background: true, typewriter: true
                    } }
            ]
        },
        sambung: {
            kamera: { y: .48, jarak: 1.05, fov: 27 },
            item: [
                { m: 'vending-machine', t: 3.2, x: 0, z: 0, ry: -.12, aksi: 'getar', dalam: 1,
                    display: {
                        kicker: 'INFO',
                        lines: ['KETUK MESIN'],
                        colors: ['#f3c64f'],
                        x: -.04, y: .7, z: .29, width: .34, height: .105,
                        sizes: [46], background: true
                    } }
            ]
        },
        pintu: {
            kamera: { y: .5, jarak: 1.0, fov: 30 },
            item: [
                { m: 'ticket-machine', t: 1.5, x: 0, z: -1.15, ry: 0, aksi: 'putar', dalam: .6 },
                { m: 'wall-door-rotate', t: 2.5, x: 0, z: 0, ry: 0, aksi: 'pintu', dalam: 1, lebar: 2.1 }
            ]
        },
        arcade: { kamera: { y: .45, jarak: 1.0, fov: 30 }, item: [{ m: 'arcade-machine', t: 2.4, x: 0, z: 0, ry: -.2, aksi: 'koin', dalam: 1 }] },
        vending: { kamera: { y: .45, jarak: 1.0, fov: 30 }, item: [{ m: 'vending-machine', t: 2.4, x: 0, z: 0, ry: -.2, aksi: 'getar', dalam: 1 }] },
        tiket: { kamera: { y: .45, jarak: 1.0, fov: 30 }, item: [{ m: 'ticket-machine', t: 2.4, x: 0, z: 0, ry: -.2, aksi: 'putar', dalam: 1 }] },
        claw: { kamera: { y: .45, jarak: 1.0, fov: 30 }, item: [{ m: 'claw-machine', t: 2.3, x: 0, z: 0, ry: -.2, aksi: 'putar', dalam: 1 }] },
        gerbang: {
            kamera: { y: .48, jarak: .74, fov: 29 },
            item: [
                { m: 'wall-door-rotate', t: 2.8, x: 0, z: 0, ry: .22, aksi: 'pintu', dalam: 1, lebar: 2.35 }
            ]
        }
    };

    /* Halaman aplikasi memilih hiasan menurut alat yang sedang dibuka. */
    var PETA_ALAT = { scan: 'arcade', rak: 'vending', timbang: 'tiket', capit: 'claw', struk: 'gerbang', riwayat: 'arcade' };

    var cache = {};
    function muat(nama) {
        if (!cache[nama]) {
            cache[nama] = new Promise(function (ok, gagal) {
                new THREE.GLTFLoader().load(BASE + nama + '.glb', ok, undefined, gagal);
            });
        }
        return cache[nama];
    }

    var R = null, canvas = null, rusak = false;
    function renderer() {
        if (R || rusak) { return R; }
        try {
            R = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
        } catch (e) { rusak = true; return null; }
        R.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
        R.setClearColor(0x000000, 0);
        R.autoClear = false;
        R.setScissorTest(true);
        canvas = R.domElement;
        canvas.setAttribute('aria-hidden', 'true');
        canvas.className = 'hiasan3d-kanvas';
        document.body.appendChild(canvas);
        resize();
        return R;
    }
    function resize() {
        if (!R) { return; }
        R.setSize(window.innerWidth, window.innerHeight, false);
        canvas.style.width = '100%';
        canvas.style.height = '100%';
    }
    window.addEventListener('resize', resize);

    var views = [];
    var ptr = { x: -1, y: -1, aktif: false };
    var ray = new THREE.Raycaster();

    /* Pegas teredam kritis: kecepatan ikut tersimpan sehingga gerak selalu bersambung. */
    function pegas(s, target, dt, omega) {
        var k = omega * omega, c = 2 * omega;
        s.v += (k * (target - s.x) - c * s.v) * dt;
        s.x += s.v * dt;
    }
    function P(x) { return { x: x || 0, v: 0 }; }

    function roundedRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h - r);
        ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        ctx.lineTo(x + r, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
    }

    function gambarTampilan(state, jumlah) {
        var ctx = state.ctx, conf = state.conf, w = state.canvas.width, h = state.canvas.height;
        ctx.clearRect(0, 0, w, h);
        if (conf.background !== false) {
            var grad = ctx.createRadialGradient(w * .5, h * .45, 20, w * .5, h * .5, w * .6);
            grad.addColorStop(0, '#123828');
            grad.addColorStop(1, '#06150f');
            roundedRect(ctx, 10, 10, w - 20, h - 20, 26);
            ctx.fillStyle = grad;
            ctx.fill();
            ctx.strokeStyle = '#6fe0a2aa';
            ctx.lineWidth = 6;
            ctx.stroke();

            ctx.save();
            roundedRect(ctx, 14, 14, w - 28, h - 28, 22);
            ctx.clip();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.04)';
            for (var sy = 18; sy < h - 18; sy += 10) {
                ctx.fillRect(14, sy, w - 28, 2);
            }
            ctx.restore();
        }
        ctx.textBaseline = 'middle';
        ctx.textAlign = 'center';

        var hasKicker = !!conf.kicker;
        if (hasKicker) {
            ctx.shadowColor = 'transparent';
            ctx.shadowBlur = 0;
            ctx.font = '800 22px "Plus Jakarta Sans", "Segoe UI", sans-serif';
            ctx.fillStyle = '#6fe0a2';
            var tracked = conf.kicker.split('').join(' ');
            ctx.fillText(tracked, w / 2, conf.lines.length > 1 ? 46 : 62);
        }

        var sisa = jumlah;
        conf.lines.forEach(function (line, i) {
            var size = conf.sizes[i] || 56;
            ctx.font = '800 ' + size + 'px "Bricolage Grotesque", "Plus Jakarta Sans", sans-serif';
            var warna = (conf.colors && conf.colors[i]) || '#a4ffca';
            ctx.shadowColor = warna === '#f3c64f' ? '#f3c64f88' : '#6fe0a266';
            ctx.shadowBlur = 16;
            ctx.fillStyle = warna;
            var tampil = line.slice(0, Math.max(0, Math.min(line.length, sisa)));
            var yPos = conf.lines.length === 1
                ? (hasKicker ? 148 : h / 2)
                : (hasKicker ? (i === 0 ? 108 : 184) : (i === 0 ? 84 : 172));
            if (tampil) { ctx.fillText(tampil, w / 2, yPos); }
            sisa -= line.length;
        });
        ctx.shadowColor = 'transparent';
        ctx.shadowBlur = 0;
    }

    function buatTampilan(item, conf) {
        var layar = document.createElement('canvas');
        layar.width = 640;
        layar.height = 256;
        var ctx = layar.getContext('2d');
        var total = conf.lines.reduce(function (jumlah, line) { return jumlah + line.length; }, 0);
        var state = { canvas: layar, ctx: ctx, conf: conf, total: total, jumlah: conf.typewriter ? 0 : total, mulai: null, selesai: !conf.typewriter };
        gambarTampilan(state, state.jumlah);
        var texture = new THREE.CanvasTexture(layar);
        texture.minFilter = THREE.LinearFilter;
        texture.magFilter = THREE.LinearFilter;
        texture.generateMipmaps = false;
        texture.needsUpdate = true;
        if (THREE.sRGBEncoding) { texture.encoding = THREE.sRGBEncoding; }
        var material = new THREE.MeshBasicMaterial({
            map: texture,
            transparent: true,
            depthWrite: false,
            side: THREE.DoubleSide
        });
        var mesh = new THREE.Mesh(new THREE.PlaneGeometry(conf.width, conf.height), material);
        mesh.position.set(conf.x, conf.y, conf.z);
        mesh.userData.opacityAsli = 1;
        mesh.userData.transparentAsli = true;
        item.model.add(mesh);
        item.display = mesh;
        state.texture = texture;
        item.displayState = state;
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                gambarTampilan(state, state.jumlah);
                texture.needsUpdate = true;
            });
        }
    }

    var HERO_PESAN = [
        ['PILAH', 'SAMPAH!'],
        ['SETOR', 'TERCATAT'],
        ['SALDO', 'BERTAMBAH'],
        ['JEMBER', 'ASRI!']
    ];
    var SAMBUNG_PESAN = [
        'SAHABAT IBU',
        'CEK HARGA/KG',
        'PANTAU SALDO',
        'TARIK DANA',
        'SEJAK 2016'
    ];
    var PARTIKEL_GEO = new THREE.OctahedronGeometry(.07, 0);

    function percik(v, jumlah, warna) {
        if (!v || REDUCED.matches) { return; }
        var cy = v.pusat ? v.pusat.y : 1.1;
        var palet = warna || [0x6fe0a2, 0xf3c64f, 0xb8f7d1];
        for (var i = 0; i < (jumlah || 10); i++) {
            var mat = new THREE.MeshBasicMaterial({
                color: palet[i % palet.length],
                transparent: true,
                opacity: 1
            });
            var mesh = new THREE.Mesh(PARTIKEL_GEO, mat);
            var sudut = (Math.PI * 2 * i) / (jumlah || 10) + Math.random() * .4;
            var laju = 1.1 + Math.random() * 1.4;
            mesh.position.set((Math.random() - .5) * .45, cy + (Math.random() - .3) * .3, .35 + Math.random() * .25);
            v.scene.add(mesh);
            v.partikel.push({
                mesh: mesh,
                vx: Math.cos(sudut) * laju,
                vy: 1.6 + Math.random() * 1.7,
                vz: Math.sin(sudut) * laju * .6 + .5,
                umur: 0,
                maks: .65 + Math.random() * .3
            });
        }
    }

    function segarkanLayar(item, kicker, lines, colors) {
        var st = item && item.displayState;
        if (!st) { return; }
        st.conf = Object.assign({}, st.conf, {
            kicker: kicker,
            lines: lines,
            colors: colors || st.conf.colors,
            typewriter: false
        });
        st.selesai = true;
        st.total = lines.reduce(function (n, l) { return n + l.length; }, 0);
        st.jumlah = st.total;
        gambarTampilan(st, st.total);
        st.texture.needsUpdate = true;
    }

    function buatView(el, nama) {
        var conf = PRESET[nama];
        if (!conf) { return null; }
        var v = {
            el: el, nama: nama, conf: conf, items: [], partikel: [], muncul: false,
            scene: new THREE.Scene(),
            kam: new THREE.PerspectiveCamera(conf.kamera.fov, 1, .1, 60),
            grup: new THREE.Group(),
            yaw: P(), pitch: P(), geser: P(), hover: P(), dorong: P(),
            drag: { aktif: false, sentuh: false, locked: false, moved: false, suppressClick: false, startX: 0, startY: 0, lastX: 0, lastY: 0, yaw: 0, pitch: 0, vx: 0, vy: 0, idleAt: 0 },
            skor: 0, pesanIdx: 0, resetTimer: 0,
            siap: false, transisi: 0
        };
        v.scene.add(v.grup);
        v.scene.add(new THREE.HemisphereLight(0xffffff, 0x4a6a5a, 1.15));
        var kunci = new THREE.DirectionalLight(0xfff1dc, 1.35);
        kunci.position.set(-2.5, 4.5, 4);
        v.scene.add(kunci);
        var tepi = new THREE.DirectionalLight(0x8ef0be, .7);
        tepi.position.set(3.5, 2, -3);
        v.scene.add(tepi);
        conf.item.forEach(function (it, i) {
            var h = new THREE.Group();
            h.position.set(it.x, 0, it.z);
            h.rotation.y = it.ry || 0;
            var item = {
                conf: it, grup: h, model: null, putar: null, daunK: null, daunR: null,
                glow: P(), tahan: P(), buka: P(), miring: P(), spin: P(0), tinggi: 0, sudut: 0
            };
            item.spin.v = 0;
            v.grup.add(h);
            v.items.push(item);
            muat(it.m).then(function (g) {
                var m = g.scene.clone(true);
                m.traverse(function (n) {
                    if (n.name === '(%ignore)') { n.visible = false; }
                    if (n.isMesh) {
                        n.material = n.material.clone();
                        n.userData.opacityAsli = n.material.opacity;
                        n.userData.transparentAsli = n.material.transparent;
                        if (n.material.emissive) { n.material.emissive = new THREE.Color(0x000000); }
                        n.userData.item = item;
                    }
                });
                var kotak = new THREE.Box3().setFromObject(m);
                var ukuran = kotak.getSize(new THREE.Vector3());
                var skala = it.lebar ? it.lebar / Math.max(ukuran.x, .001) : it.t / Math.max(ukuran.y, .001);
                m.scale.setScalar(skala);
                var k2 = new THREE.Box3().setFromObject(m);
                var pusat = k2.getCenter(new THREE.Vector3());
                m.position.set(-pusat.x, -k2.min.y, -pusat.z);
                h.add(m);
                item.model = m;
                if (it.display) { buatTampilan(item, it.display); }
                item.tinggi = k2.max.y - k2.min.y;
                item.putar = m.getObjectByName('rotate-y');
                item.daunK = m.getObjectByName('door-left');
                item.daunR = m.getObjectByName('door-right');
                v.siap = true;
                el.classList.add('muat-3d');
                bingkai(v);
                if (nama === 'gerbang' && item.daunK) {
                    setTimeout(function () {
                        item.buka.dituju = 1;
                        item.glow.v += 4.5;
                    }, 180);
                }
            }).catch(function () { el.classList.add('gagal-3d'); });
        });
        return v;
    }

    /* Atur kamera supaya seluruh komposisi pas di kotak, berapa pun rasio kotaknya. */
    function bingkai(v) {
        var kotak = new THREE.Box3().setFromObject(v.grup);
        if (!isFinite(kotak.min.x)) { return; }
        var ukuran = kotak.getSize(new THREE.Vector3());
        v.pusat = kotak.getCenter(new THREE.Vector3());
        v.sx = Math.max(ukuran.x / 2, .5);
        v.sy = Math.max(ukuran.y / 2, .5);
    }

    function atur(v, w, h) {
        v.kam.aspect = w / h;
        var tan = Math.tan(v.kam.fov * Math.PI / 360);
        var jarakY = (v.sy * 1.12) / tan;
        var jarakX = (v.sx * 1.08) / (tan * v.kam.aspect);
        var perlu = (Math.max(jarakY, jarakX) + Math.max(v.sx, .8) * .5) * v.conf.kamera.jarak * 1.25;
        var cy = v.pusat ? v.pusat.y : 1;
        v.kam.position.set(0, cy + perlu * .12, perlu);
        v.kam.lookAt(0, cy - .02, 0);
        v.kam.updateProjectionMatrix();
    }

    /* Dorongan klik: ditambahkan sebagai kecepatan pada pegas, ditambah reaksi layar & partikel 3D. */
    function aksi(v, item) {
        var a = item.conf.aksi;
        if (a === 'koin') {
            item.glow.v += 11; item.tahan.v -= 3.6; v.dorong.v += 5.5;
            item.spin.v += 4.5;
            percik(v, 12, [0xf3c64f, 0x6fe0a2, 0xb8f7d1]);
            if (v.nama === 'hero' && item.displayState) {
                v.skor += 10;
                var msg = HERO_PESAN[v.pesanIdx % HERO_PESAN.length];
                v.pesanIdx += 1;
                segarkanLayar(item, 'POIN +10 · SKOR ' + v.skor, msg, ['#f3faf5', '#f3c64f']);
                clearTimeout(v.resetTimer);
                v.resetTimer = setTimeout(function () {
                    segarkanLayar(item, 'BANK SAMPAH', ['SAHABAT', 'IBU'], ['#f3faf5', '#f3c64f']);
                }, 4200);
            }
        }
        else if (a === 'putar') {
            item.spin.v += 15; item.tahan.v += 3.6; v.dorong.v += 3.5;
            percik(v, 8, [0x6fe0a2, 0xb8f7d1]);
        }
        else if (a === 'getar') {
            item.miring.v += 18; item.tahan.v += 2.8; v.dorong.v += 3.5; item.glow.v += 7;
            percik(v, 9, [0x6fe0a2, 0xf3c64f]);
            if (v.nama === 'sambung' && item.displayState) {
                v.pesanIdx = (v.pesanIdx + 1) % SAMBUNG_PESAN.length;
                var teksInfo = SAMBUNG_PESAN[v.pesanIdx];
                segarkanLayar(item, 'INFO', [teksInfo], [v.pesanIdx === 0 ? '#f3faf5' : '#6fe0a2']);
            }
        }
        else if (a === 'goyang') { item.miring.v += 10; item.tahan.v += 2.4; percik(v, 6); }
        else if (a === 'pintu') {
            var bukaBaru = item.buka.dituju ? 0 : 1;
            v.items.forEach(function (it) {
                if (it.daunK) { it.buka.dituju = bukaBaru; it.glow.v += 5; }
                else if (it.conf.aksi === 'putar') { it.spin.v += 10; }
            });
            v.dorong.v += 3;
            percik(v, bukaBaru ? 10 : 5, [0x6fe0a2, 0xf3c64f]);
        }
        else { item.glow.v += 6; percik(v, 6); }
    }

    function pilih(v, cx, cy) {
        if (!v.siap) { return null; }
        var r = v.el.getBoundingClientRect();
        var nx = ((cx - r.left) / r.width) * 2 - 1, ny = -((cy - r.top) / r.height) * 2 + 1;
        ray.setFromCamera(new THREE.Vector2(nx, ny), v.kam);
        var hit = ray.intersectObjects(v.grup.children, true);
        for (var i = 0; i < hit.length; i++) {
            if (hit[i].object.userData && hit[i].object.userData.item) { return hit[i].object.userData.item; }
        }
        return null;
    }

    /* ---------- pointer ---------- */
    window.addEventListener('pointermove', function (e) {
        ptr.x = e.clientX; ptr.y = e.clientY; ptr.aktif = true;
        if (e.pointerType === 'touch') { return; }
        views.forEach(function (v) {
            if (!v.muncul) { return; }
            var r = v.el.getBoundingClientRect();
            var di = ptr.x >= r.left && ptr.x <= r.right && ptr.y >= r.top && ptr.y <= r.bottom;
            var tahan = null;
            if (di) { tahan = pilih(v, ptr.x, ptr.y); }
            if (tahan !== v.sorot) { v.sorot = tahan; }
            v.el.classList.toggle('di-model', !!tahan);
        });
    }, { passive: true });
    document.addEventListener('pointerleave', function () { ptr.aktif = false; });
    window.addEventListener('blur', function () { ptr.aktif = false; });

    function pasangKlik(v) {
        function picu(it) {
            if (!it) { return; }
            aksi(v, it);
            v.el.dispatchEvent(new CustomEvent('model3d:klik', { bubbles: true, detail: it.conf.m }));
        }
        v.el.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 && e.pointerType === 'mouse') { return; }
            var d = v.drag;
            d.aktif = true;
            d.sentuh = e.pointerType === 'touch';
            d.locked = !d.sentuh;
            d.moved = false;
            d.suppressClick = false;
            d.startX = d.lastX = e.clientX;
            d.startY = d.lastY = e.clientY;
            d.vx = 0; d.vy = 0;
            if (!d.sentuh) {
                v.el.classList.add('sedang-seret');
                try { v.el.setPointerCapture(e.pointerId); } catch (_) {}
            }
        });
        window.addEventListener('pointermove', function (e) {
            var d = v.drag;
            if (!d.aktif) { return; }
            var dx = e.clientX - d.lastX;
            var dy = e.clientY - d.lastY;
            var totalX = e.clientX - d.startX;
            var totalY = e.clientY - d.startY;
            if (d.sentuh && !d.locked) {
                if (Math.hypot(totalX, totalY) < 8) { return; }
                if (Math.abs(totalX) > Math.abs(totalY)) { d.locked = true; }
                else { d.aktif = false; return; }
            }
            if (Math.hypot(totalX, totalY) > 5) { d.moved = true; }
            d.yaw += dx * .014;
            d.pitch = Math.max(-.5, Math.min(.5, d.pitch + dy * .009));
            d.vx = Math.max(-14, Math.min(14, dx * .32));
            d.vy = Math.max(-8, Math.min(8, dy * .18));
            d.lastX = e.clientX;
            d.lastY = e.clientY;
            d.idleAt = performance.now();
        }, { passive: true });
        function lepas() {
            var d = v.drag;
            if (!d.aktif) { return; }
            d.aktif = false;
            if (d.moved) { d.suppressClick = true; }
            d.idleAt = performance.now();
            v.el.classList.remove('sedang-seret');
        }
        window.addEventListener('pointerup', lepas);
        window.addEventListener('pointercancel', lepas);
        v.el.addEventListener('click', function (e) {
            if (v.drag.suppressClick) { v.drag.suppressClick = false; return; }
            var it = pilih(v, e.clientX, e.clientY) || v.items.find(function (item) { return item.model; }) || v.items[0];
            if (it) { picu(it); }
            else if (v.items.length) { v.dorong.v += 2.2; }
        });
        v.el.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') { return; }
            e.preventDefault();
            picu(v.sorot || v.items.find(function (item) { return item.model; }) || v.items[0]);
        });
    }

    /* ---------- gambar ---------- */
    var io = ('IntersectionObserver' in window) ? new IntersectionObserver(function (es) {
        es.forEach(function (e) {
            for (var i = 0; i < views.length; i++) { if (views[i].el === e.target) { views[i].muncul = e.isIntersecting; } }
        });
    }, { rootMargin: '80px' }) : null;

    var t0 = performance.now(), tl = t0, rid = 0;
    function lingkar(now) {
        rid = 0;
        if (document.hidden) { return; }
        rid = requestAnimationFrame(lingkar);
        var dt = Math.min(.05, (now - tl) / 1000); tl = now;
        var t = (now - t0) / 1000;
        if (!R) { return; }
        var diam = REDUCED.matches;
        R.setScissorTest(false);
        R.clear();
        R.setScissorTest(true);
        var vw = window.innerWidth, vh = window.innerHeight;
        var bilah = document.getElementById('top');
        var batasAtas = bilah ? Math.max(0, bilah.getBoundingClientRect().bottom) : 0;
        views.forEach(function (v) {
            if (!v.siap || !v.el.isConnected) { return; }
            var r = v.el.getBoundingClientRect();
            if (r.width < 4 || r.height < 4 || r.bottom < 0 || r.top > vh || r.right < 0 || r.left > vw) { return; }
            v.muncul = true;
            var di = ptr.aktif && ptr.x >= r.left && ptr.x <= r.right && ptr.y >= r.top && ptr.y <= r.bottom;
            // arah kursor terhadap pusat kotak, meski kursor di luar kotak (lebih lemah)
            var dx = ptr.aktif && FINE.matches ? (ptr.x - (r.left + r.width / 2)) / (vw * .5) : Math.sin(t * .5 + v.el.offsetTop) * .35;
            var dy = ptr.aktif && FINE.matches ? (ptr.y - (r.top + r.height / 2)) / (vh * .5) : Math.cos(t * .4) * .2;
            dx = Math.max(-1, Math.min(1, dx)); dy = Math.max(-1, Math.min(1, dy));
            var scroll = ((r.top + r.height / 2) - vh / 2) / vh;
            var kuat = di ? 1 : .55;
            var omega = diam ? 40 : 9;
            var transisi = Math.max(0, Math.min(1, v.transisi));
            var d = v.drag;
            if (!d.aktif) {
                d.yaw += d.vx * dt;
                d.pitch = Math.max(-.5, Math.min(.5, d.pitch + d.vy * dt));
                d.vx *= Math.exp(-3.4 * dt);
                d.vy *= Math.exp(-4.5 * dt);
                if (now - d.idleAt > 2200) {
                    d.yaw += (0 - d.yaw) * Math.min(1, dt * 2.2);
                    d.pitch += (0 - d.pitch) * Math.min(1, dt * 2.2);
                }
            }
            pegas(v.yaw, diam ? 0 : dx * .75 * kuat + scroll * .22, dt, omega);
            pegas(v.pitch, diam ? 0 : dy * .22 * kuat, dt, omega);
            pegas(v.hover, di ? 1 : 0, dt, 10);
            pegas(v.dorong, 0, dt, 7);
            var idle = diam ? 0 : Math.sin(t * .9 + v.el.offsetLeft * .01) * .05;
            v.grup.rotation.y = v.yaw.x + d.yaw + idle + (v.nama === 'hero' ? transisi * .35 : v.nama === 'sambung' ? (1 - transisi) * -.22 : 0);
            v.grup.rotation.x = v.pitch.x * .5 + d.pitch;
            v.grup.scale.setScalar(1 + v.hover.x * .035 + v.dorong.x * .018);
            for (var pi = v.partikel.length - 1; pi >= 0; pi--) {
                var pk = v.partikel[pi];
                pk.umur += dt;
                if (pk.umur >= pk.maks) {
                    v.scene.remove(pk.mesh);
                    pk.mesh.material.dispose();
                    v.partikel.splice(pi, 1);
                    continue;
                }
                pk.vy -= 4.8 * dt;
                pk.mesh.position.x += pk.vx * dt;
                pk.mesh.position.y += pk.vy * dt;
                pk.mesh.position.z += pk.vz * dt;
                pk.mesh.rotation.x += 5 * dt;
                pk.mesh.rotation.y += 6 * dt;
                var sisaPk = 1 - pk.umur / pk.maks;
                pk.mesh.scale.setScalar(sisaPk);
                pk.mesh.material.opacity = sisaPk;
            }
            atur(v, r.width, r.height);
            v.items.forEach(function (it, i) {
                if (!it.model) { return; }
                var par = it.conf.dalam || 1;
                var tujuanGlow = (v.sorot === it ? .55 : 0);
                pegas(it.glow, tujuanGlow, dt, 9);
                pegas(it.tahan, 0, dt, 8);
                pegas(it.miring, 0, dt, 6);
                it.spin.x += it.spin.v * dt;
                it.spin.v += (-it.spin.v * 1.6 + (it.putar ? 0 : 0)) * dt;
                // paralaks: benda yang lebih dekat bergeser lebih banyak terhadap kursor
                it.grup.position.x = it.conf.x + (diam ? 0 : v.yaw.x * .3 * (par - 1));
                it.grup.position.y = it.tahan.x * .22 + (diam ? 0 : Math.sin(t * 1.1 + i * 1.7) * .018 * par);
                it.grup.rotation.z = it.miring.x * .06;
                it.grup.rotation.y = (it.conf.ry || 0) + (it.conf.aksi === 'putar' && !it.putar ? it.spin.x : 0);
                if (it.putar) { it.putar.rotation.y += (diam ? .3 : 1.4 + Math.abs(it.spin.v) * 1.2) * dt; }
                if (it.daunK) {
                    var tujuanBuka = it.buka.dituju != null ? it.buka.dituju : (v.pintuBuka ? 1 : 0);
                    pegas(it.buka, tujuanBuka, dt, 7);
                    var b = Math.max(0, Math.min(1.05, it.buka.x));
                    it.daunK.rotation.y = -b * 1.7;
                    it.daunR.rotation.y = b * 1.7;
                }
                if (it.displayState && it.displayState.conf.typewriter && !it.displayState.selesai) {
                    var tampilan = it.displayState;
                    if (tampilan.mulai === null) { tampilan.mulai = t; }
                    var jumlahHuruf = diam ? tampilan.total : Math.min(tampilan.total, Math.floor((t - tampilan.mulai) * 8));
                    if (jumlahHuruf !== tampilan.jumlah) {
                        tampilan.jumlah = jumlahHuruf;
                        gambarTampilan(tampilan, jumlahHuruf);
                        tampilan.texture.needsUpdate = true;
                    }
                    if (jumlahHuruf >= tampilan.total) { tampilan.selesai = true; }
                }
                var g = Math.max(0, it.glow.x);
                var opacity = 1;
                it.model.traverse(function (n) {
                    if (n.isMesh) {
                        if (n.material.emissive) {
                            n.material.emissive.setRGB(.25 * g, .9 * g, .55 * g);
                            n.material.emissiveIntensity = Math.min(1.2, g);
                        }
                        n.material.opacity = n.userData.opacityAsli * opacity;
                        n.material.transparent = n.userData.transparentAsli || n.material.opacity < 1;
                    }
                });
            });
            // bagian yang tertutup header tidak digambar
            var potongAtas = Math.max(0, batasAtas - r.top);
            var tinggiGuna = r.height - potongAtas;
            if (tinggiGuna < 2) { return; }
            var vy = Math.round(vh - r.bottom);
            R.setViewport(r.left, vy, r.width, r.height);
            R.setScissor(r.left, vy, r.width, tinggiGuna);
            R.render(v.scene, v.kam);
        });
    }
    function hidupkan() { if (!rid) { tl = performance.now(); rid = requestAnimationFrame(lingkar); } }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { hidupkan(); } });

    /* ---------- pasang ---------- */
    function pasang(el, nama) {
        if (el.__h3d) { return el.__h3d; }
        if (!renderer()) { return null; }
        var v = buatView(el, nama);
        if (!v) { return null; }
        el.__h3d = v;
        el.classList.add('kotak-3d');
        views.push(v);
        pasangKlik(v);
        if (io) { io.observe(el); }
        hidupkan();
        return v;
    }
    function cabut(el) {
        var v = el.__h3d;
        if (!v) { return; }
        views = views.filter(function (x) { return x !== v; });
        if (io) { io.unobserve(el); }
        el.__h3d = null;
        el.classList.remove('kotak-3d', 'muat-3d', 'gagal-3d', 'di-model');
    }
    function pasangGuestForm() {
        var guest = document.querySelector('.guest-3d');
        var ruang = document.querySelector('main.pgm');
        if (!guest || !ruang || guest.__guestWired) { return; }
        guest.__guestWired = true;

        function setPintu(buka) {
            var v = guest.__h3d;
            if (!v) { return; }
            v.items.forEach(function (it) {
                if (it.daunK) { it.buka.dituju = buka ? 1 : 0; it.glow.v += buka ? 3.5 : 1.5; }
                else if (buka && it.conf.aksi === 'putar') { it.spin.v += 5; }
            });
        }

        ruang.querySelectorAll('form button[type="submit"], a.btn').forEach(function (btn) {
            btn.addEventListener('pointerenter', function () { setPintu(true); });
            btn.addEventListener('focus', function () { setPintu(true); });
        });

        ruang.querySelectorAll('input, textarea, select').forEach(function (inp) {
            inp.addEventListener('focus', function () {
                var v = guest.__h3d;
                if (!v) { return; }
                v.dorong.v += 1.6;
                v.items.forEach(function (it) { it.glow.v += 2; });
            });
            inp.addEventListener('input', function () {
                var v = guest.__h3d;
                if (!v) { return; }
                v.dorong.v += .9;
                v.items.forEach(function (it) { it.glow.v += 1.4; });
            });
        });

        var form = ruang.querySelector('form');
        if (form) {
            form.addEventListener('submit', function () {
                var v = guest.__h3d;
                if (!v) { return; }
                setPintu(true);
                percik(v, 10, [0x6fe0a2, 0xf3c64f]);
            });
        }
    }

    function pindai() {
        document.querySelectorAll('[data-3d]').forEach(function (el) { pasang(el, el.getAttribute('data-3d')); });
        pasangGuestForm();
        // hiasan halaman aplikasi mengikuti alat yang sedang terbuka
        var tempat = document.querySelector('[data-3d-ikut]');
        if (tempat) {
            var a = document.querySelector('#isi [data-alat]');
            var nama = (a && PETA_ALAT[a.dataset.alat]) || 'arcade';
            if (tempat.__h3d && tempat.__h3d.nama !== nama) { cabut(tempat); }
            pasang(tempat, nama);
        }
    }
    window.Hiasan3D = {
        pindai: pindai,
        pintu: function (el, buka) {
            var v = el && el.__h3d;
            if (!v) { return; }
            v.items.forEach(function (it) { if (it.daunK) { it.buka.dituju = buka ? 1 : 0; } });
        },
        ketukSambung: function () {
            views.forEach(function (v) {
                if (v.nama !== 'sambung' || !v.items.length) { return; }
                aksi(v, v.items[0]);
            });
        },
        resetSambung: function () {
            views.forEach(function (v) {
                if (v.nama !== 'sambung' || !v.items.length) { return; }
                v.pesanIdx = 0;
                segarkanLayar(v.items[0], 'INFO', ['KETUK MESIN'], ['#f3c64f']);
            });
        },
        transisi: function (progress) {
            views.forEach(function (v) {
                if (v.nama === 'hero' || v.nama === 'sambung') { v.transisi = progress; }
            });
        }
    };
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', pindai); } else { pindai(); }
    document.addEventListener('app:page-ready', pindai);
})();
