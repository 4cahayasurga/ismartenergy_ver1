<style>.access-card{border:1px solid #dce7ef;border-radius:10px;padding:16px;margin-bottom:15px}.access-card h4{margin-top:0;font-size:16px}.access-choice{display:flex;align-items:flex-start;gap:10px;padding:9px 0;font-weight:400}.access-choice input{margin-top:4px}.access-choice span{line-height:1.5}.access-summary{display:flex;gap:12px;align-items:center;flex-wrap:wrap}</style>
<div class="content-wrapper"><section class="content-header"><h1>Akses Management <small>Menu &amp; area per user</small></h1></section><section class="content"><?php $success=$this->session->flashdata('Berhasil');if($success): ?><div class="alert alert-success"><?= html_escape($success) ?></div><?php endif; ?><?php if($error): ?><div class="alert alert-danger"><?= html_escape($error) ?></div><?php endif; ?>
<div class="box box-primary"><div class="box-body"><form method="get" action="<?= site_url('Pipeline_users/access') ?>" class="form-inline"><label for="access-user">Pilih User</label> <select id="access-user" name="user" class="form-control" required><option value="">Pilih user...</option><?php foreach($candidates['rows'] as $u): ?><option value="<?= html_escape($u['UserID']) ?>" <?= $user&&$user['UserID']===$u['UserID']?'selected':'' ?>><?= html_escape($u['UserName'].' ('.$u['UserID'].')') ?></option><?php endforeach; ?></select> <button class="btn btn-default">Tampilkan</button> <a href="<?= site_url('Pipeline_users') ?>" class="btn btn-default">Cari di Daftar User</a></form></div></div>
<?php if($user): ?><div class="box"><div class="box-header with-border access-summary"><h3 class="box-title"><?= html_escape($user['UserName'].' / '.$user['UserID']) ?></h3><span class="label label-info"><?= html_escape(isset($roles[$user['UserRole']])?$roles[$user['UserRole']]:$user['UserRole']) ?></span><span class="label label-<?= $user['Active']==='1'?'success':'warning' ?>"><?= $user['Active']==='1'?'Aktif':'Nonaktif' ?></span><a href="<?= site_url('Pipeline_users/edit/'.rawurlencode($user['UserID'])) ?>">Edit profil user</a></div><div class="box-body">
<?php if($is_admin): ?><div class="alert alert-info">Administrator memiliki seluruh menu dan area. Gunakan role Pengelola Area, Operator, atau Customer untuk memberi akses terbatas.</div><?php else: ?><p>Pilih menu yang boleh dibuka dan area datanya. Menu yang tidak dicentang ditolak juga saat URL dibuka langsung. Tanpa area, user tidak dapat melihat data operasional area.</p><?php endif; ?>
<form method="post" id="access-form"><?php $this->load->view('pipeline/billing_token'); ?><input type="hidden" name="AccessVersion" value="<?= (int)$user['AccessVersion'] ?>"><?php
$supervisor=in_array('customer_supervision',$selected_menus,true) && $user['UserRole']==='CUSTOMER';
$eligible=!$is_admin && $user['UserRole']==='CUSTOMER' && !empty($user['CompanyActive']) && (int)$user['Active']===1;
?>
<div class="box box-primary" id="supervisor-access" style="scroll-margin-top:90px">
<div class="box-body">
<h4><i class="fa fa-check-square-o"></i> Persetujuan Surat Bunkering</h4>
<?php if ($eligible || $supervisor): ?>
<label class="access-choice"><input id="assign-supervisor" type="checkbox" name="MenuKeys[]" value="customer_supervision" <?= $supervisor?'checked':'' ?>>
<span>Jadikan <?= html_escape($user['UserName']) ?> sebagai Supervisi Customer</span></label>
<p>Perusahaan <strong><?= html_escape($user['CompanyName']??'Belum terhubung') ?></strong>. Supervisi dapat menyetujui secara digital atau mengunggah surat bertanda tangan pada tahap akhir.</p>
<p class="text-warning" id="supervisor-note">Akun Supervisi hanya menggunakan menu persetujuan. Menyimpan pilihan ini mengganti akses menu sebelumnya. Untuk mencabut penugasan, hilangkan centang dan pilih kembali menu yang diperlukan.</p>
<p>Setelah akses disimpan, Admin Kapal memilih nama ini di kolom Supervisi Pelayaran saat mengajukan surat. Pesanan lama tidak dialihkan otomatis.</p>
<?php elseif ($user['UserRole']!=='CUSTOMER' || $is_admin): ?>
<p>Penugasan Supervisi hanya untuk akun Customer. Pilih akun Customer dari perusahaan pelayaran yang bersangkutan.</p>
<?php elseif (empty($user['CompanyActive'])): ?>
<a class="btn btn-default" href="<?= site_url('Pipeline_users/company/'.rawurlencode($user['UserID'])) ?>">Hubungkan ke perusahaan aktif</a>
<?php else: ?><p>Aktifkan akun Customer ini terlebih dahulu.</p><?php endif; ?>
</div></div>
<div class="row"><div class="col-md-7" id="ordinary-menu"><h4><i class="fa fa-th-large"></i> Akses Menu</h4>
<?php if(!$is_admin): ?><p><button type="button" class="btn btn-default btn-sm access-toggle" data-group="MenuKeys[]" data-check="1">Pilih Semua Menu</button> <button type="button" class="btn btn-default btn-sm access-toggle" data-group="MenuKeys[]" data-check="0">Kosongkan</button></p><?php endif; ?>
<div class="access-card"><label class="access-choice"><input type="checkbox" name="MenuKeys[]" value="dashboard" <?= $is_admin||in_array('dashboard',$selected_menus,true)?'checked':'' ?> <?= $is_admin?'disabled':'' ?>><span>Stock Movement</span></label></div>
<?php foreach($groups as $group):if($group['label']==='Pengaturan')continue; ?><div class="access-card"><h4><?= html_escape($group['label']) ?></h4><?php foreach($group['keys'] as $key):if($key==='customer_supervision'||in_array($key,$reserved,true))continue; ?><label class="access-choice"><input type="checkbox" name="MenuKeys[]" value="<?= $key ?>" <?= $is_admin||in_array($key,$selected_menus,true)?'checked':'' ?> <?= $is_admin?'disabled':'' ?>><span><?= html_escape($menus[$key]) ?></span></label><?php endforeach; ?></div><?php endforeach; ?><?php if (in_array('customer_team',$selected_menus,true) && !$team_access_effective): ?>
<p class="text-warning">Izin Manajemen User tercatat. Untuk Admin Customer, aktifkan juga fitur perusahaan di <a href="<?= site_url('Pipeline_customer_team/settings') ?>">Akses Manajemen User Customer</a>.</p>
<?php endif; ?><small>Basic Data Area, Pengaturan User, dan Akses Management khusus administrator.</small></div>
<div class="col-md-5"><h4><i class="fa fa-map-marker"></i> Akses Area</h4><?php if(!$is_admin): ?><p><button type="button" class="btn btn-default btn-sm access-toggle" data-group="AreaIDs[]" data-check="1">Pilih Semua Area</button> <button type="button" class="btn btn-default btn-sm access-toggle" data-group="AreaIDs[]" data-check="0">Kosongkan</button></p><?php endif; ?><div class="access-card"><?php foreach($areas as $area): ?><label class="access-choice"><input type="checkbox" name="AreaIDs[]" value="<?= (int)$area['SpbbID'] ?>" <?= $is_admin||in_array((int)$area['SpbbID'],$selected_areas,true)?'checked':'' ?> <?= $is_admin?'disabled':'' ?>><span><?= html_escape($area['Area']) ?><br><small><?= html_escape($area['No_SPBB']) ?></small></span></label><?php endforeach; ?><?php if(!$areas): ?><p>Belum ada area aktif.</p><?php endif; ?></div></div></div>
<?php if(!$is_admin): ?><hr><button class="btn btn-primary"><i class="fa fa-save"></i> Simpan Akses</button><?php endif; ?></form></div></div>
<div class="box"><div class="box-header with-border"><h3 class="box-title">Riwayat Perubahan User</h3></div><div class="box-body table-responsive"><table class="table table-striped"><thead><tr><th>Waktu</th><th>Administrator</th><th>Perubahan</th></tr></thead><tbody><?php $actions=array('CREATE'=>'Tambah user','UPDATE'=>'Ubah profil / status','ACCESS'=>'Ubah menu / area','ARCHIVE'=>'Arsipkan user','RESTORE'=>'Pulihkan user');foreach($audit as $row): ?><tr><td><?= html_escape($row['CreatedAt']) ?></td><td><?= html_escape($row['ActorID']) ?></td><td><?= html_escape(isset($actions[$row['Action']])?$actions[$row['Action']]:$row['Action']) ?></td></tr><?php endforeach; ?><?php if(!$audit): ?><tr><td colspan="3">Belum ada perubahan yang tercatat.</td></tr><?php endif; ?></tbody></table></div></div>
<?php endif; ?></section></div><script>(function(){var form=document.getElementById('access-form');if(!form)return;
var supervisor=document.getElementById('assign-supervisor');
if(supervisor){
 function syncSupervisor(){
  var section=document.getElementById('ordinary-menu');
  section.hidden=supervisor.checked;
  section.querySelectorAll('input,button').forEach(function(control){control.disabled=supervisor.checked;});
  document.getElementById('supervisor-note').hidden=!supervisor.checked;
 }
 supervisor.addEventListener('change',syncSupervisor);
 window.addEventListener('pageshow',syncSupervisor);
 syncSupervisor();
}
form.querySelectorAll('.access-toggle').forEach(function(button){button.addEventListener('click',function(){var name=button.getAttribute('data-group');form.querySelectorAll('input[type="checkbox"]').forEach(function(box){if(box!==supervisor&&box.name===name&&!box.disabled)box.checked=button.getAttribute('data-check')==='1';});});});})();</script>