const{$,toast,confirm,iso,sheet,esc}=UI;let ev;
/* Kelola PIC (CRUD) — data di Firestore meta/pics */
function pics(){let ed=-1,busy=0;
  const o=sheet(`<div class="row"><div><h3 class="text-lg font-bold">Kelola PIC</h3><div class="mut">Dipakai di penjualan, pembelian &amp; pengeluaran</div></div><button class="ic" data-x aria-label="Tutup"><i data-lucide="x"></i></button></div>
   <div class="flex gap-2 my-3"><input id="np" class="inp flex-1" maxlength="40" placeholder="Nama PIC baru"><button class="btn p" id="ad" type="button">+ Tambah</button></div>
   <div id="pl" class="flex flex-col gap-2"></div><div class="mut mt-3">Mengganti nama atau menghapus PIC tidak mengubah catatan transaksi lama.</div>`);
  const pl=o.querySelector('#pl'),np=o.querySelector('#np');
  const draw=()=>{pl.innerHTML=S.pics().map((n,i)=>ed===i
    ?`<div class="card row !p-3 gap-2"><input id="ei" class="inp flex-1" maxlength="40" value="${esc(n)}"><button class="btn p !min-h-[40px]" data-sv="${i}" type="button">Simpan</button><button class="btn !min-h-[40px]" data-cx type="button">Batal</button></div>`
    :`<div class="card row !p-3"><b class="truncate">${esc(n)}</b><div class="flex gap-1"><button class="ic" data-ed="${i}" aria-label="Ubah" type="button"><i data-lucide="pencil"></i></button><button class="ic text-error" data-dl="${i}" aria-label="Hapus" type="button"><i data-lucide="trash-2"></i></button></div></div>`).join('')
    ||'<div class="card mut text-center">Belum ada PIC</div>';const e=pl.querySelector('#ei');if(e){e.focus();e.select()}};
  const go=async(fn,ok)=>{if(busy)return;busy=1;try{await fn();toast(ok)}catch(e){toast('Gagal: '+((e&&e.message)||e))}busy=0;draw()};
  const add=()=>go(async()=>{const p=S.addPic(np.value);np.value='';await p},'✓ PIC ditambahkan');
  o.querySelector('#ad').onclick=add;np.onkeydown=e=>{if(e.key==='Enter')add()};
  pl.onclick=async e=>{const t=e.target.closest('button');if(!t)return;const d=t.dataset;
    if(d.ed!==undefined){ed=+d.ed;draw()}
    else if(d.cx!==undefined){ed=-1;draw()}
    else if(d.sv!==undefined){const i=+d.sv,v=pl.querySelector('#ei').value;ed=-1;go(()=>S.renamePic(i,v),'✓ PIC diperbarui')}
    else if(d.dl!==undefined){const i=+d.dl,n=S.pics()[i];if(await confirm('Hapus PIC?','"'+n+'" akan dihapus dari daftar PIC. Catatan transaksi lama tidak berubah.','Hapus',true))go(()=>S.delPic(i),'PIC dihapus')}};
  pl.onkeydown=e=>{if(e.key==='Enter'&&e.target.id==='ei')pl.querySelector('[data-sv]').click();if(e.key==='Escape'&&ed>=0){ed=-1;draw()}};
  draw()}
addEventListener('beforeinstallprompt',e=>{e.preventDefault();ev=e;$('#inst')&&($('#inst').hidden=false)});
S.init(()=>{
  const L=(h,ic,t,s)=>`<a class="card row" href="${h}"><div class="row !justify-start"><div class="ic bg-primary-fixed text-primary">${UI.ic(ic)}</div><div><b>${t}</b><div class="mut">${s}</div></div></div>›</a>`,u=S.user();
  $('#main').innerHTML=`<h2 class="text-xl font-bold">Menu</h2>
  ${L('penjualan.html','point_of_sale','Penjualan Baru','Catat penjualan &amp; kurangi stok')}${L('pembelian.html','add_shopping_cart','Pembelian Baru','Restock &amp; tambah stok')}${L('pengeluaran.html','payments','Pengeluaran','Biaya operasional &amp; non-stok')}${L('hutang.html','wallet','Hutang &amp; Modal','Catat pinjaman/modal &amp; cicilan')}${L('stok.html','inventory_2','Kelola Produk','Tambah, edit, sesuaikan stok')}<button class="card row" id="mp" type="button"><div class="row !justify-start"><div class="ic bg-primary-fixed text-primary">${UI.ic('groups')}</div><div class="text-left"><b>Kelola PIC</b><div class="mut">Tambah, ubah, hapus PIC</div></div></div>›</button>${L('laporan.html','analytics','Laporan','Ringkasan &amp; ekspor CSV')}
  <button class="btn p" id="inst" hidden>Pasang Aplikasi (PWA)</button><button class="btn" id="bk">Unduh Cadangan Data (JSON)</button><button class="btn text-error" id="lo">Keluar${u?' ('+UI.esc(u.email)+')':''}</button>
  <div class="mut text-center">Data langsung tersimpan di Firebase Firestore (perlu koneksi internet).</div>`;
  $('#mp').onclick=pics;$('#inst').onclick=()=>ev&&ev.prompt();
  $('#bk').onclick=()=>{const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([S.backup()],{type:'application/json'}));a.download='stok-backup-'+iso(Date.now())+'.json';a.click()};
  $('#lo').onclick=()=>S.logout()});
