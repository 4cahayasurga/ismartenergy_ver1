<div class="content-wrapper"><section class="content-header"><h1>Pesanan Pipanisasi</h1></section><section class="content">
<div class="box box-primary"><div class="box-body">
<form method="get" action="<?= site_url('Pipanisasi/orders') ?>"><?php $this->load->view('pipeline/period'); ?></form></div></div>
<?php if (!empty($returns)): ?>
<div class="box box-warning"><div class="box-header"><h3 class="box-title">Menunggu perbaikan dokumen oleh Customer</h3></div>
<?php foreach ($returns as $returned): ?>
<div class="box-body" style="border-left:4px solid #b45309;background:#fff7e6;color:#713b09">
<strong><?= html_escape($returned['RequestNo']) ?> &middot; <?= html_escape($returned['document']) ?></strong>
<p>Ditolak oleh <b><?= html_escape($returned['ReviewedBy']) ?></b> pada <?= html_escape($returned['ReviewedAt']) ?> &mdash; <?= html_escape($returned['reason']) ?></p>
<b><?= html_escape($returned['CreatedBy']) ?></b> perlu mengganti dokumen dan mengajukan ulang ke Supervisi. Setelah disetujui, pesanan kembali ke antrean Pengelola Area.
</div>
<?php endforeach; ?></div>
<?php endif; ?>
<?php $this->load->view('pipeline/order_progress',['rows'=>array_merge($rows,$tracking??[])]); ?>
<?php if ($rows || empty($tracking)) $this->load->view('pipeline/flow_rows',compact('rows','statuses')); ?>
<div class="box box-default"><div class="box-body"><h3>Riwayat Pesanan Sebelumnya</h3>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Pesanan</th><th>Tanggal</th><th>Status</th><th>Volume (liter)</th></tr></thead><tbody>
<?php foreach ($orders as $row): ?><tr><td><?= html_escape($row['InvoiceNo']) ?></td><td><?= html_escape($row['CreatedAt']) ?></td><td><?= html_escape($row['OrderStatus']) ?></td><td><?= number_format($row['Quantity'], 3, ',', '.') ?></td></tr><?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="4" class="text-center">Tidak ada pesanan pada periode ini.</td></tr><?php endif; ?>
</tbody></table></div></div></div></section></div>
