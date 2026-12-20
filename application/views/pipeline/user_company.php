<div class="content-wrapper">
<section class="content-header"><h1>Hubungkan Perusahaan</h1></section>
<section class="content">
<?php if($error): ?><div class="alert alert-danger" role="alert"><?= html_escape($error) ?></div><?php endif; ?>
<div class="box box-primary"><div class="box-body">
<form method="get" action="<?= site_url('Pipeline_users/company') ?>">
<label for="binding-user">1. Pilih user</label>
<div class="input-group">
<select required class="form-control" id="binding-user" name="user">
<option value="">Pilih akun…</option>
<?php foreach($candidates as $u): ?>
<option value="<?= html_escape($u['UserID']) ?>" <?= $user && $user['UserID']===$u['UserID']?'selected':'' ?>><?= html_escape($u['UserName'].' ('.$u['UserID'].')'.(empty($u['BusinessEntityID'])?' · Belum terhubung':'')) ?></option>
<?php endforeach; ?>
</select><span class="input-group-btn"><button class="btn btn-primary">Tampilkan</button></span></div>
</form>
</div></div>
<?php if($user): ?>
<div class="box" id="binding-details"><div class="box-body">
<h3><?= html_escape($user['UserName'].' · '.$user['UserID']) ?></h3>
<p><?= html_escape($roles[$user['UserRole']]??$user['UserRole']) ?> &nbsp; / &nbsp; <?= html_escape($user['CompanyName']?:'Belum terhubung') ?> <?= $user['CompanyName'] && !$user['CompanyActive']?'(nonaktif)':'' ?></p>
<form method="post" action="<?= site_url('Pipeline_users/company/'.rawurlencode($user['UserID'])) ?>">
<?php $this->load->view('pipeline/billing_token'); ?>
<input type="hidden" name="AccessVersion" value="<?= (int)$user['AccessVersion'] ?>">
<div class="form-group"><label for="binding-company">2. Pilih perusahaan aktif</label>
<select class="form-control" id="binding-company" name="BusinessEntityID" required>
<option value="">Pilih perusahaan…</option>
<?php foreach($companies as $b): ?>
<option value="<?= (int)$b['BusinessEntityID'] ?>" <?= (int)$user['BusinessEntityID']===(int)$b['BusinessEntityID']?'selected':'' ?>><?= html_escape($b['CompanyName'].' · NIB '.$b['NIB']) ?></option>
<?php endforeach; ?>
</select></div>
<p class="alert alert-info">Perubahan perusahaan mengakhiri sesi akun terkait. Customer yang pindah perusahaan perlu pengaturan ulang area, akses kapal, dan hak mengelola tim. Untuk petugas dan mitra, cakupan operasional tetap mengikuti hak menu, area, dan penugasan.</p>
<?php if(strcasecmp($actor,$user['UserID'])===0): ?><p class="text-warning">Anda mengubah akun sendiri. Setelah menyimpan, silakan masuk kembali.</p><?php endif; ?>
<button class="btn btn-primary" <?= !$companies?'disabled':'' ?>><i class="fa fa-link"></i> Simpan hubungan</button>
<a class="btn btn-default" href="<?= site_url('Pipeline_users') ?>">Kembali</a>
</form></div></div>
<script>
document.getElementById('binding-user').addEventListener('change',function(){
 document.getElementById('binding-details').hidden=true;
 if(this.value)this.form.submit();
});
</script>
<?php endif; ?>
</section></div>
