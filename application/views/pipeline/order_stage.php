<?php
return function($entry){
$stages=['DRAFT'=>0,'REVISION'=>0,'SUBMITTED'=>2,'WAIT_TRANSPORT'=>3,'TRANSPORT_CONFIRMED'=>4,
    'FILLING'=>5,'FILLED'=>6,'BA_APPROVAL'=>6,'BASTB_APPROVAL'=>7,'COMPLETED'=>8];
    $status=$entry['Status'];
    $stage=$stages[$status]??-1;
    $phase=$this->flow->filling_progress($entry)['BranchWorkflow']??'';
    $super=$this->flow->supervisor_state($entry);
    $action='';
    if ($stage===0 && $super==='PENDING') $stage=1;
    if ($stage===0 && in_array($super,['REJECTED','CANCELLED'],true)) $stage=-1;
    if ($stage===0 && ($status==='REVISION'||$super==='REVISE')) $action='Perbaiki surat dan ajukan ulang';
    if ($stage===4) $action='Periksa totalizer awal dan mulai pengisian';
    if ($status==='FILLING') $action='Catat totalizer akhir';
    if ($stage===2) $action='Verifikasi lampiran, lalu beri keputusan';
    if ($status==='FILLED' && !$phase) { $stage=5; $action='Catat realisasi dan buat BA'; }
    if ($status==='BA_APPROVAL') $action='Periksa dan setujui BA';
    if ($phase==='REVIEW') { $stage=5; $action='Periksa selisih dan ajukan konfirmasi final KKM'; }
    $id=(int)$entry['RequestID'];
    $detail=site_url('Pipeline_flow/detail/'.$id);
    $targets=['og-request','og-approval','og-docs','verifikasi-sumber','og-fill','og-actual',
        $phase?'og-confirm':'og-approval','og-approval'];
    if ($stage===4 && isset($entry['TotalizerStart'])) $action='Totalizer awal '.number_format($entry['TotalizerStart'],3,',','.').' L - Mulai pengisian';
    if ($phase==='REVIEW') $targets[5]='og-confirm';
    $focus=$stage===8?site_url('Pipeline_flow/document/'.$id.'/BASTB'):
        ($stage<0?$detail:$detail.'#'.$targets[$stage]);
    if ($stage===0 && $this->flow->is_customer_editor($entry)) {
        $focus=$detail.'#ajukan-ke-supervisi';
        $action='Tinjau dan ajukan ke '.(json_decode($entry['Signers'],true)['BUNKER_SUPERVISOR']??'Supervisi');
    }
    $ship=json_decode($entry['Letter'],true)['VesselName']??'';
    $payload=['stage'=>$stage,'focus'=>$focus,'detail'=>$detail,'action'=>$action,
        'info'=>$this->flow->filling_status($entry),'review'=>$phase==='REVIEW','ba'=>$status==='BA_APPROVAL'];
    return $payload+['ship'=>$ship,'targets'=>$targets];
};
