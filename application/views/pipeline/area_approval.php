<?php
$describeOrder=require __DIR__.'/order_stage.php';

$pending=[];$ongoing=[];$finished=[];
foreach ($rows as $request) {
    if ($request['Status']==='SUBMITTED') $pending[]=$request;
    elseif ($request['Status']==='COMPLETED') $finished[]=$request;
    else $ongoing[]=$request;
}
$labels=['Permohonan','Supervisi','Persetujuan area','Verifikasi SPP','Mulai pengisian','Pengisian aktual','Konfirmasi KKM','BASTB'];
$tasks=['','','Periksa pengajuan','Verifikasi SPP','Mulai pengisian','Catat realisasi','Lihat konfirmasi','Tinjau BASTB','Cetak BASTB'];
?>
<style>
#area-board{color:#193750}
#area-board .ab-tabs,#area-board .ab-filter,#area-board .ab-head,#area-board .ab-line,#area-board .ab-key{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
#area-board .ab-tabs button{background:#f3f7fa;border:1px solid #dce6ef;padding:8px 14px;border-radius:20px;font-weight:600}
#area-board .ab-tabs button[aria-pressed=true]{background:#006e79;color:white;border-color:#006e79}
#area-board .ab-filter{align-items:end;margin:16px 0}
#area-board label{margin:0;flex:1 1 145px}
#area-board label:first-child{flex:2 1 210px}
#area-board .form-control{margin-top:5px}
#area-board .ab-key{font-size:12px;color:#435c71}
#area-board .ab-key i{margin-right:4px}
#area-board .ab-head,#area-board .ab-line{justify-content:space-between}
#area-board .ab-head h3{font-size:18px;margin:5px 0;font-weight:700}
#area-board article{border-left:4px solid #008491;padding:18px 20px}
#area-board article[data-group=done]{border-left-color:#188153}
#area-board .ab-steps{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:7px;margin:17px 0}
#area-board .ab-steps a{padding:11px 5px;border-radius:9px;background:#f0f4f8;color:#4a6175;text-align:center;font-size:12px;line-height:1.4;overflow-wrap:anywhere}
#area-board .ab-steps strong{display:block;margin-bottom:4px}
#area-board .ab-steps .done{color:#116548;background:#def6ea}
#area-board .ab-steps .current{color:white;background:#006d86}
#area-board .ab-steps .next{color:#784600;background:#fff0c4}
#area-board .ab-steps a:hover,#area-board .ab-steps a:focus-visible{outline:2px solid #0797ac}
#area-board [hidden]{display:none!important}
#area-board .ab-line{font-size:13px}
#area-board .ab-line small{display:block;font-size:12px;margin-top:4px}
#area-board .ab-count{margin-left:auto}
@media(max-width:1250px){#area-board .ab-steps{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:560px){#area-board .ab-steps{grid-template-columns:repeat(2,minmax(0,1fr))}#area-board article{padding:12px}}
</style>
<div class="content-wrapper" id="area-board">
<section class="content-header"><h1>Persetujuan Bunkering <small>Pengelola Area</small></h1></section>
<section class="content">
<?php $this->load->view('pipeline/order_progress',['rows'=>array_merge($pending,$ongoing,$tracking??[],$finished)]); ?>
<?php $this->load->view('pipeline/billing_notice'); ?>
<div class="box box-primary"><div class="box-body">
<div class="ab-tabs">
<?php foreach(['all'=>['Semua',count($rows)],'pending'=>['Menunggu keputusan',count($pending)],'ongoing'=>['Diproses',count($ongoing)],'done'=>['Selesai',count($finished)]] as $key=>$tab): ?>
<button type="button" data-tab="<?= $key ?>" aria-pressed="<?= $key==='all'?'true':'false' ?>"><?= $tab[0] ?> · <?= $tab[1] ?></button>
<?php endforeach; ?>
</div>
<form class="ab-filter">
<label>Cari pesanan<input type="search" class="form-control" name="keyword" placeholder="Kapal, nomor surat atau perusahaan"></label>
<label>Pengajuan dari<input type="date" name="start" class="form-control"></label>
<label>Sampai<input type="date" name="end" class="form-control"></label>
<label>Tahap<select name="step" class="form-control"><option value="">Semua tahap</option>
<?php foreach([2=>'Persetujuan area',3=>'Verifikasi SPP',4=>'Mulai pengisian',5=>'Pengisian aktual',6=>'Konfirmasi KKM',7=>'Persetujuan BASTB',8=>'BASTB terbit','review'=>'Review selisih','ba'=>'Persetujuan BA'] as $value=>$name): ?>
<option value="<?= $value ?>"><?= $name ?></option><?php endforeach; ?></select></label>
<button type="reset" class="btn btn-default">Reset</button>
</form>
<div class="ab-key"><span><i class="fa fa-check-circle" style="color:#168356"></i>Selesai</span><span><i class="fa fa-circle" style="color:#006d86"></i>Saat ini</span><span><i class="fa fa-circle" style="color:#ecac1f"></i>Berikutnya</span><span><i class="fa fa-circle" style="color:#a5b3c4"></i>Belum dimulai</span><strong role="status" class="ab-count"></strong></div>
</div></div>
<?php foreach (['pending'=>$pending,'ongoing'=>$ongoing,'done'=>$finished] as $group=>$list): foreach($list as $entry):
    $item=$describeOrder($entry);
    $stage=$item['stage'];
    $letter=json_decode($entry['Letter'],true);
    $date=substr($entry['RequestDate'],0,10);
    $names=$labels;
    if($item['review'])$names[5]='Review selisih';
    if($item['ba'])$names[6]='Persetujuan BA';
    $task=$item['review']?'Periksa selisih':($item['ba']?'Tinjau BA':($tasks[$stage]??'Buka detail'));
    $filter=$item['review']?'review':($item['ba']?'ba':$stage);
    $volume=rtrim(rtrim(number_format($letter['PlannedLiters'],3,',','.'),'0'),',');
?>
<article class="box" data-group="<?= $group ?>" data-step="<?= $filter ?>" data-date="<?= html_escape($date) ?>">
<div class="ab-head"><div class="ab-id">
<a href="<?= html_escape($item['detail']) ?>"><?= html_escape($entry['RequestNo']) ?></a>
<h3><?= html_escape($item['ship']) ?> · <?= $volume ?> L</h3>
<?= html_escape($letter['CompanyName']) ?> · Diajukan <?= html_escape($date) ?> · Rencana pengisian <?= html_escape($letter['FillingDate']??'—') ?>
</div>
<a class="btn btn-primary" href="<?= html_escape($item['focus']) ?>"><?= $task ?> <i class="fa fa-arrow-right"></i></a></div>
<div class="ab-steps">
<?php foreach($names as $i=>$label):
    $state=$i<$stage?'done':($i===$stage?'current':($i===$stage+1?'next':''));
    $href=$item['detail'];
    if($i===$stage || ($i===7 && $stage===8))$href=$item['focus'];
    elseif($i<$stage)$href.='#'.($i===3?'og-source':$item['targets'][$i]);
    $hint=['done'=>'Selesai','current'=>'Saat ini','next'=>'Berikutnya',''=>'Belum dimulai'][$state];
?>
<a class="<?= $state ?>" href="<?= html_escape($href) ?>" title="<?= $hint ?> · <?= $label ?>" <?= $i===$stage?'aria-current="step"':'' ?>><strong><?= $state==='done'?'✓':($i+1) ?> <?= $state==='current'?'Saat ini':($state==='next'?'Berikutnya':'') ?></strong><?= $label ?></a>
<?php endforeach; ?>
</div>
<div class="ab-line"><div><b><?= html_escape($item['info']) ?></b>
<?php if(isset($names[$stage+1])): ?><small>Berikutnya · <?= $names[$stage+1] ?></small><?php endif; ?></div>
<strong><?= max(0,$stage) ?>/8 selesai · <?= round(max(0,$stage)*100/8) ?>%</strong></div>
</article>
<?php endforeach; endforeach; ?>
<div class="box" id="ab-empty" <?= $rows ? "hidden" : "" ?>><div class="box-body"><?= !$rows?'Belum ada permohonan di area Anda yang telah disetujui Supervisi Customer.':'Tidak ada pesanan yang sesuai dengan filter.' ?></div></div>
</section></div>
<script>
(function(){
 const board=document.getElementById('area-board'), form=board.querySelector('form.ab-filter'), f=form.elements;
 const tabs=board.querySelectorAll('[data-tab]'), cards=Array.from(board.querySelectorAll('article[data-group]'));
 const empty=board.querySelector('#ab-empty'), count=board.querySelector('.ab-count');
 let group='all';
 function refresh(){
  const query=f.keyword.value.trim().toLowerCase(), start=f.start.value,end=f.end.value;
  let total=0;
  tabs.forEach(t=>t.setAttribute('aria-pressed',String(t.dataset.tab===group)));
  cards.forEach(card=>{
   const d=card.dataset;
   card.hidden=(group!=='all'&&group!==d.group)||(f.step.value&&f.step.value!==d.step)||
     (start&&d.date<start)||(end&&d.date>end)||!card.querySelector('.ab-id').textContent.toLowerCase().includes(query);
   if(!card.hidden)total++;
  });
  count.textContent=start&&end&&start>end?'Tanggal akhir harus sama atau setelah tanggal awal.':total+' dari '+cards.length+' pesanan';
  empty.hidden=total>0;
 }
 tabs.forEach(t=>t.onclick=()=>{group=t.dataset.tab;refresh()});
 form.oninput=refresh;form.onchange=refresh;form.onsubmit=e=>{e.preventDefault();refresh()};
 form.onreset=()=>{group='all';setTimeout(refresh,0)};
 refresh();
})();
</script>
