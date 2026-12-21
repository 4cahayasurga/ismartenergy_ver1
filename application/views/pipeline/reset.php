<?php $display=$preview?$preview['rows']:$list; $chosen=array_fill_keys($selected,true); ?>
<style>
#pr-reset .pr-filters{display:flex;flex-wrap:wrap;gap:14px;align-items:end}
#pr-reset label{margin:0}#pr-reset .box-body{padding:20px}
#pr-reset .pr-list{max-height:52vh;overflow:auto}
#pr-reset th{position:sticky;top:0;background:#eaf1f7;z-index:1}
#pr-reset input[type=checkbox]{width:17px;height:17px;accent-color:#007987}
#pr-reset .pr-extra{background:#fff2cd;color:#733800}
#pr-reset .pr-count{display:inline-block;border-radius:8px;background:#edf5fa;padding:6px 10px;margin:3px}
#pr-reset .pr-footer{display:flex;gap:14px;align-items:center;flex-wrap:wrap;padding-top:14px}
</style>
<div class="content-wrapper" id="pr-reset"><section class="content-header"><h1><?= html_escape($judul) ?></h1></section>
<section class="content">
<?php if($msg=$this->session->flashdata('reset_result')): ?><div class="alert alert-success"><?= html_escape($msg) ?></div><?php endif; ?>
<?php if($error): ?><div class="alert alert-warning"><?= html_escape($error) ?></div><?php endif; ?>
<?php if(!$master && !$preview): ?>
<div class="box box-primary"><form class="box-body pr-filters" method="get" action="<?= $url ?>">
<label>Jenis transaksi<select class="form-control" name="kind"><option value="">Semua jenis</option>
<?php foreach($kinds as $key=>$spec): ?><option value="<?= $key ?>" <?= $kind===$key?'selected':'' ?>><?= $spec[0] ?></option><?php endforeach; ?></select></label>
<label>Dari tanggal<input class="form-control" type="date" name="from" value="<?= html_escape($from) ?>"></label>
<label>Sampai tanggal<input class="form-control" type="date" name="to" value="<?= html_escape($to) ?>"></label>
<label>Nomor atau ID<input class="form-control" name="q" value="<?= html_escape($search) ?>"></label>
<button class="btn btn-primary">Terapkan filter</button><a href="<?= $url ?>" class="btn btn-default">Hapus filter</a>
</form></div>
<?php endif; ?>
<div class="box box-primary"><div class="box-body">
<?php if($preview): ?>
<h3>Periksa sebelum menghapus</h3>
<div class="alert alert-warning">
<?= $master?'Hanya data yang belum terhubung yang akan dihapus.':'Seluruh rangkaian yang terhubung akan dihapus, termasuk dokumen, pembayaran dan invoice bersama. Baris kuning menunjukkan transaksi tambahan, termasuk yang mungkin di luar periode. Data master tetap tersimpan.' ?>
Riwayat audit tetap tersimpan. Penghapusan permanen.
</div>
<?php foreach($preview['counts'] as $table=>$count): ?><span class="pr-count"><?= html_escape($table) ?> <b><?= $count ?></b></span><?php endforeach; ?>
<p><?= count($preview['files']) ?> referensi file. File yang masih digunakan tetap disimpan.</p>
<?php elseif(!$master): ?>
<p><b><?= count($list) ?> transaksi</b> di seluruh area pipanisasi. Periode mengikuti tanggal transaksi masing-masing. Pilih baris untuk melihat dampak reset.</p>
<?php endif; ?>
<?php if($display): ?>
<form method="post" id="pr-form">
<?php $this->load->view('pipeline/billing_token',compact('pipeline_token')); ?>
<div class="pr-list"><table class="table"><thead><tr>
<?php if(!$preview): ?><th><label><input type="checkbox" id="pr-all"> Pilih semua hasil</label></th><?php endif; ?>
<th>Jenis</th><th>ID</th><th>Nomor / Nama</th><th>Tanggal</th><th><?= $type==='Vessel'?'ID Perusahaan':'ID Area' ?></th></tr></thead>
<tbody><?php foreach($display as $key=>$entry): $extra=$preview&&!$master&&!isset($chosen[$key]); ?>
<tr class="<?= $extra?'pr-extra':'' ?>">
<?php if(!$preview): ?><td><input type="checkbox" class="pr-pick" value="<?= html_escape($key) ?>" aria-label="<?= html_escape($key) ?>"></td><?php endif; ?>
<td><?= html_escape($entry[0]) ?><?= $extra?' · Terkait':'' ?></td><td><?= $entry[1] ?></td><td><?= html_escape($entry[3]??'') ?></td><td><?= html_escape($entry[2]) ?></td><td><?= (int)$entry[4] ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<div class="pr-footer">
<?php if($preview): ?>
<input type="hidden" name="nonce" value="<?= $nonce ?>">
<label>Ketik <b><?= $phrase ?></b> untuk menghapus <?= count($display) ?> baris utama<input class="form-control" autocomplete="off" required name="phrase" pattern="<?= $phrase ?>"></label>
<button name="action" value="confirm" class="btn btn-danger">Hapus permanen</button>
<a class="btn btn-default" href="<?= $master?site_url($this->pipeline_access->links()[$master[0]]):$url ?>">Batal</a>
<small>Konfirmasi berlaku 5 menit.</small>
<?php else: ?>
<input type="hidden" name="picked" id="pr-picked"><span id="pr-total" aria-live="polite"></span>
<button name="action" value="preview" id="pr-preview" class="btn btn-primary" disabled>Pratinjau reset</button>
<script>
(function(){
 const boxes=Array.from(document.querySelectorAll('.pr-pick')),all=document.getElementById('pr-all');
 function sync(){
  const selected=boxes.filter(x=>x.checked).map(x=>x.value);
  all.checked=selected.length===boxes.length; all.indeterminate=selected.length>0&&!all.checked;
  document.getElementById('pr-total').textContent=selected.length+' dipilih';
  document.getElementById('pr-picked').value=JSON.stringify(selected);
  document.getElementById('pr-preview').disabled=!selected.length;
 }
 all.onchange=()=>{boxes.forEach(x=>x.checked=all.checked);sync()};
 boxes.forEach(x=>x.onchange=sync);sync();
})();
</script>
<?php endif; ?></div></form>
<?php endif; ?></div></div></section></div>
