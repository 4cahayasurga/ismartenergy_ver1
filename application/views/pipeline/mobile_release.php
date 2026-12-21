<div class="content-wrapper">
<section class="content-header"><h1>Aplikasi Android</h1></section>
<section class="content"><div class="row">
<div class="col-md-5"><div class="box box-primary"><div class="box-body" style="padding:24px">
<img width="68" height="68" style="border-radius:16px" src="<?= base_url('assets/images/ismart-android.png') ?>" alt="">
<h3>iSmartEnergy Android</h3>
<?php if($release): ?>
<p><b>Versi <?= html_escape($release['version']) ?></b> · Kode <?= (int)$release['code'] ?> · <?= number_format($release['bytes']/1048576,1,',','.') ?> MB</p>
<p>Diterbitkan oleh <?= html_escape($release['by']) ?> pada <?= date('d/m/Y H:i',strtotime($release['date'])) ?></p>
<a class="btn btn-primary" href="<?= site_url('Mobile_app/download') ?>">Unduh APK aktif</a>
<p style="margin-top:15px;overflow-wrap:anywhere">SHA-256<br><code><?= html_escape($release['sha256']) ?></code></p>
<?php else: ?>Belum ada rilis.<?php endif; ?>
</div></div></div>
<div class="col-md-7"><div class="box box-primary"><div class="box-body" style="padding:24px">
<h3>Terbitkan pembaruan</h3>
<p>Pilih APK rilis ARM64 bertanda tangan resmi dengan kode versi lebih tinggi. Maksimal 150 MB. Setelah lolos pemeriksaan, versi baru langsung tersedia di halaman login.</p>
<form id="apk-release" method="post" action="<?= site_url('Mobile_app/upload') ?>" enctype="multipart/form-data">
<input type="hidden" name="<?= html_escape($this->security->get_csrf_token_name()) ?>" value="<?= html_escape($this->security->get_csrf_hash()) ?>">
<label for="apk-file">Berkas APK</label><input id="apk-file" type="file" accept=".apk,application/vnd.android.package-archive" required>
<progress id="apk-progress" max="100" value="0" style="width:100%;margin:20px 0 8px"></progress>
<p role="status" id="apk-msg"></p><button class="btn btn-primary">Unggah dan terbitkan</button>
</form></div></div></div></div></section></div>
<script>
(function(){
 const f=document.getElementById('apk-release'),m=document.getElementById('apk-msg'),p=document.getElementById('apk-progress'),btn=f.querySelector('button');
 f.addEventListener('submit',async function(e){
 e.preventDefault();
 const file=document.getElementById('apk-file').files[0];
 if(!file||!file.size||file.size>157286400||!file.name.toLowerCase().endsWith('.apk')){m.textContent='Pilih APK maksimal 150 MB.';return;}
 if(!confirm('Terbitkan '+file.name+' untuk semua pengguna setelah verifikasi?'))return;
 btn.disabled=true;p.value=0;
 try{
 const key=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
 for(let i=0;i<file.size;i+=1048576){
 const data=new FormData(f),part=file.slice(i,i+1048576);
 data.set('key',key);data.set('total',file.size);data.set('offset',i);data.set('part',part,'part.bin');
 m.textContent=i+part.size===file.size?'Memeriksa tanda tangan dan versi…':'Mengunggah '+Math.round(p.value)+'%';
 const res=await fetch(f.action,{method:'POST',body:data,credentials:'same-origin'});
 if(!res.ok||!res.headers.get('content-type')?.includes('application/json'))throw Error('Unggah terhenti. Periksa koneksi dan sesi login.');
 const result=await res.json();
 if(!result.ok)throw Error(result.message);
 p.value=(i+part.size)*100/file.size;
 if(result.done){location.reload();return;}
 }
 }catch(err){m.textContent=err.message;btn.disabled=false;}
 });
})();
</script>
