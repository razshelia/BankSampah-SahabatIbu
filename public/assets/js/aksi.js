// animasi
const ease=t=>t<.5?2*t*t:1-Math.pow(-2*t+2,2)/2;
const tw=(f,ms)=>new Promise(r=>{const t0=performance.now();(function s(){const p=Math.min(1,(performance.now()-t0)/ms);f(ease(p));p<1?requestAnimationFrame(s):r()})()});
const wait=ms=>new Promise(r=>setTimeout(r,ms));
function popPile(j){const g=PILES[j];if(!g)return;tw(p=>{g.position.y=g.by+Math.sin(p*Math.PI)*.4},450)}
async function dropItem(j,k){const m=j==='Plastik'?new THREE.Mesh(new THREE.CylinderGeometry(.22,.22,.8,20),M(J[j].c,.3)):j==='Kertas'?new THREE.Mesh(new THREE.BoxGeometry(.9,.4,.7),M(J[j].c)):new THREE.Mesh(new THREE.CylinderGeometry(.28,.28,.6,20),M(J[j].c,.2,.9));m.castShadow=true;m.position.set(0,4.2,2.0);tm.add(m);
 await tw(p=>{m.position.y=4.2-p*3.4},500);await tw(p=>{m.position.y=.8+Math.sin(p*Math.PI)*.2},240);
 const w0=wShow;await tw(p=>{wShow=w0+k*p;tmS.render()},700);await wait(250);tm.remove(m)}
async function doSetor(){if(S.busy||!S.cart.length)return;S.busy=true;S.m.tm='';wShow=0;redraw();await wait(500);
 let tot=0;for(const r of S.cart){await dropItem(r.j,r.kg);tot+=r.kg*J[r.j].h}
 S.saldo+=tot;const k='SIM-'+String(S.n++).padStart(3,'0'),t='Pratinjau';S.riw.unshift({k,t,v:tot,d:S.cart.map(r=>r.j+' '+fmt(r.kg)+' kg').join(', ')});S.cart=[];wShow=0;S.m.tm='Simulasi selesai · tidak disimpan';S.busy=false;redraw();
 toast('Simulasi setoran selesai. Saldo demo berubah di halaman ini saja; data tidak dikirim atau disimpan.')}
async function doCapit(){if(S.busy)return;if(S.nom<=0||S.nom>avail()){S.m.cp='Jumlah harus lebih dari 0 dan sesuai saldo.';toast('Jumlah uang harus lebih dari 0 dan tidak melebihi saldo yang bisa diambil.');redraw();return}
 S.busy=true;S.tahan+=S.nom;const id='TRK-0'+(S.tn++),nm=S.nom;S.tarik.unshift({id,v:S.nom,st:'Menunggu'});S.tab='status';S.nom=Math.min(S.nom,Math.floor(avail()/10000)*10000);redraw();
 toast('Simulasi penarikan '+id+' sebesar '+rp(nm)+'. Tidak dikirim ke pengurus atau disimpan.');
 const e=envs[Math.floor(Math.random()*envs.length)];const ex=e.position.x,ey=e.position.y,ez=e.position.z,x0=claw.position.x,z0=claw.position.z;
 await tw(p=>{claw.position.x=x0+(ex-x0)*p;claw.position.z=z0+(ez-z0)*p},900);await tw(p=>{claw.position.y=CY-p*DY},700);
 await tw(p=>fg.forEach((f,i)=>{f.position.x=Math.cos(i*2.09)*(.22-.14*p);f.position.z=Math.sin(i*2.09)*(.22-.14*p)}),400);
 cp.remove(e);claw.add(e);e.position.set(0,-.55,0);
 await tw(p=>{claw.position.y=CY-DY+p*DY},700);await tw(p=>{claw.position.x=ex+(.85-ex)*p;claw.position.z=ez+(.55-ez)*p},900);
 claw.remove(e);cp.add(e);e.position.set(.85,CY-.55,.55);await tw(p=>{e.position.y=CY-.55-p*(CY-.55-1.58)},500);
 await tw(p=>fg.forEach((f,i)=>{f.position.x=Math.cos(i*2.09)*(.08+.14*p);f.position.z=Math.sin(i*2.09)*(.08+.14*p)}),300);
 await tw(p=>{claw.position.x=1.2*(1-p);claw.position.z=.2*(1-p)},600);e.position.set(ex,ey,ez);
 S.busy=false;S.m.cp='Simulasi '+id+' selesai · tidak dikirim';redraw()}
function aksi(t,a){if(a==='batal'){S.tahan-=t.v;t.st='Dibatalkan';toast('Simulasi pengajuan dibatalkan.')}else if(t.st==='Menunggu'){t.st='Disetujui';toast('Status simulasi '+t.id+' diubah lokal menjadi disetujui.')}else{S.saldo-=t.v;S.tahan-=t.v;t.st='Dicairkan';S.riw.unshift({k:t.id,t:'Pratinjau',v:-t.v,d:'Simulasi penarikan'});toast('Simulasi '+t.id+' selesai. Perubahan hanya ada di halaman ini.')}S.nom=Math.min(S.nom,Math.floor(avail()/10000)*10000);redraw()}

