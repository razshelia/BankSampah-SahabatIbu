<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Kios Arcade Bank Sampah 3D</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rubik:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet">
<style>
:root{--ink:#eef5f0;--glass:#141c18a8;--line:#ffffff1f;--green:#6fe0a2;--yel:#f3c64f;box-sizing:border-box}
*{box-sizing:border-box;margin:0}
html,body{height:100%;overflow:hidden;background:#1b211e;color:var(--ink);font-family:"Rubik","Segoe UI","Trebuchet MS",sans-serif}
body{padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
canvas{display:block;width:100%;height:100%;touch-action:none}
body:after{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(ellipse at 50% 45%,#0000 55%,#000a 100%)}
#top{position:fixed;z-index:5;left:16px;right:16px;top:calc(14px + env(safe-area-inset-top,0px));display:flex;align-items:center;justify-content:space-between;gap:12px;pointer-events:none}
#top>*{pointer-events:auto}
.g{background:var(--glass);border:1px solid var(--line);backdrop-filter:blur(18px) saturate(1.5);-webkit-backdrop-filter:blur(18px) saturate(1.5);box-shadow:0 10px 30px #0006,inset 0 1px 0 #ffffff1a}
.brand{display:flex;gap:10px;align-items:center;padding:8px 16px 8px 10px;border-radius:18px}
.brand i{width:30px;height:30px;border-radius:10px;background:conic-gradient(from 200deg,#6fe0a2,#2f7d5b,#f3c64f,#6fe0a2);box-shadow:0 0 18px #6fe0a255}
.brand b{font-size:14px;display:block;line-height:1.1}.brand span{font-size:11px;opacity:.6}
#nav{position:relative;display:flex;gap:2px;padding:5px;border-radius:999px}
#nav button{position:relative;z-index:1;background:none;border:0;color:var(--ink);font:inherit;font-size:12.5px;font-weight:650;padding:9px 14px;border-radius:999px;cursor:pointer;opacity:.72;white-space:nowrap;transition:color .2s,opacity .2s}
#nav button.on{color:#0f1f17;opacity:1}
#nav button:hover{opacity:1}
#nav button:focus-visible,.sw:focus-visible{outline:2px solid var(--green);outline-offset:2px}
#ind{position:absolute;top:5px;bottom:5px;left:0;border-radius:999px;background:linear-gradient(#f4fbf6,#bfe9d1);transition:transform .45s cubic-bezier(.3,1.3,.5,1),width .3s;box-shadow:0 4px 14px #6fe0a244}
.right{display:flex;gap:8px;align-items:center}
.sw{display:flex;align-items:center;gap:9px;border-radius:999px;padding:8px 14px 8px 9px;color:var(--ink);font:inherit;font-size:12.5px;font-weight:650;cursor:pointer}
.sw .k{width:34px;height:20px;border-radius:12px;background:#ffffff2a;position:relative;transition:background .3s}
.sw .k:after{content:"";position:absolute;left:3px;top:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:transform .3s}
.sw.on .k{background:var(--green)}.sw.on .k:after{transform:translateX(14px)}
.sw em{font-style:normal;opacity:.7;font-weight:500}
.bal{border-radius:18px;padding:7px 15px;text-align:right}.bal small{font-size:10px;opacity:.6;display:block}.bal b{font-size:15px;color:var(--green)}
#hint{pointer-events:none;position:fixed;z-index:5;left:50%;transform:translateX(-50%);top:calc(78px + env(safe-area-inset-top,0px));width:max-content;max-width:min(760px,92vw);padding:10px 18px;border-radius:999px;font-size:15px;font-weight:700;line-height:1.35;text-align:center;color:#fff;background:#0f1a15e6;border:1px solid #6fe0a266;box-shadow:0 8px 24px #0009;pointer-events:none;text-shadow:0 1px 2px #000a;transition:opacity .7s}
@media(max-width:1040px){#nav{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(12px + env(safe-area-inset-bottom,0px));max-width:96vw;overflow-x:auto}.brand span,.sw em{display:none}}
@media(max-width:520px){.brand b{display:none}#hint{font-size:13px;padding:8px 14px;border-radius:18px}.bal{padding:5px 10px}.bal b{font-size:13px}.sw{padding:8px 10px;font-size:11.5px}.right{gap:6px}}
@keyframes bump{40%{transform:scale(1.14)}}.bump{animation:bump .45s}
.pop{position:fixed;z-index:9;font-weight:800;font-size:16px;pointer-events:none;animation:pop 1.4s ease-out forwards;text-shadow:0 2px 8px #000b}.pop.up{color:#6fe0a2}.pop.dn{color:#ff8a7a}
@keyframes pop{from{opacity:0;transform:translate(-50%,-6px)}15%{opacity:1}to{opacity:0;transform:translate(-50%,38px)}}
#note{position:fixed;z-index:9;left:50%;top:calc(132px + env(safe-area-inset-top,0px));transform:translate(-50%,-10px);opacity:0;max-width:92vw;padding:11px 20px;border-radius:999px;font-weight:800;font-size:15px;color:#0f1f17;background:#6fe0a2;box-shadow:0 10px 26px #0008;pointer-events:none;transition:.28s;text-align:center}#note.on{opacity:1;transform:translate(-50%,0)}

#remote{position:fixed;z-index:6;left:50%;transform:translateX(-50%);bottom:calc(10px + env(safe-area-inset-bottom,0px));width:min(940px,98vw);display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:22px;background:linear-gradient(165deg,#fffdf6f2,#e6dec9f2);color:#26332d;box-shadow:0 14px 30px #0007,inset 0 2px 0 #fff,inset 0 -4px 0 #0000001a;border:1px solid #fff9;transition:opacity .25s}
#remote.dim{opacity:.18;pointer-events:none}
.home{flex:none;width:44px;height:44px;border-radius:50%;border:0;cursor:pointer;background:radial-gradient(circle at 35% 30%,#a8f5c8,#3fae78);box-shadow:0 4px 0 #23744f,0 6px 10px #0004;display:grid;place-items:center;transition:transform .12s,box-shadow .12s}
.home:active,.home.on{transform:translateY(3px);box-shadow:0 1px 0 #23744f}
.lcd{flex:none;width:148px;background:linear-gradient(#12201a,#0b1511);border-radius:12px;padding:5px 10px;box-shadow:inset 0 0 0 2px #0008,inset 0 0 14px #6fe0a222;color:#8ef0be}
.lcd b{font-size:14px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.lcd span{font-size:10px;color:#f3c64f}
.ar{flex:none;display:flex;gap:4px}.ar button{width:32px;height:36px;border-radius:11px;border:0;background:#d4cbb4;color:#26332d;font-size:11px;cursor:pointer;box-shadow:0 3px 0 #a79d84}
.ar button:active{transform:translateY(2px);box-shadow:0 1px 0 #a79d84}
#keys{flex:1;display:grid;grid-template-columns:repeat(7,1fr);gap:5px}
#keys button{border:0;border-radius:11px;height:42px;font:inherit;font-weight:800;font-size:13px;color:#26332d;cursor:pointer;background:var(--c);box-shadow:0 3px 0 var(--d);transition:transform .1s,box-shadow .1s}
#keys button:hover{transform:translateY(-1px)}
#keys button.on{transform:translateY(3px);box-shadow:0 0 0 var(--d),inset 0 0 0 2px #2fbf71}
.slide{flex:none;display:flex;align-items:center;gap:7px;border:0;border-radius:999px;padding:6px 11px 6px 6px;font:inherit;font-size:11.5px;font-weight:800;color:#26332d;background:#d4cbb4;box-shadow:inset 0 2px 4px #0003;cursor:pointer}
.slide .k{width:32px;height:20px;border-radius:11px;background:#a79d84;position:relative;transition:background .3s}
.slide .k:after{content:"";position:absolute;left:3px;top:3px;width:14px;height:14px;border-radius:50%;background:#fff;box-shadow:0 2px 3px #0004;transition:transform .3s}
.slide.on .k{background:#2fbf71}.slide.on .k:after{transform:translateX(12px)}
.slide em{font-style:normal;font-weight:600;opacity:.65}
.fold{flex:none;width:28px;height:36px;border:0;border-radius:10px;background:#d4cbb4;color:#26332d;cursor:pointer;transition:transform .2s}
#pad{position:fixed;z-index:6;right:14px;bottom:calc(96px + env(safe-area-inset-bottom,0px));display:grid;grid-template-columns:repeat(3,46px);gap:6px;padding:8px;border-radius:20px}
#pad button{height:46px;border:0;border-radius:14px;background:#ffffff1c;color:var(--ink);font:inherit;font-size:12px;font-weight:800;cursor:pointer;touch-action:none;display:grid;place-items:center;gap:0;line-height:1.05}
#pad button:active,#pad button.h{background:var(--green);color:#0f1f17}
#pad button:focus-visible{outline:2px solid var(--green);outline-offset:2px}
#pad b{font-size:17px;display:block}
@media(max-width:900px){#pad{bottom:calc(150px + env(safe-area-inset-bottom,0px));right:10px;grid-template-columns:repeat(3,42px)}#pad button{height:42px}}
#pad{display:flex;grid-template-columns:none;align-items:center;gap:10px;padding:10px;border-radius:26px}
#pad .zm{display:flex;flex-direction:column;gap:8px}#pad .zm button{width:46px;height:46px}#pad .zm b{font-size:22px}
#joy{position:relative;width:124px;height:124px;border-radius:50%;background:radial-gradient(circle at 50% 45%,#ffffff26,#ffffff0d 70%);border:2px solid #ffffff33;box-shadow:inset 0 4px 14px #0006;touch-action:none;cursor:grab}
#joy .a{position:absolute;font-style:normal;font-size:12px;opacity:.55;color:var(--ink)}#joy .u{left:50%;top:7px;transform:translateX(-50%)}#joy .d{left:50%;bottom:7px;transform:translateX(-50%)}#joy .l{left:9px;top:50%;transform:translateY(-50%)}#joy .r{right:9px;top:50%;transform:translateY(-50%)}
#knob{position:absolute;left:50%;top:50%;width:54px;height:54px;margin:-27px 0 0 -27px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#a8f5c8,#3fae78);box-shadow:0 5px 0 #23744f,0 8px 14px #0006;transition:transform .18s}
#joy.on{cursor:grabbing}#joy.on #knob{transition:none}
@media(max-width:900px){#pad{padding:8px;gap:8px}#joy{width:108px;height:108px}#knob{width:48px;height:48px;margin:-24px 0 0 -24px}}
#remote.min #keys{display:none}#remote.min .fold{transform:rotate(180deg)}#remote.min{width:auto}
#remote button:focus-visible{outline:3px solid #2f7d5b;outline-offset:2px}
@media(max-width:900px){#remote{flex-wrap:wrap;padding:6px 8px;gap:6px;border-radius:18px}.lcd{flex:1;width:auto}#keys{order:9;flex:0 0 100%}#keys button{height:34px;font-size:10px;border-radius:9px}.slide em{display:none}}
</style></head><body>
<header id="top"><div class="brand g"><img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34"><div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div></div><div class="right"><div class="bal g" id="balbox"><small>Saldo</small><b id="balv"></b></div><div class="bal g" id="dombox"><small>Dompet tunai</small><b id="domv"></b></div>@auth
<a class="sw g blade-td-none" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('nasabah.dashboard') }}" >&larr; Kembali</a>
@else
<a class="sw g blade-td-none" href="{{ url('/') }}" >&larr; Beranda</a><a class="sw g blade-td-none" href="{{ route('login') }}" >Masuk atau daftar</a>
@endauth</div></header>
<div id="remote" role="toolbar" aria-label="Remote garasi">
<button class="home" onclick="goStart()" aria-label="Kembali ke awal, di luar garasi"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0d2a1b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-6h4v6"/></svg></button>
<div class="lcd" aria-live="polite"><b id="loc">Luar kios</b><span id="ds2">Pintu tertutup</span></div>
<div class="ar"><button onclick="step(-1)" aria-label="Alat sebelumnya">◀</button><button onclick="step(1)" aria-label="Alat berikutnya">▶</button></div>
<div id="keys"></div>
<button id="doorBtn" class="slide" onclick="toggleDoor()" aria-label="Buka atau tutup pintu garasi"><span class="k"></span>Pintu <em id="ds">tutup</em></button>
<button class="fold" onclick="this.parentNode.classList.toggle('min')" aria-label="Ciutkan atau perluas tombol alat">▾</button></div>
<div id="pad" class="g" role="group" aria-label="Kendali jalan dan zoom"><div id="joy" role="application" aria-label="Joystick: geser ke segala arah untuk berjalan"><i class="a u">&#9650;</i><i class="a d">&#9660;</i><i class="a l">&#9664;</i><i class="a r">&#9654;</i><div id="knob"></div></div><div class="zm"><button data-h="zi" aria-label="Zoom masuk"><b>+</b></button><button data-h="zo" aria-label="Zoom keluar"><b>&minus;</b></button></div></div>
<div id="hint">Kios masih tertutup. Buka pintunya atau pilih panel di samping.</div><div id="note" role="status" aria-live="polite"></div>
@php
    $curUser = auth()->user();
    $nasabah = $curUser?->nasabah;
    $namaNasabah = $nasabah ? $curUser->name : ($curUser?->role === 'admin' ? 'Ibu Ani (Demo)' : ($curUser?->name ?? 'Ani'));
    $nomorNasabah = $nasabah?->nomor_nasabah ?? 'NSB-0842';
    $saldoTersediaAwal = (string) ($nasabah?->saldo_tersedia ?? '0.00');
    $saldoAwal = $nasabah && bccomp($saldoTersediaAwal, '10000', 2) >= 0
        ? $saldoTersediaAwal
        : '50000';
@endphp
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
<script>window.KIOS_BASE="{{ asset('components/models') }}/";</script>
<script src="{{ asset('assets/vendor/GLTFLoader.js') }}"></script>
<script src="{{ asset('assets/js/kios3d.js') }}?v=1"></script>
<script>
const USER_NAME = @js($namaNasabah);
const USER_NO = @js($nomorNasabah);
const rp=n=>'Rp '+Math.round(n).toLocaleString('id-ID');
const fmt=k=>k.toFixed(2).replace('.',',');
const J={Plastik:{h:3000,c:0x6fb4e6,d:'Botol PET bersih, tanpa tutup dan label.'},Kertas:{h:2000,c:0xd9b27a,d:'Kertas dan kardus kering, diikat per tumpuk.'},Logam:{h:5000,c:0xaab3bb,d:'Kaleng dan besi, sisa isi dibersihkan.'}};
const S={stok:{Plastik:2.5,Kertas:2,Logam:1},dompet:0,sync:0,bs:{{ $saldoAwal }},bt:0,saldo:{{ $saldoAwal }},tahan:0,riw:[],cart:[],tarik:[],n:1,tn:1,sel:'Plastik',kg:1,nom:{{ bccomp($saldoAwal, '10000', 2) >= 0 ? 10000 : 0 }},busy:false,f:'all',m:{}};
const avail=()=>S.saldo-S.tahan;
const $=id=>document.getElementById(id);

const R=new THREE.WebGLRenderer({antialias:true});R.setPixelRatio(Math.min(devicePixelRatio,2));R.shadowMap.enabled=true;R.shadowMap.type=THREE.PCFSoftShadowMap;
document.body.prepend(R.domElement);
const sc=new THREE.Scene();sc.background=new THREE.Color(0xa9ddd2);sc.fog=new THREE.Fog(0xa9ddd2,30,70);
const cam=new THREE.PerspectiveCamera(42,1,.1,60);
sc.add(new THREE.HemisphereLight(0xfff3dc,0x4a4a40,.8));
const sun=new THREE.SpotLight(0xfff0d0,1.3,40,.9,.5);sun.position.set(2,11,6);sun.castShadow=true;sun.shadow.mapSize.set(1536,1536);sc.add(sun);
const M=(c,r=.6,m=0)=>new THREE.MeshStandardMaterial({color:c,roughness:r,metalness:m});
function box(w,h,d,mat,x,y,z,p){const m=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),mat);m.position.set(x,y,z);m.castShadow=m.receiveShadow=true;(p||sc).add(m);return m}
function cyl(r,h,mat,x,y,z,p,s=24){const m=new THREE.Mesh(new THREE.CylinderGeometry(r,r,h,s),mat);m.position.set(x,y,z);m.castShadow=true;(p||sc).add(m);return m}
const rr=(g,x,y,w,h,r)=>{g.beginPath();g.roundRect?g.roundRect(x,y,w,h,r):g.rect(x,y,w,h)};
const tx=(g,s,x,y,sz=34,col='#8ef0be',a='left',wt='800')=>{g.fillStyle=col;g.font=wt+' '+sz+'px Trebuchet MS';g.textAlign=a;g.fillText(s,x,y)};
const bg=(g,W,H,c='#12201a')=>{const q=g.createLinearGradient(0,0,0,H);q.addColorStop(0,c);q.addColorStop(1,'#0b1511');g.fillStyle=q;g.fillRect(0,0,W,H)};
const SC=[];
function screen(w,h,x,y,z,p,ry=0,px=512){const c=document.createElement('canvas');c.width=px;c.height=Math.round(px*h/w);const g=c.getContext('2d');const t=new THREE.CanvasTexture(c);t.anisotropy=8;const m=new THREE.Mesh(new THREE.PlaneGeometry(w,h),new THREE.MeshBasicMaterial({map:t}));m.position.set(x,y,z);m.rotation.y=ry;(p||sc).add(m);m.hot=[];m.W=c.width;m.H=c.height;
 const B=(bx,by,bw,bh,l,cb,k='n')=>{const C={g:['#6fe0a2','#0d2a1b'],r:['#ff8a7a','#3a0f09'],y:['#f3c64f','#2b1f00'],n:['#2c3b34','#eef5f0'],on:['#eef5f0','#16201b'],p:['#e3d7bd','#3a2f1e'],pon:['#2f7d5b','#ffffff']}[k];g.globalAlpha=cb?1:.35;g.fillStyle=C[0];rr(g,bx,by,bw,bh,bh*.28);g.fill();g.fillStyle=C[1];g.font='800 '+Math.round(bh*.42)+'px Trebuchet MS';g.textAlign='center';g.fillText(l,bx+bw/2,by+bh*.64);g.globalAlpha=1;if(cb)m.hot.push({x:bx,y:by,w:bw,h:bh,cb})};
 m.paint=f=>{m.draw=f;m.render()};m.render=()=>{if(!m.draw)return;m.hot=[];m.draw(g,c.width,c.height,B);t.needsUpdate=true};SC.push(m);return m}
const hit=[];function tag(g,k){g.traverse(o=>{o.userData.k=k});hit.push(g)}
function tagUlang(){hit.forEach(g=>{const k=g.userData.k;g.traverse(o=>{if(o.userData.k===undefined){o.userData.k=k;if(g.userData.dr)o.userData.dr=1}})})}
const redraw=()=>{SC.forEach(s=>s.render());chip('balv','balbox',avail());chip('domv','dombox',S.dompet)};
const last={};
function chip(id,box,val){const e=$(id);if(!e)return;e.textContent=rp(val);const o=last[id];if(o!==undefined&&Math.round(val)!==Math.round(o)){const b=$(box);b.classList.remove('bump');void b.offsetWidth;b.classList.add('bump');pop(box,(val>o?'+':'−')+rp(Math.abs(val-o)),val>o)}last[id]=val}
function pop(boxId,t,up){const b=$(boxId).getBoundingClientRect(),d=document.createElement('div');d.className='pop '+(up?'up':'dn');d.textContent=t;d.style.left=(b.left+b.width/2)+'px';d.style.top=(b.bottom+4)+'px';document.body.appendChild(d);setTimeout(()=>d.remove(),1500)}
function hintFade(on){clearTimeout(hintFade.t);const h=$('hint');h.style.opacity=1;if(on)hintFade.t=setTimeout(()=>h.style.opacity=0,5000)}
let noteT;function note(m){const n=$('note');n.textContent=m;n.classList.add('on');clearTimeout(noteT);noteT=setTimeout(()=>n.classList.remove('on'),2600)}

// latar: hanya lantai polos, semua benda berasal dari file GLB (public/components/models)
const HH=6.4;box(70,.3,70,M(0xe6f2ea,.9),0,-.15,6);

// 1 MESIN ARCADE: cek saldo, stok, dan titipan warga
const row=new THREE.Group();row.scale.setScalar(.72);row.position.set(0,0,-2.5);sc.add(row);
const pm=new THREE.Group();pm.position.set(-10,0,0);row.add(pm);
KIOS.pasang(pm,'arcade-machine',{s:5.5}).siap.then(tagUlang);
const pmS=screen(1.84,1.04,0,2.28,.64,pm,0,768);pmS.rotation.x=-.45;
const NAMA=['Bu Sri','Bu Rina','Bu Wati','Bu Dewi','Pak RT','Bu Lastri','Bu Tini','Bu Yuli'];
function ambilTitipan(){if(S.busy)return;const r=Math.random(),j=r<.4?'Plastik':r<.8?'Kertas':'Logam',kg=.5+Math.floor(Math.random()*11)*.25,who=NAMA[Math.floor(Math.random()*NAMA.length)];
  S.stok[j]+=kg;S.m.scan='+'+fmt(kg)+' kg '+j+' dari '+who;note(who+' menitip '+fmt(kg)+' kg '+j+'. Masuk stok Ibu!');redraw()}
pmS.paint((g,W,H,B)=>{bg(g,W,H);tx(g,'Saldo tersedia',20,40,26,'#9fd9b8','left','700');tx(g,rp(avail()),20,100,56);
  tx(g,'Stok Ibu',20,146,22,'#9fd9b8','left','700');tx(g,'Plastik '+fmt(S.stok.Plastik)+' · Kertas '+fmt(S.stok.Kertas)+' · Logam '+fmt(S.stok.Logam)+' kg',20,176,22,'#f3c64f','left','700');
  B(20,H-130,W-40,60,'Ambil titipan warga',S.busy?null:ambilTitipan,'g');
  tx(g,S.m.scan||(S.riw[0]?'Terakhir '+S.riw[0].k+' · '+rp(Math.abs(S.riw[0].v)):'Belum ada transaksi'),20,H-26,20,'#cfe9da','left','700')});
tag(pm,'scan');
function bagTick(){}

// 2 MESIN TIKET: catat setoran
const tm=new THREE.Group();tm.position.set(2.4,0,0);row.add(tm);
KIOS.pasang(tm,'ticket-machine',{s:6.5,putar:'rotate-y',kec:1.8}).siap.then(tagUlang);
const tmS=screen(1.9,1.5,0,3.2,1.0,tm);tmS.scale.setScalar(.8);
tag(tm,'timbang');let wShow=0;
tmS.paint((g,W,H,B)=>{bg(g,W,H);tx(g,'Transaksi baru',24,42,24,'#9fd9b8','left','600');tx(g,USER_NO+' / '+USER_NAME,W-24,42,24,'#fff','right');if(S.m.tm)tx(g,S.m.tm,24,76,19,'#f3c64f','left','600');tx(g,fmt(wShow)+' kg',24,146,62);
 {const L=S.cart,rh=34,vt=170,vb=H-120,vh=vb-vt,ov=L.length*rh>vh,mx=Math.max(0,L.length*rh-vh);S.tmMax=mx;S.tmOff=Math.max(0,Math.min(mx,S.tmOff||0));const xr=ov?W-100:W-24;
  if(L.length)tx(g,L.length+' baris',W-24,146,22,'#9fd9b8','right','600');
  if(!L.length){tx(g,'Keranjang kosong.',24,206,24,'#9fd9b8','left','700');tx(g,'Pilih sampah di rak katalog.',24,238,22,'#9fd9b8','left','600')}
  else{g.save();g.beginPath();g.rect(0,vt,W,vh);g.clip();L.forEach((r,i)=>{const y=vt+26+i*rh-S.tmOff;if(y<vt-rh||y>vb+rh)return;tx(g,r.j+' '+fmt(r.kg)+' kg',24,y,24,'#eef5f0','left','600');tx(g,rp(r.kg*J[r.j].h),xr,y,24,'#eef5f0','right','600')});g.restore();
   if(ov){B(W-88,vt,60,56,'▲',S.tmOff>0?()=>{S.tmOff-=rh*2;redraw()}:null,'n');B(W-88,vb-56,60,56,'▼',S.tmOff<mx?()=>{S.tmOff+=rh*2;redraw()}:null,'n');
    const th=Math.max(24,vh*vh/(L.length*rh));g.fillStyle='#ffffff22';g.fillRect(W-16,vt,8,vh);g.fillStyle='#9fd9b8';g.fillRect(W-16,vt+(vh-th)*(S.tmOff/mx),8,th)}}}
 tx(g,'Total '+rp(S.cart.reduce((a,r)=>a+r.kg*J[r.j].h,0)),24,H-96,34,'#f3c64f');
 B(24,H-70,270,54,'Catat & timbang',S.busy||!S.cart.length?null:doSetor,'g');B(308,H-70,180,54,'Kosongkan',S.cart.length&&!S.busy?()=>{S.cart=[];redraw()}:null,'n')});

// 3 MESIN VENDING: daftar harga dan keranjang
const rk=new THREE.Group();rk.position.set(-3.6,0,0);rk.scale.setScalar(.8);row.add(rk);
KIOS.pasang(rk,'vending-machine',{s:6.5}).siap.then(tagUlang);
const kS=screen(2.2,1.85,-.23,3.09,1.72,rk);kS.scale.setScalar(.92);tag(rk,'rak');
kS.paint((g,W,H,B)=>{bg(g,W,H);tx(g,'Harga sampah · 21 Nov 2026',24,40,22,'#9fd9b8','left','600');Object.keys(J).forEach((k,i)=>B(24+i*160,54,148,56,k,()=>{S.sel=k;redraw()},k===S.sel?'on':'n'));
 const st=S.stok[S.sel],mx=Math.max(.25,Math.min(20,st));if(S.kg>mx)S.kg=mx;
 if(S.m.rak)tx(g,S.m.rak,24,138,20,'#f3c64f','left','600');else if(st<=0)tx(g,'Ambil sampah di titik kumpul dulu',24,138,20,'#ff8a7a','left','700');
 tx(g,rp(J[S.sel].h)+'/kg',24,190,50);tx(g,'Stok: '+fmt(st)+' kg',24,226,26,st>0?'#8ef0be':'#ff8a7a','left','800');tx(g,'Nilai '+rp(S.kg*J[S.sel].h),W-24,226,26,'#f3c64f','right','800');
 B(24,244,76,60,'−',()=>{S.kg=Math.max(.25,S.kg-.25);redraw()});tx(g,fmt(S.kg)+' kg',W/2,288,40,'#fff','center');B(412,244,76,60,'+',()=>{S.kg=Math.min(mx,S.kg+.25);redraw()});
 const ok=st>=S.kg-1e-9&&st>0;B(24,H-84,464,64,ok?'+ Masukkan keranjang':'Stok kosong',ok?()=>{S.stok[S.sel]-=S.kg;S.cart.push({j:S.sel,kg:S.kg});S.tmOff=1e9;S.m.rak=S.sel+' '+fmt(S.kg)+' kg masuk keranjang';S.m.tm='';S.kg=Math.min(S.kg,Math.max(.25,S.stok[S.sel]));redraw()}:null,'g')});

// 6 CAPIT
const cp=new THREE.Group();cp.position.set(8.6,0,0);row.add(cp);
{const kc=new THREE.Group();kc.position.y=-.08;cp.add(kc);KIOS.pasang(kc,'claw-machine',{s:5.5,tanpaCapit:true,putar:'rotate-y',kec:1.2}).siap.then(tagUlang)}


const cpS=screen(3.3,2.0,-.5,1.0,2.15,cp,0,800);cpS.rotation.x=-.5;cpS.scale.setScalar(.85);
const cpL=screen(2.6,.5,0,3.95,.9,cp);cpL.paint((g,W,H)=>{bg(g,W,H,'#e5594b');tx(g,'MESIN PENARIKAN',W/2,H*.66,44,'#fff','center')});
// isi mesin: koin emas dan ikat uang di lantai kaca
const goldM=M(0xf3c64f,.3,.25),bandM=M(0xf3c64f,.5),billM=[M(0x2f7d5b,.6),M(0xf6bdb0,.6),M(0x6fe0a2,.6)];
const tagK=o=>{o.traverse(q=>{q.userData.k='capit'});return o};
function cash(i){const g=new THREE.Group();box(.46,.14,.24,billM[(i||0)%3],0,0,0,g);box(.1,.16,.26,bandM,0,0,0,g);g.userData.h=.14;return tagK(g)}
const TOPY=2.7;let sd=7;const rnd=()=>(sd=(sd*16807)%2147483647)/2147483647;
const loot=[];[[-.9,-.4],[-.3,.4],[.35,-.45],[-.75,.55],[.1,-.05]].forEach((q,i)=>{const b=cash(i);b.position.set(q[0],1.5,q[1]);b.userData.sx=q[0];b.userData.sz=q[1];b.userData.i=i;cp.add(b);loot.push(b)});
// lubang antar dan nampan hadiah
box(.7,.02,.6,M(0x0b1511),1.05,1.46,.55,cp);
box(.76,.05,.6,M(0xd4cbb4,.5),1.4,.3,2.25,cp);box(.76,.2,.04,M(0xd4cbb4,.5),1.4,.4,2.55,cp);
// rel, jembatan, troli, kabel, kepala capit
[-1.2,1.2].forEach(x=>box(.08,.08,2.0,M(0x26332d,.4,.6),x,TOPY,0,cp));
const bridge=new THREE.Group();bridge.position.set(0,TOPY,0);cp.add(bridge);box(2.4,.09,.14,M(0x26332d,.4,.6),0,0,0,bridge);
const trol=new THREE.Group();bridge.add(trol);box(.4,.16,.3,M(0x3a4a42,.4,.6),0,-.04,0,trol);
const cable=cyl(.018,1,M(0x9aa3a8,.3,.9),0,-.5,0,trol,8);
const head=new THREE.Group();trol.add(head);cyl(.12,.16,M(0x5a666d,.3,.8),0,0,0,head);cyl(.07,.1,M(0xf3c64f,.4,.5),0,.12,0,head);
const fg=[];for(let i=0;i<3;i++){const pv=new THREE.Group(),ph=i*2.094;pv.position.set(Math.cos(ph)*.2,-.05,Math.sin(ph)*.2);pv.rotation.y=-ph;head.add(pv);
 box(.2,.04,.05,M(0x5a666d,.3,.8),-.09,.0,0,pv);box(.05,.36,.05,M(0xcfd5da,.3,.9),0,-.18,0,pv);const hk=box(.12,.045,.05,M(0xcfd5da,.3,.9),-.04,-.36,0,pv);hk.rotation.z=-.5;fg.push(pv)}
let H=.5,FA=.25;const setH=h=>{H=h;head.position.y=-h;cable.scale.y=h;cable.position.y=-h/2},setF=a=>{FA=a;fg.forEach(f=>f.rotation.z=a)};setH(.5);setF(.25);
// lampu kelap-kelip di atas kaca
const lamps=[];
let cpRun=false;function lampTick(){const t=performance.now()/180;lamps.forEach((m,i)=>m.color.set(cpRun?((Math.floor(t)+i)%2?0xf3c64f:0xff8a7a):0xf3c64f));
 const q=trayState(),bl=Math.floor(performance.now()/300)%2;trayLamp.material.color.set(q===2?(bl?0x6fe0a2:0x2f7d5b):q===1?0xff8a7a:0x555555);
 if(cur==='capit'||cur==='papan'){const ph=Math.floor(performance.now()/350);if(ph!==lampTick.ph){lampTick.ph=ph;cpS.render()}}}
let prize=null;
const trayState=()=>{if(!prize)return 0;const t=S.tarik.find(x=>x.id===prize.userData.id);return t&&t.st==='Disetujui'?2:1};
const traySign=screen(.7,.22,1.4,.75,2.3,cp,0,420);
traySign.paint((g,W,H)=>{const q=trayState();bg(g,W,H,q===2?'#2f7d5b':'#26332d');tx(g,q===2?'AMBIL UANG':q===1?'MENUNGGU':'NAMPAN UANG',W/2,H*.68,q===1?40:52,q===2?'#fff':'#f3c64f','center','900')});
const trayLamp=new THREE.Mesh(new THREE.SphereGeometry(.05,12,8),new THREE.MeshBasicMaterial({color:0x555555}));trayLamp.position.set(1.85,.65,2.2);cp.add(trayLamp);
const trayHit=new THREE.Mesh(new THREE.BoxGeometry(.95,.75,.9),new THREE.MeshBasicMaterial({transparent:true,opacity:0,depthWrite:false}));trayHit.position.set(1.4,.5,2.25);trayHit.userData.tray=1;cp.add(trayHit);
const bd=new THREE.Group();bd.position.set(4.4,0,.9);cp.add(bd);
const bS=screen(1.4,2.4,0,2.1,0,bd,0,512);
tag(cp,'capit');
cpS.paint((g,W,H,B)=>{bg(g,W,H,'#1b2a22');const ph=Math.floor(performance.now()/350)%2;
 for(let i=0;i<20;i++){const x=20+i*(W-40)/19;g.fillStyle=(i+ph)%2?'#f3c64f':'#ff8a7a';g.beginPath();g.arc(x,12,6,0,7);g.fill();g.beginPath();g.arc(x,H-12,6,0,7);g.fill()}
 tx(g,'PENARIKAN',24,66,46,'#f3c64f','left','900');tx(g,'Saldo tersedia '+rp(avail()),W-24,66,34,'#8ef0be','right','800');
 B(24,86,130,104,'−',()=>{
  if(S.nom>10000){
   S.nom-=10000;
  }else{
   S.nom=0;
  }
  redraw();
 });
 tx(g,rp(S.nom),W/2,160,62,'#fff','center','900');
 B(W-154,86,130,104,'+',()=>{
  const maxNom=Math.floor(avail()/10000)*10000;
  if(avail()<10000){
   S.m.cp='Saldo tersedia belum cukup untuk penarikan minimal Rp 10.000.';
   note('Saldo tersedia belum cukup. Setor sampah terlebih dahulu.');
   redraw();
   return;
  }
  if(S.nom+10000>maxNom){
   note('Jumlah sudah mencapai saldo tersedia ('+rp(maxNom)+').');
   return;
  }
  S.nom+=10000;
  redraw();
 });
 B(24,206,W-48,112,'AJUKAN PENARIKAN',S.busy?null:doCapit,'r');
 tx(g,S.m.cp||(avail()<10000?'Saldo tersedia belum cukup. Setor sampah terlebih dahulu.':'Pengajuan akan diperiksa sebelum diproses.'),W/2,364,26,avail()<10000&&!S.m.cp?'#ff8a7a':'#cfe9da','center','800')});
bS.paint((g,W,H,B)=>{bg(g,W,H,'#12201a');g.fillStyle='#f3c64f';g.fillRect(0,0,W,84);tx(g,'PENGAJUAN PENARIKAN',W/2,58,40,'#2b1f00','center','900');
 if(!S.tarik.length){tx(g,'Belum ada pengajuan',W/2,210,34,'#9fd9b8','center','800');tx(g,'Pilih Penarikan di mesin capit',W/2,256,24,'#cfe9da','center','600')}
 S.tarik.slice(0,3).forEach((t,i)=>{const y=104+i*252;g.fillStyle='#ffffff14';rr(g,14,y,W-28,236,22);g.fill();tx(g,t.id,34,y+52,36,'#fff');tx(g,rp(t.v),W-34,y+52,36,'#8ef0be','right');
  g.fillStyle=t.st==='Dicairkan'?'#6fe0a2':t.st==='Disetujui'?'#b9d7f2':t.st==='Ditolak'?'#ff8a7a':'#f3c64f';rr(g,34,y+72,190,42,21);g.fill();tx(g,t.st,129,y+102,25,'#1b211e','center','900');
  const MS={Menunggu:['Pengajuan diterima,','menunggu pemeriksaan pengurus'],Disetujui:['Pengajuan disetujui.','Silakan ambil uang dari nampan mesin.'],Dicairkan:['Penarikan selesai.','Dana masuk ke dompet tunai'],Ditolak:['Pengajuan ditolak.','Dana kembali ke saldo']}[t.st]||['',''];
  const mc=t.st==='Ditolak'?'#ff8a7a':t.st==='Dicairkan'?'#6fe0a2':'#eef5f0';tx(g,MS[0],34,y+158,28,mc,'left','800');tx(g,MS[1],34,y+196,28,mc,'left','800')});
 tx(g,S.m.bd||'',24,H-24,24,'#f3c64f','left','700')});

// 7 PINTU KIOS DEPAN: wall-door-rotate.glb dengan dua daun pintu yang berayun
const PS=5;const dr=new THREE.Group();dr.position.set(0,0,14.3);sc.add(dr);
const gapura=KIOS.pasang(dr,'wall-door-rotate',{s:PS});gapura.siap.then(tagUlang);let daunK=null,daunR=null,pintuP=0;
const pintuSet=p=>{pintuP=Math.max(0,Math.min(1,p));if(daunK){daunK.rotation.y=-pintuP*1.7;daunR.rotation.y=pintuP*1.7}};
gapura.siap.then(h=>{if(!h.model)return;daunK=h.model.getObjectByName('door-left');daunR=h.model.getObjectByName('door-right');pintuSet(pintuP)});
const dl=new THREE.PointLight(0xfff1cc,0,28);dl.position.set(0,3.5,10);sc.add(dl);
function mkSw(z,ry,k){const g=new THREE.Group();g.position.set(0,PS+.9,z);g.rotation.y=ry;dr.add(g);
  screen(4.8,1.5,0,0,0,g,0,1024).paint((gg,W,H,B)=>{bg(gg,W,H,'#2f7d5b');tx(gg,'BANK SAMPAH SAHABAT IBU',W/2,H*.3,52,'#fff','center');tx(gg,S.door?'Pintu terbuka':'Pintu tertutup',W/2,H*.5,30,S.door?'#6fe0a2':'#f3c64f','center','700');B(W/2-200,H*.6,400,H*.3,S.door?'Tutup pintu':'Buka pintu',()=>toggleDoor(),S.door?'r':'g')});tag(g,k)}
mkSw(.25,0,'luar');mkSw(-.25,Math.PI,'pintu');
tag(dr,'pintu');dr.traverse(o=>o.userData.dr=1);
let doorP=0;
async function toggleDoor(to){if(S.doorBusy)return;S.doorBusy=1;S.door=S.door?0:1;const a=doorP,b=S.door;$('doorBtn').classList.toggle('on',!!S.door);$('ds').textContent=S.door?'buka':'tutup';nav();redraw();
 await tw(p=>{doorP=a+(b-a)*p;pintuSet(doorP);dl.intensity=doorP*1.3},2200);S.doorBusy=0;
 if(S.door){$('hint').textContent='Seret layar untuk melihat sekeliling. Gunakan W/S atau joystick untuk berjalan, roda mouse atau cubit untuk zoom, dan pilih alat untuk mendekat.';hintFade(1);moveTo(to||(cur==='luar'?'home':cur))}else if(cur==='luar'){$('hint').textContent='Kios masih tertutup. Pilih pintu atau panel di sampingnya untuk membuka.';hintFade(0)}else{$('hint').textContent='Pintu kios tertutup. Pilih tombol Pintu atau panel untuk membukanya kembali.';hintFade(1)}}

// animasi
const ease=t=>t<.5?2*t*t:1-Math.pow(-2*t+2,2)/2;
const tw=(f,ms)=>new Promise(r=>{const t0=performance.now();(function s(){const p=Math.min(1,(performance.now()-t0)/ms);f(ease(p));p<1?requestAnimationFrame(s):r()})()});
const wait=ms=>new Promise(r=>setTimeout(r,ms));
async function dropItem(j,k){const m=j==='Plastik'?new THREE.Mesh(new THREE.CylinderGeometry(.22,.22,.8,20),M(J[j].c,.3)):j==='Kertas'?new THREE.Mesh(new THREE.BoxGeometry(.9,.4,.7),M(J[j].c)):new THREE.Mesh(new THREE.CylinderGeometry(.28,.28,.6,20),M(J[j].c,.2,.9));m.castShadow=true;m.position.set(0,4.4,2.0);tm.add(m);
 await tw(p=>{m.position.y=4.4-p*3.6},550);await tw(p=>{m.position.y=.8+Math.sin(p*Math.PI)*.25},260);
 const w0=wShow;await tw(p=>{wShow=w0+k*p;tmS.render()},700);await wait(250);tm.remove(m)}
async function doSetor(){if(S.busy||!S.cart.length)return;S.busy=true;S.m.tm='';wShow=0;redraw();moveTo('timbang');await wait(700);
 let tot=0;for(const r of S.cart){await dropItem(r.j,r.kg);tot+=r.kg*J[r.j].h}
 S.saldo+=tot;if(S.nom<10000&&avail()>=10000)S.nom=10000;const k='SET-'+String(S.n++).padStart(4,'0'),t='21 Nov';S.riw.unshift({k,t,v:tot,d:S.cart.map(r=>r.j+' '+fmt(r.kg)+' kg').join(', ')});S.cart=[];wShow=0;S.m.tm=k+' sudah dicatat';S.busy=false;redraw();
 S.m.tm=k+' tersimpan. Saldo bertambah '+rp(tot);redraw();note(k+' tersimpan. Saldo bertambah '+rp(tot)+'.')}
const APPROVE=.6;
async function doCapit(){if(S.busy)return;
 if(avail()<10000){S.m.cp='Saldo belum cukup. Setor sampah dulu, Bu.';note('Saldo belum cukup untuk menarik uang.');redraw();return}
 if(S.nom<=0||S.nom>avail()){S.m.cp='Pilih nominal dulu dengan tombol + atau −';redraw();return}
 if(prize||S.tarik.some(t=>t.st==='Menunggu'||t.st==='Disetujui')){S.m.cp='Silakan ambil uang dari nampan dulu.';note('Pilih uang di nampan untuk mengambilnya.');redraw();return}
 S.busy=true;S.tahan+=S.nom;const id='TRK-'+String(S.tn++).padStart(4,'0'),v=S.nom,tr={id,v,st:'Menunggu'};S.tarik.unshift(tr);S.m.cp='Capit mengambil uang '+id+'...';S.m.bd='Capit sedang bekerja...';S.nom=Math.min(S.nom,Math.floor(avail()/10000)*10000);redraw();cpRun=true;
 const t=loot.splice(Math.floor(Math.random()*loot.length),1)[0],ex=t.position.x,ez=t.position.z,ty=t.position.y,x0=trol.position.x,z0=bridge.position.z,h0=H,hd=TOPY-(t.position.y+.4);
 await tw(p=>setF(FA+(.6-FA)*p),350);
 await tw(p=>{trol.position.x=x0+(ex-x0)*p;bridge.position.z=z0+(ez-z0)*p},1100);
 await tw(p=>setH(h0+(hd-h0)*p),900);
 await tw(p=>setF(.6-.64*p),550);await wait(150);
 cp.remove(t);head.add(t);t.position.set(0,-.36,0);t.rotation.set(0,0,0);
 await tw(p=>setH(hd+(.7-hd)*p),900);
 // capit sudah menjepit uang: tunggu keputusan Admin (acak), hasilnya menentukan capit berhasil atau gagal
 S.m.cp='Pengajuan sudah masuk. Menunggu pemeriksaan pengurus...';S.m.bd='Menunggu pemeriksaan pengurus...';redraw();
 await tw(p=>{t.rotation.z=Math.sin(p*Math.PI*8)*.07},2800);t.rotation.z=0;
 const ok=Math.random()<APPROVE;
 if(!ok){
  tr.st='Ditolak';S.m.bd='Pengurus menolak '+id;S.m.cp='Pengajuan ditolak. Dana kembali ke saldo.';redraw();
  const x1=ex+(1.05-ex)*.4,z1=ez+(.55-ez)*.4;
  await tw(p=>{trol.position.x=ex+(x1-ex)*p;bridge.position.z=ez+(z1-ez)*p;t.rotation.z=Math.sin(p*Math.PI*3)*.09},800);
  await tw(p=>setF(-.04+.64*p),300);
  head.remove(t);cp.add(t);t.rotation.set(0,0,0);t.position.set(x1,2.76,z1);
  await tw(p=>{t.position.y=2.76+(ty-2.76)*p*p;t.rotation.z=p*.5},700);t.rotation.z=0;t.position.y=ty;loot.push(t);
  await tw(p=>{trol.position.x=x1*(1-p);bridge.position.z=z1*(1-p);setH(.7+(.5-.7)*p);setF(.6+(.25-.6)*p)},1100);
  S.tahan-=v;S.nom=Math.min(Math.max(S.nom,10000),Math.floor(avail()/10000)*10000);cpRun=false;S.busy=false;S.m.cp='Pengajuan ditolak. Dana kembali ke saldo tersedia.';S.m.bd=id+' ditolak. Dana kembali ke saldo.';note('Pengajuan ditolak. Dana kembali ke saldo tersedia.');redraw();return}
 tr.st='Disetujui';S.m.bd='Pengurus menyetujui '+id;note('Pengajuan '+id+' disetujui. Uang tersedia di nampan.');redraw();
 await tw(p=>{trol.position.x=ex+(1.05-ex)*p;bridge.position.z=ez+(.55-ez)*p;t.rotation.z=Math.sin(p*Math.PI*3)*.09*(1-p)},1300);
 await tw(p=>setF(-.04+.64*p),350);
 head.remove(t);cp.add(t);t.rotation.set(0,0,0);t.position.set(1.05,TOPY-.7-.36,.55);
 await tw(p=>{t.position.y=2.76-1.6*p*p},650);cp.remove(t);
 if(prize)cp.remove(prize);prize=cash(t.userData.i);prize.userData.id=id;prize.traverse(q=>{q.userData.prize=1});prize.position.set(1.4,.5,1.75);cp.add(prize);
 await tw(p=>{prize.position.z=1.75+.5*p;prize.position.y=.5-.15*p},700);
 await Promise.all([tw(p=>{trol.position.x=1.05*(1-p);bridge.position.z=.55*(1-p);setH(.7+(.5-.7)*p);setF(.6+(.25-.6)*p)},1100),
  (async()=>{const n=cash(t.userData.i);n.position.set(t.userData.sx,1.4+.07,t.userData.sz);n.scale.setScalar(.01);n.userData.sx=t.userData.sx;n.userData.sz=t.userData.sz;n.userData.i=t.userData.i;cp.add(n);loot.push(n);await tw(p=>n.scale.setScalar(.01+.99*p),900)})()]);
 cpRun=false;S.busy=false;S.m.cp='Pengajuan disetujui. Silakan ambil uang dari nampan.';S.m.bd=id+' disetujui. Silakan ambil uang dari nampan.';redraw()}
async function takeCash(){if(!prize||S.taking)return;const pz=prize;S.taking=1;
 if(trayState()!==2){S.m.cp='Uang belum tersedia';note('Tunggu sampai pengajuan disetujui.');redraw();const x0=pz.position.x;await tw(p=>{pz.position.x=x0+Math.sin(p*34)*.05*(1-p)},500);pz.position.x=x0;S.taking=0;return}
 const t=S.tarik.find(x=>x.id===pz.userData.id),v=t.v,p0=pz.position.clone(),cs=[];
 for(let i=0;i<16;i++){const c=new THREE.Group();cyl(.11,.03,goldM,0,0,0,c,24);c.position.copy(p0);c.position.y+=.1;cp.add(c);cs.push({c,vx:(Math.random()-.5)*1.8,vy:1.8+Math.random()*1.6,vz:.5+Math.random()*1.6,r:Math.random()*10})}
 await tw(p=>{pz.position.set(p0.x,p0.y+p*1.7,p0.z+p*.8);pz.rotation.y=p*12.5;pz.rotation.x=p*3.2;pz.scale.setScalar(1+.7*Math.sin(p*Math.PI)*(1-p*.4)-p*.6);const tt=p*1.1;cs.forEach(o=>{o.c.position.set(p0.x+o.vx*tt,Math.max(.12,p0.y+.1+o.vy*tt-4.2*tt*tt),p0.z+o.vz*tt);o.c.rotation.set(o.r*p,0,o.r*p*.7);o.c.scale.setScalar(p>.75?1-(p-.75)*4:1)})},1100);
 cp.remove(pz);cs.forEach(o=>cp.remove(o.c));prize=null;S.saldo-=v;S.tahan-=v;t.st='Dicairkan';S.riw.unshift({k:t.id,t:'21 Nov',v:-v,d:'Penarikan tunai'});S.nom=Math.min(S.nom,Math.floor(avail()/10000)*10000);S.m.bd=t.id+' selesai. Dana masuk dompet tunai.';S.dompet+=v;S.m.cp='Rp '+rp(v)+' masuk ke dompet tunai.';note('Dana Rp '+rp(v)+' masuk ke dompet tunai.');S.taking=0;redraw()}

// kamera
const P={luar:{t:[0,3.2,14.3],r:20,th:0,ph:1.42},home:{t:[0,1.4,-2.5],r:15,th:0,ph:1.3},pintu:{t:[0,2.4,13.4],r:9,th:Math.PI,ph:1.4},scan:{t:[-7.2,1.7,-2.4],r:5.6,th:0,ph:1.25},rak:{t:[-2.6,1.7,-2.4],r:5.6,th:0,ph:1.3},timbang:{t:[1.7,1.7,-2.4],r:5.4,th:0,ph:1.3},capit:{t:[6.2,1.6,-2.5],r:6.5,th:-.1,ph:1.32},papan:{t:[9.3,1.5,-1.85],r:3.6,th:0,ph:1.45}};
const KEYS=[['home','Luar','#d9d2bf','#a79d84'],['scan','Cek saldo','#b9d7f2','#7ea6c8'],['rak','Harga','#e8c99a','#b8955f'],['timbang','Setoran','#c9ced3','#98a0a8'],['capit','Penarikan','#f6bdb0','#cc8b7d']];
const ORD=['home','scan','rak','timbang','capit'];
const NM={luar:'Luar kios',home:'Seluruh kios',pintu:'Pintu kios',scan:'Mesin arcade: cek saldo',rak:'Mesin vending: harga',timbang:'Mesin tiket: setoran',capit:'Mesin capit: penarikan',papan:'Layar pengajuan'};
const cl=o=>JSON.parse(JSON.stringify(o));let G=cl(P.luar),C=cl(P.luar),cur='luar';
$('keys').innerHTML=KEYS.map(n=>`<button data-k="${n[0]}" style="--c:${n[2]};--d:${n[3]}" onclick="moveTo('${n[0]}')">${n[1]}</button>`).join('');
function nav(){document.querySelectorAll('#keys button').forEach(b=>b.classList.toggle('on',b.dataset.k===cur));$('loc').textContent=NM[cur]||'';$('ds2').textContent=S.door?'Pintu terbuka':'Pintu tertutup';document.querySelector('.home').classList.toggle('on',cur==='luar');$('pad').style.display=cur==='luar'?'none':'flex'}
function step(d){let i=ORD.indexOf(cur);i=i<0?0:(i+d+ORD.length)%ORD.length;moveTo(ORD[i])}
async function goStart(){if(cur==='luar')return;if(!S.door)await toggleDoor('luar');else moveTo('luar');await wait(2600);if(S.door&&cur==='luar')toggleDoor()}
function moveTo(k){if(k==='pintu'&&cur==='luar')k='luar';if(cur==='luar'&&k!=='luar'&&!S.door){toggleDoor(k);return}cur=k;G=cl(P[k]);nav()}
let drag=null;const pts=new Map(),clampR=r=>Math.max(1.2,Math.min(22,r));let pinch=0;
R.domElement.addEventListener('pointerdown',e=>{drag={x:e.clientX,y:e.clientY,m:false};pts.set(e.pointerId,{x:e.clientX,y:e.clientY});if(pts.size===2){const[a,b]=[...pts.values()];pinch=Math.hypot(a.x-b.x,a.y-b.y);drag.m=true}});
R.domElement.addEventListener('wheel',e=>{if(cur==='luar')return;e.preventDefault();if(cur==='timbang'&&S.tmMax>0){ray.setFromCamera(new THREE.Vector2(e.clientX/innerWidth*2-1,-(e.clientY/innerHeight)*2+1),cam);if(ray.intersectObject(tmS).length){S.tmOff=Math.max(0,Math.min(S.tmMax,(S.tmOff||0)+e.deltaY*.5));redraw();return}}G.r=clampR(G.r*Math.exp(e.deltaY*.0015))},{passive:false});
const kd=new Set(),hold={f:0,b:0,l:0,r:0,zi:0,zo:0},joyV={x:0,y:0};
{const J=$('joy'),K=$('knob');let pid=null;const upd=e=>{const b=J.getBoundingClientRect(),R0=b.width/2-10;let dx=e.clientX-(b.left+b.width/2),dy=e.clientY-(b.top+b.height/2);const d=Math.hypot(dx,dy);if(d>R0){dx*=R0/d;dy*=R0/d}K.style.transform='translate('+dx+'px,'+dy+'px)';const dz=Math.hypot(dx,dy)/R0;joyV.x=dz<.12?0:dx/R0;joyV.y=dz<.12?0:dy/R0};
 const end=()=>{pid=null;joyV.x=joyV.y=0;K.style.transform='';J.classList.remove('on')};
 J.addEventListener('pointerdown',e=>{e.preventDefault();pid=e.pointerId;J.setPointerCapture(pid);J.classList.add('on');upd(e)});
 J.addEventListener('pointermove',e=>{if(e.pointerId===pid)upd(e)});['pointerup','pointercancel','lostpointercapture'].forEach(t=>J.addEventListener(t,e=>{if(e.pointerId===pid||t==='lostpointercapture')end()}))}
addEventListener('keydown',e=>{if(e.ctrlKey||e.metaKey||e.altKey)return;const k=e.key.toLowerCase();if('wasd'.includes(k)&&k.length===1||k.startsWith('arrow')||k==='+'||k==='='||k==='-'){kd.add(k);if(k.startsWith('arrow'))e.preventDefault()}});
addEventListener('keyup',e=>kd.delete(e.key.toLowerCase()));addEventListener('blur',()=>{kd.clear();for(const k in hold)hold[k]=0});
document.querySelectorAll('#pad button').forEach(b=>{const k=b.dataset.h,on=v=>e=>{e.preventDefault();hold[k]=v;b.classList.toggle('h',!!v)};b.addEventListener('pointerdown',on(1));['pointerup','pointerleave','pointercancel'].forEach(t=>b.addEventListener(t,on(0)))});
addEventListener('pointermove',e=>{if(pts.has(e.pointerId))pts.set(e.pointerId,{x:e.clientX,y:e.clientY});if(pts.size>=2){const[a,b]=[...pts.values()],d=Math.hypot(a.x-b.x,a.y-b.y);if(pinch&&d>0&&cur!=='luar')G.r=clampR(G.r*pinch/d);pinch=d;return}if(!drag)return;if(Math.abs(e.clientX-drag.x)+Math.abs(e.clientY-drag.y)>4){drag.m=true;$('remote').classList.add('dim')}G.th-=(e.clientX-drag.x)*.006;G.ph=Math.max(.7,Math.min(1.6,G.ph-(e.clientY-drag.y)*.004));drag.x=e.clientX;drag.y=e.clientY});
const ray=new THREE.Raycaster();
addEventListener('pointercancel',e=>{pts.delete(e.pointerId);if(pts.size<2)pinch=0});
addEventListener('pointerup',e=>{pts.delete(e.pointerId);if(pts.size<2)pinch=0;$('remote').classList.remove('dim');if(drag&&!drag.m&&e.target===R.domElement){ray.setFromCamera(new THREE.Vector2(e.clientX/innerWidth*2-1,-(e.clientY/innerHeight)*2+1),cam);
 const hs=ray.intersectObjects(hit,true).filter(x=>{for(let q=x.object;q;q=q.parent)if(q.visible===false)return false;return true});if(hs[0])act(hs[0])}drag=null});
function act(h){const o=h.object,k=o.userData.k;
 if(o.userData.j){S.sel=o.userData.j;redraw()}
 if(cur==='capit'&&(o.userData.prize||o.userData.tray))return takeCash();
 const inBoard=cur==='papan'&&o===bS;
 if(o.hot&&(cur===k||inBoard)){const px=h.uv.x*o.W,py=(1-h.uv.y)*o.H,b=o.hot.find(b=>px>=b.x&&px<=b.x+b.w&&py>=b.y&&py<=b.y+b.h);if(b)b.cb();else if(o===bS&&cur==='capit')moveTo('papan')}
 else if(o.userData.dr&&(cur==='pintu'||cur==='luar'))toggleDoor();else moveTo(k)}
function size(){R.setSize(innerWidth,innerHeight);cam.aspect=innerWidth/innerHeight;cam.updateProjectionMatrix();nav()}addEventListener('resize',size);
function walk(dt){if(cur==='luar'||S.doorBusy)return;const K=k=>kd.has(k),f=(K('w')||K('arrowup')||hold.f?1:0)-(K('s')||K('arrowdown')||hold.b?1:0)-joyV.y,sd=(K('d')||K('arrowright')||hold.r?1:0)-(K('a')||K('arrowleft')||hold.l?1:0)+joyV.x,z=(K('+')||K('=')||hold.zi?1:0)-(K('-')||hold.zo?1:0);
 if(f||sd){const sp=5.5*dt,fx=-Math.sin(G.th),fz=-Math.cos(G.th),rx=Math.cos(G.th),rz=-Math.sin(G.th);G.t[0]+=(fx*f+rx*sd)*sp;G.t[2]+=(fz*f+rz*sd)*sp;
  const asp=innerWidth/innerHeight,mu=asp<1?Math.min(1.6,1.3/asp):1,r=G.r*mu,kk=Math.sin(G.ph),px=G.t[0]+r*kk*Math.sin(G.th),pz=G.t[2]+r*kk*Math.cos(G.th);
  if(px>10)G.t[0]-=px-10;if(px<-10)G.t[0]-=px+10;if(pz>13.3)G.t[2]-=pz-13.3;if(pz<-4.1)G.t[2]-=pz+4.1}
 if(z)G.r=clampR(G.r*Math.exp(-z*dt*1.1))}
let lastT=performance.now();
function loop(){requestAnimationFrame(loop);const nowT=performance.now();walk(Math.min(.05,(nowT-lastT)/1e3));lastT=nowT;['th','ph','r'].forEach(k=>C[k]+=(G[k]-C[k])*.07);for(let i=0;i<3;i++)C.t[i]+=(G.t[i]-C.t[i])*.07;
 const asp=innerWidth/innerHeight,mu=asp<1?Math.min(1.6,1.3/asp):1;if(cur!=='luar'){const c=Math.sin(G.ph)*Math.cos(G.th);if(c>.05)G.r=Math.min(G.r,(13.3-G.t[2])/c/mu)}const r=C.r*mu;cam.position.set(C.t[0]+r*Math.sin(C.ph)*Math.sin(C.th),C.t[1]+r*Math.cos(C.ph),C.t[2]+r*Math.sin(C.ph)*Math.cos(C.th));if(cur!=='luar'){cam.position.x=Math.max(-10,Math.min(10,cam.position.x));cam.position.y=Math.max(.5,Math.min(HH-.4,cam.position.y));cam.position.z=Math.max(-4,Math.min(13.3,cam.position.z))}cam.lookAt(C.t[0],C.t[1],C.t[2]);
 lampTick();bagTick();R.render(sc,cam)}
size();redraw();nav();loop();
</script></body></html>
