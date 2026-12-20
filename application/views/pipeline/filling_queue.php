<div class="content-wrapper"><section class="content-header"><h1><?= html_escape($judul) ?></h1></section>
<section class="content">
<?php $this->load->view('pipeline/order_progress',['rows'=>$guide]); ?>
<?php $showMeters=true; $anchors=array('WAIT_TRANSPORT'=>'#verifikasi-sumber','TRANSPORT_CONFIRMED'=>'#og-fill','FILLING'=>'#selesai-pengisian','FILLED'=>'#og-actual'); $this->load->view('pipeline/flow_rows',compact('rows','statuses','anchors','showMeters')); ?>
</section></div>
