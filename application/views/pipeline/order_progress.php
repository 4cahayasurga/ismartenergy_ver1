<?php
$steps=$this->pipeline_access->order_steps();
$describeOrder=require __DIR__.'/order_stage.php';
$emptyText=!empty($supervision_only)?'Belum ada permohonan yang menunggu keputusan Anda.':
    (!empty($kkm_list)?'Tidak ada tugas konfirmasi pengisian untuk akun ini.':'Belum ada pesanan dalam daftar ini.');
$emptyText.=' Pilih menu untuk memulai. Ikon kunci menampilkan keterangan akses.';
?>
<style>
#order-guide .box-header{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
#order-guide h3{margin-right:auto;font-size:17px;font-weight:600}
#order-guide select{max-width:100%;width:min(100%,380px)}
#order-guide progress{width:100%;height:9px;accent-color:#138369;margin:0 0 14px}
#order-guide nav{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
#order-guide nav a{display:flex;align-items:flex-start;gap:11px;padding:16px 12px;min-height:105px;border:1px solid #d4e1eb;border-radius:13px;background:#f7fafc;color:#173852;text-decoration:none;transition:transform .16s,box-shadow .16s}
#order-guide nav a:hover,#order-guide nav a:focus-visible{transform:translateY(-2px);box-shadow:0 6px 16px #14385b22;outline:2px solid #13a6b2}
#order-guide nav a>i:first-child{width:32px;height:32px;flex-shrink:0;text-align:center;line-height:32px;border-radius:10px;background:#00899a14;font-size:16px}
#order-guide nav a>i:last-child{margin-left:auto;opacity:.78}
#order-guide nav b{display:block;font-size:14px;line-height:1.4}
#order-guide nav small{display:block;font-size:12px;margin-top:6px;color:inherit}
#order-guide nav a.done,#area-board .ab-steps a.done{background:#def6ea;color:#116548;border-color:#98d8bd}
#order-guide nav a:not(.done):not(.current):not(.next){background:#f0f4f8;color:#4a6175}
#order-nav li:not(.done):not(.current):not(.next)>a,#order-nav li:not(.done):not(.current):not(.next)>a i{color:#b7c7d3!important}
#order-nav li.current>a,#order-nav li.current>a i{background:#006d86!important;color:white!important}
#order-guide nav a.current,#area-board .ab-steps a.current{background:#006d86;color:white;border-color:#007e85}
#order-guide nav a.next,#area-board .ab-steps a.next{background:#fff0c4;color:#784600;border-color:#eaba48}
#order-guide [role=status]{margin-top:14px;padding:13px;background:#f0f6fa;border-left:4px solid #007f87;border-radius:6px;line-height:1.7}
#order-guide [role=status] a{display:inline-block;margin-left:12px;font-weight:600}
#order-guide dialog{max-width:min(420px,90vw);border:0;border-radius:16px;padding:24px;color:#18374c;box-shadow:0 20px 80px #001f3c42}
#order-guide dialog::backdrop{background:#102e4266}
#order-nav .done i{color:#44e5a7}
#order-nav li.next>a{color:#ffda82!important}
@media(max-width:1150px){#order-guide nav{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:570px){#order-guide nav a{flex-wrap:wrap;gap:6px;padding:11px}#order-guide nav a>span{order:3;width:100%}}
@media(prefers-reduced-motion:reduce){#order-guide nav a{transition:none}}
.og-legend{display:flex;align-items:center;flex-wrap:wrap;gap:8px 18px;margin:0 0 14px;color:#344e62;font-size:12px}
.og-legend span{display:inline-flex;align-items:center;gap:6px}
.og-legend i{display:inline-block;width:11px;height:11px;border-radius:50%;background:#92a4b5}
.og-legend .og-green{background:#078558}
.og-legend .og-blue{background:#00758b}
.og-legend .og-yellow{background:#efb42e}
#order-nav .og-legend{color:#e4eef6;display:grid;gap:6px;padding:12px 15px;border-top:1px solid #ffffff30;margin:4px 0 0}
#order-nav .og-legend .og-green{background:#44e5a7}
#order-nav .og-legend .og-blue{background:#29c5e3}
#order-nav li.done>a,#order-nav li.done>a i{color:#65edb5!important}
#order-nav li.next>a i{color:#ffda82!important}
#order-guide .og-note{font-size:12px;color:#52687b;margin:10px 0 0}
</style>
<div class="box box-primary" id="order-guide">
<div class="box-header with-border"><h3 class="box-title">Progres pemesanan BBM <strong id="og-percent"></strong></h3>
<?php if ($rows): ?>
<select class="form-control" aria-label="Pilih pesanan">
<?php foreach ($rows as $entry):
    if (!empty($entry['tracking'])) {
        $payload=$entry+['ship'=>'Pemantauan revisi'];
    } else {
        $payload=$describeOrder($entry);
        if (!empty($areaReady) && $payload['stage']===2) {
            $payload['action']='Setujui dan lanjut ke SPP';
            $payload['focus']=$payload['detail'].'#area-decision';
        }
    }
    $ship=$payload['ship'];
    unset($payload['targets'],$payload['ship']);
?>
<option data-order="<?= html_escape(json_encode($payload)) ?>"><?= html_escape($entry['RequestNo'].' — '.$ship) ?></option>
<?php endforeach; ?></select>
<a id="og-detail" class="btn btn-primary">Detail pesanan ↗</a>
<?php endif; ?></div>
<div class="box-body">
<?php if ($rows): ?><progress aria-label="Tahap selesai" value="0" max="8"></progress><?php endif; ?>
<div class="og-legend" aria-label="Keterangan warna progres">
<strong>Keterangan warna</strong>
<span><i class="og-green"></i>Hijau · Selesai</span>
<span><i class="og-blue"></i>Biru · Tahap saat ini</span>
<span><i class="og-yellow"></i>Kuning · Berikutnya</span>
<span><i></i>Abu-abu · Belum dimulai</span>
</div>
<nav aria-label="Tahapan pesanan">
<?php $symbols=['file-text-o','check-square-o','folder-open-o','camera','play-circle','tachometer','ship','file-pdf-o'];
foreach ($steps as $i=>$step): ?>
<a href="<?= html_escape($step[4]?:'#og-info') ?>" data-url="<?= html_escape($step[4]) ?>" data-title="<?= html_escape($step[0]) ?>" data-owner="<?= html_escape($step[1]) ?>" data-task="<?= html_escape($step[3]) ?>">
<i class="fa fa-<?= $symbols[$i] ?>"></i><span><b><?= ($i+1).'. '.html_escape($step[0]) ?></b><small><?= html_escape($step[1]) ?></small></span><i class="fa fa-arrow-right"></i></a>
<?php endforeach; ?></nav>
<div role="status" id="og-info"><?= !$rows?html_escape($emptyText):'' ?></div>
<p class="og-note">Tanda centang hijau mengikuti status pesanan yang tersimpan. Membuka menu saja tidak menyelesaikan tahap. Ikon gembok menunjukkan akses terbatas.</p>
<dialog aria-labelledby="og-heading"><h4 id="og-heading"></h4><p></p><form method="dialog"><button class="btn btn-primary">Mengerti</button></form></dialog>
</div></div>
<script>
(function(){
 const root=document.getElementById('order-guide'),select=root.querySelector('select');
 const cards=Array.from(root.querySelectorAll('nav a')),menu=document.getElementById('order-nav');
 const dialog=root.querySelector('dialog'),info=root.querySelector('[role=status]');
 function show(){
  const data=select?JSON.parse(select.options[select.selectedIndex].dataset.order):null;
  const stage=data?data.stage:-1;
  if(menu)menu.replaceChildren();
  cards.forEach(function(card,i){
   const state=i<stage?'done':i===stage?'current':stage>=0&&i===stage+1?'next':'';
   const label={done:'Selesai',current:'Sekarang',next:'Berikutnya'}[state];
   const review=data&&data.review&&i===5,ba=data&&data.ba&&i===6;
   const title=review?'Review selisih':ba?'Persetujuan BA':card.dataset.title;
   const owner=data&&data.tracking&&i===0?'Admin Customer':ba?'Penanda tangan BA':card.dataset.owner;
   const name=(i+1)+'. '+title;
   card.className=state;
   card.querySelector('b').textContent=name;
   card.querySelector('small').textContent=(label?label+' · ':'')+owner+(data&&data.tracking&&i===stage?' · '+data.owner:'');
   if(state==='current')card.setAttribute('aria-current','step');else card.removeAttribute('aria-current');
   let url=card.dataset.url;
   if(data&&data.tracking){
    url='';
   }else if(data){
    if(i===stage || (i===1 && stage===0 && data.focus.endsWith('#ajukan-ke-supervisi')))url=data.focus;
    if(i===7&&stage===8)url=data.focus;
    if(!url&&[1,2,3,6].includes(i)&&i<stage)url=data.detail+'#'+({1:'og-approval',2:'og-docs',3:'og-source',6:'og-confirm'})[i];
   }
   card.href=url||'#og-info';
   card.lastElementChild.className='fa '+(state==='done'?'fa-check-circle':!url?'fa-lock':'fa-arrow-right');
   card.title=url?(state==='current'&&data.action||card.dataset.task):'Lihat keterangan akses';
   card.onclick=url?null:function(e){
    e.preventDefault();
    const text=data&&data.tracking?data.info:i===1?'Admin Kapal mengajukan surat kepada Supervisi. Hanya Supervisi yang ditunjuk dapat membuka Approval Permohonan Bunkering dan memberi keputusan.':
      owner+' · '+card.dataset.task+'. Menu ini belum tersedia untuk akun atau tahap pesanan Anda.';
    dialog.querySelector('h4').textContent=title;
    dialog.querySelector('p').textContent=text;
    if(dialog.showModal)dialog.showModal();else info.textContent=text;
   };
   if(menu){
    const li=document.createElement('li'),link=document.createElement('a'),icon=document.createElement('i'),span=document.createElement('span');
    li.className=state;link.href=card.href;link.onclick=card.onclick;link.title=card.title;
    icon.className=state==='done'?'fa fa-check-circle':url?card.firstElementChild.className:'fa fa-lock';span.textContent=name;
    link.setAttribute('aria-label',name+' · '+(label||'Belum dimulai'));
    link.append(icon,span);li.append(link);menu.append(li);
   }
  });
  if(menu){
   const legend=document.createElement('li');
   legend.append(root.querySelector('.og-legend').cloneNode(true));
   menu.append(legend);
   menu.parentElement.hidden=false;
  }
  if(!data)return;
  const detail=root.querySelector('#og-detail');
  detail.style.display=data.tracking?'none':'';
  if(data.tracking)detail.removeAttribute('href');else detail.href=data.detail;
  root.querySelector('progress').value=Math.max(0,stage);
  root.querySelector('#og-percent').textContent=stage<0?'':' · '+Math.round(stage*100/cards.length)+'%';
  info.textContent=data.info;
  if(data.tracking)return;
  function task(text,url,callback){
   const a=document.createElement('a');a.href=url;a.textContent=text+' ↗';a.onclick=callback;info.append(a);
  }
  if(stage<0||stage===cards.length){task(stage<0?'Lihat keterangan':'Cetak BASTB',data.focus);return;}
  task('Sekarang — '+(data.action||cards[stage].dataset.task),data.focus);
  const next=cards[stage+1];
  if(next)task('Berikutnya — '+(stage===0?'Kirim untuk persetujuan Supervisi':stage===1?'Pengelola Area memutuskan permohonan':next.dataset.task),next.href,next.onclick);
 }
 if(select)select.addEventListener('change',show);
 show();
})();
</script>
