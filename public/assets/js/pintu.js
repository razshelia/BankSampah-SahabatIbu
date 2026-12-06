// PINTU MASUK KIOS: wall-door-rotate.glb dengan dua daun pintu yang berayun keluar.
// Gapura memudar saat kamera mendekat agar isi kios tetap terlihat.
const PS=5;
const dr=new THREE.Group();dr.position.set(0,0,14.3);sc.add(dr);
const gapura=KIOS.pasang(dr,'wall-door-rotate',{s:PS});
let daunK=null,daunR=null,pintuP=0;
const pintuSet=p=>{pintuP=Math.max(0,Math.min(1,p));if(daunK){daunK.rotation.y=-pintuP*1.7;daunR.rotation.y=pintuP*1.7}};
gapura.siap.then(h=>{if(!h.model)return;daunK=h.model.getObjectByName('door-left');daunR=h.model.getObjectByName('door-right');pintuSet(pintuP)});
const dl=new THREE.PointLight(0xfff1cc,0,28);dl.position.set(0,3.5,10);sc.add(dl);
// papan di atas pintu (hanya layar, bukan model)
const dsign=screen(4.8,1.5,0,PS+.9,.2,dr,0,1024);
dsign.paint((g,W,H,B)=>{bg(g,W,H,'#2f7d5b');tx(g,'BANK SAMPAH SAHABAT IBU',W/2,H*.3,52,'#fff','center');tx(g,S.door?'Pintu terbuka':'Pintu tertutup',W/2,H*.5,30,S.door?'#6fe0a2':'#f3c64f','center','700');B(W/2-200,H*.6,400,H*.3,'Masuk kios',()=>goSec('scan'),'g')});
const sw=dsign;
tag(dr,'luar');
[[pm,'scan'],[tm,'timbang'],[rk,'rak'],[cp,'capit']].forEach(a=>tag(a[0],a[1]));
// dipanggil sebelum setiap render: memudarkan gapura dan memutar bagian mesin yang berputar
let kiosT0=performance.now(),kiosTl=0;
function kiosFrame(){const t=(performance.now()-kiosT0)/1e3,dt=Math.min(.1,t-kiosTl);kiosTl=t;
 KIOS.pudar(dr,(cam.position.z-19)/7);KIOS.perbaruiAtap(cam);KIOS.detak(t,dt,null,null)}
