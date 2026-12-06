// 1 MESIN ARCADE: cek saldo
const pm=new THREE.Group();pm.position.set(8.5,0,9.6);sc.add(pm);
KIOS.pasang(pm,'arcade-machine',{s:5.5});
const pmS=screen(1.84,1.04,0,2.28,.64,pm);pmS.rotation.x=-.45;
pmS.paint((g,W,H,B)=>{bg(g,W,H);tx(g,'Saldo demo tersedia',24,48,28,'#9fd9b8','left','700');tx(g,rp(avail()),24,124,66);tx(g,'Simulasi ditahan '+rp(S.tahan),24,164,26,'#f3c64f','left','700');
 B(24,H-92,280,70,'Pratinjau saldo',()=>{boost=70;S.m.scan='Data saldo simulasi';toast('Ini pratinjau saldo demo. Tidak ada data akun yang diubah.');redraw()},'n');tx(g,S.m.scan||'Data demo · NSB-0842',W-24,H-42,22,'#9fd9b8','right','700')});
lab(pm,0,4.75,0,'1','Cek saldo',2.5,'scan');ring(pm,2.1,'scan');

// 2 MESIN TIKET: catat setoran
const tm=new THREE.Group();tm.position.set(5.5,0,4.8);sc.add(tm);
KIOS.pasang(tm,'ticket-machine',{s:6.5,putar:'rotate-y',kec:1.8});
const tmS=screen(1.7,1.3,0,3.18,1.48,tm);tmS.scale.setScalar(.82);
tmS.paint((g,W,H,B)=>{bg(g,W,H);tx(g,'Pratinjau setoran',24,46,26,'#9fd9b8','left','700');tx(g,'DEMO',W-36,46,20,'#fff','right');
 tx(g,fmt(wShow)+' kg',24,142,82);if(S.m.tm)tx(g,S.m.tm,24,182,22,'#f3c64f','left','700');
 const tot=S.cart.reduce((a,r)=>a+r.kg*J[r.j].h,0);
 S.cart.slice(0,2).forEach((r,i)=>{const y=216+i*34;tx(g,r.j+' '+fmt(r.kg)+' kg',24,y,26,'#eef5f0','left','700');tx(g,rp(r.kg*J[r.j].h),W-24,y,26,'#eef5f0','right','700')});
 if(!S.cart.length){tx(g,'Keranjang masih kosong',24,226,28,'#eef5f0','left','700');tx(g,'Pilih sampah di Daftar Harga',24,262,24,'#9fd9b8','left','700')}
 if(S.cart.length>2)tx(g,'+'+(S.cart.length-2)+' baris lagi',24,284,22,'#9fd9b8','left','700');
 tx(g,'Estimasi '+rp(tot),24,H-96,34,'#f3c64f');
 if(S.cart.length){B(24,H-76,290,62,'Simulasikan setoran',S.busy?null:()=>doSetor(),'g');B(330,H-76,158,62,'Kosongkan',S.busy?null:()=>{S.cart=[];S.m.tm='';redraw()},'n')}else B(24,H-76,464,62,'Pilih sampah di layar harga →',()=>goSec('rak'),'y')});
lab(tm,0,5.2,0,'3','Setoran',2.4,'timbang');ring(tm,2,'timbang');

// 3 MESIN VENDING: daftar harga
const rk=new THREE.Group();rk.position.set(-2.1,0,7.8);sc.add(rk);
KIOS.pasang(rk,'vending-machine',{s:6.5});
const kS=screen(2.0,1.68,-.22,3.08,1.72,rk);kS.scale.setScalar(.9);
kS.paint((g,W,H,B)=>{bg(g,W,H);if(S.m.rak)tx(g,S.m.rak,32,34,20,'#f3c64f','left','700');else tx(g,'Harga sampah · data demo',32,34,20,'#9fd9b8','left','700');
 Object.keys(J).forEach((k,i)=>B(20+i*162,48,150,64,k,()=>{S.sel=k;redraw()},k===S.sel?'on':'n'));
 tx(g,rp(J[S.sel].h)+'/kg',20,172,58);tx(g,J[S.sel].d,20,204,20,'#cfe9da','left','700');
 B(20,216,92,66,'−',()=>{S.kg=Math.max(.25,S.kg-.25);redraw()});tx(g,fmt(S.kg)+' kg',W/2,266,46,'#fff','center');B(W-112,216,92,66,'+',()=>{S.kg=Math.min(20,S.kg+.25);redraw()});
 tx(g,'Nilai simulasi '+rp(S.kg*J[S.sel].h),32,326,30,'#f3c64f');B(24,346,W-48,70,'Simulasikan pilihan',()=>{S.cart.push({j:S.sel,kg:S.kg});S.m.rak=S.sel+' '+fmt(S.kg)+' kg · simulasi';S.m.tm='';toast('Pilihan hanya disimpan sementara di pratinjau lokal.');redraw()},'g')});
lab(rk,0,5.6,0,'2','Daftar Harga',3.0,'rak');ring(rk,2.4,'rak');

// 4 MESIN CAPIT: penarikan
const cp=new THREE.Group();cp.position.set(-4.2,0,-2.2);sc.add(cp);
KIOS.pasang(cp,'claw-machine',{s:5.5,tanpaCapit:true,putar:'rotate-y',kec:1.2});
const CY=2.7,DY=.55;
const goldM=M(0xf3c64f,.3,.25),bandM=M(0xf3c64f,.5),billM=[M(0x2f7d5b,.6),M(0xf6bdb0,.6),M(0x6fe0a2,.6)];
function cash(i){const g=new THREE.Group();box(.46,.14,.24,billM[i%billM.length],0,0,0,g);box(.1,.16,.26,bandM,0,0,0,g);return g}
const envs=[],billSpots=[[-.9,-.4],[-.3,.4],[.35,-.45],[-.75,.55],[.1,-.05]];
billSpots.forEach(([x,z],i)=>{const e=cash(i);e.position.set(x,1.5,z);e.rotation.y=i*.7;cp.add(e);envs.push(e)});
const claw=new THREE.Group();claw.position.set(0,CY,0);cp.add(claw);box(.3,.14,.3,M(0x26332d),0,0,0,claw);cyl(.035,.4,M(0x26332d),0,-.2,0,claw);
const fg=[];for(let i=0;i<3;i++)fg.push(box(.05,.3,.05,M(0x555,.3,.8),Math.cos(i*2.09)*.15,-.45,Math.sin(i*2.09)*.15,claw));
const cpS=screen(3.3,2.0,0,1.0,2.15,cp);cpS.rotation.x=-.5;cpS.scale.setScalar(.85);
cpS.paint((g,W,H,B)=>{bg(g,W,H);B(12,10,244,52,'Pratinjau penarikan',()=>{S.tab='ambil';redraw()},S.tab==='ambil'?'on':'n');B(W-252,10,228,52,'Status demo',()=>{S.tab='status';redraw()},S.tab==='status'?'on':'n');
if(S.tab==='ambil'){tx(g,'Saldo demo '+rp(avail()),W/2,102,28,'#f3c64f','center','700');
  B(12,116,92,76,'−',()=>{S.nom=Math.max(10000,S.nom-10000);redraw()});tx(g,rp(S.nom),W/2,170,54,'#fff','center');B(W-112,116,92,76,'+',()=>{S.nom=Math.min(Math.floor(avail()/10000)*10000,S.nom+10000);redraw()});
  B(24,204,W-48,70,'Simulasikan penarikan',S.busy?null:()=>doCapit(),'r');tx(g,S.m.cp||'Pratinjau saja · tidak dikirim.',W/2,298,21,'#9fd9b8','center','700')}
 else{if(!S.tarik.length){tx(g,'Belum ada simulasi.',W/2,130,30,'#9fd9b8','center','700');tx(g,'Pratinjau tidak membuat pengajuan nyata.',W/2,172,24,'#9fd9b8','center','700')}
  S.tarik.slice(0,2).forEach((t,i)=>{const y=70+i*116;g.fillStyle='#ffffff10';rr(g,10,y,492,108,16);g.fill();tx(g,t.id,26,y+34,28,'#fff');tx(g,rp(t.v),W-26,y+34,28,'#8ef0be','right');tx(g,t.st==='Dicairkan'?'Dicairkan':''+t.st,26,y+64,22,t.st==='Dicairkan'?'#6fe0a2':'#f3c64f','left','700');
   if(t.st==='Menunggu'){B(26,y+54,110,46,'Batal simulasi',()=>aksi(t,'batal'),'r');B(148,y+54,340,46,'Setujui simulasi',()=>aksi(t,'next'),'y')}
   if(t.st==='Disetujui')B(190,y+54,298,46,'Simulasikan pencairan',()=>aksi(t,'next'),'g')})}});
lab(cp,0,4.85,0,'4','Penarikan',3.2,'capit');ring(cp,2.7,'capit');
