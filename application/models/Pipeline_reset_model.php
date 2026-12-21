<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pipeline_reset_model extends CI_Model
{
    // Jenis, kunci, tanggal operasional, nomor referensi.
    const ROOTS = [
        'FlowRequest'=>['Pesanan','RequestID','RequestDate','RequestNo'],
        'SppCapture'=>['SPP','CaptureID','DeliveryDate','LONumber'],
        'Delivery'=>['DO','DeliveryID','DeliveryDate','DONumber'],
        'Operation'=>['Operasional','OperationID','DocumentDate','DocumentNo'],
        'Bunker'=>['Bunker cabang','BunkerID','RequestDate','RequestNo'],
        'Ksop'=>['KSOP','KsopID','DocumentDate','ReferenceNo'],
        'Receipt'=>['Mutasi stok','ReceiptID','ReceiptDate','ReferenceNo'],
        'Invoice'=>['Invoice','InvoiceID','InvoiceDate','InvoiceNumber']
    ];
    const MASTERS=['Company'=>['master','Perusahaan','CompanyID','CompanyName'],
        'Vessel'=>['master','Kapal','VesselID','VesselName'],
        'Rate'=>['rates','Tarif layanan','RateID','ServiceName'],
        'PassTariff'=>['pass_rates','Tarif pass','PassTariffID','VehicleType'],
        'Area'=>['areas','Area','LedgerNo','Area']];
    const FILES=['FlowFile'=>'customer_flow','FlowSignedPdf'=>'customer_flow','TransportEvidence'=>'customer_flow',
        'Ksop'=>'ksop','Document'=>'pipeline','SppCapture'=>'pipeline'];
    const CHILDREN=['TransportEvidence'=>'Invoice','Payment'=>'Invoice','InvoiceLine'=>'Invoice',
        'InvoiceDelivery'=>'Invoice','OperationInvoice'=>'Invoice','SppInvoice'=>'Invoice',
        'FlowFile'=>'FlowRequest','FlowSignedPdf'=>'FlowRequest','FlowApproval'=>'FlowRequest',
        'FlowSource'=>'FlowRequest','Document'=>'Delivery'];
    private $locked=false;

    private function query($sql,$bind=[])
    {
        $q=$this->db->query($sql,$bind);
        if (!$q) throw new RuntimeException('Reset dibatalkan. Periksa relasi dan akses database.');
        return $q;
    }

    private function read($table,$fields='*',$where='')
    {
        $hint=$this->locked?' WITH (UPDLOCK,HOLDLOCK)':'';
        return $this->query("SELECT $fields FROM dbo.$table$hint $where")->result_array();
    }

    private function master($type)
    {
        $rules=[
          'Vessel'=>"NOT EXISTS (SELECT 1 FROM PipelineFlowRequest r JOIN JbtVessel j ON j.VesselID=r.JbtVesselID JOIN PipelineCompany c ON c.SpbbID=r.SpbbID WHERE c.CompanyID=PipelineVessel.CompanyID AND REPLACE(REPLACE(j.VesselName,' ',''),'.','')=REPLACE(REPLACE(PipelineVessel.VesselName,' ',''),'.','')) AND NOT EXISTS (SELECT 1 FROM PipelineBunker b WHERE b.VesselID=PipelineVessel.VesselID) AND NOT EXISTS (SELECT 1 FROM PipelineOperation o WHERE o.VesselID=PipelineVessel.VesselID)",
          'Company'=>'BusinessEntityID IS NULL AND NOT EXISTS (SELECT 1 FROM PipelineVessel v WHERE v.CompanyID=PipelineCompany.CompanyID)',
          'Rate'=>'NOT EXISTS (SELECT 1 FROM PipelineInvoiceLine l WHERE l.RateID=PipelineRate.RateID)',
          'PassTariff'=>"NOT EXISTS (SELECT 1 FROM PipelineOperation o WHERE o.Kind='PASS' AND o.SpbbID=PipelinePassTariff.SpbbID AND (ISJSON(o.Snapshot)=0 OR COALESCE(TRY_CONVERT(int,JSON_VALUE(o.Snapshot,'$.Tariff.PassTariffID')),PipelinePassTariff.PassTariffID)=PipelinePassTariff.PassTariffID))"
        ];
        if ($type==='Area') {
            $rules['Area']="Status='Aktif'";
            foreach ($this->query("SELECT DISTINCT TABLE_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='dbo' AND COLUMN_NAME='SpbbID'")->result_array() as $ref) {
                $name=str_replace(']',']]',$ref['TABLE_NAME']);
                $rules['Area'].=" AND NOT EXISTS (SELECT 1 FROM dbo.[$name] x WHERE x.SpbbID=SPBB.LedgerNo)";
            }
        }
        $table=$type==='Area'?'SPBB':'Pipeline'.$type;
        $spec=self::MASTERS[$type];
        foreach ($this->query("SELECT OBJECT_NAME(parent_object_id) AS tbl, COL_NAME(parent_object_id,parent_column_id) AS col, COL_NAME(referenced_object_id,referenced_column_id) AS ref FROM sys.foreign_key_columns WHERE referenced_object_id=OBJECT_ID('dbo.$table')")->result_array() as $fk) {
            foreach ($fk as $identifier) if (!preg_match('/^[A-Za-z0-9_]+$/D',$identifier)) throw new RuntimeException('Relasi master perlu diperiksa.');
            $rules[$type].=" AND NOT EXISTS (SELECT 1 FROM dbo.[{$fk['tbl']}] dep WHERE dep.[{$fk['col']}]=$table.[{$fk['ref']}])";
        }
        $list=[];
        foreach ($this->read($table,'*','WHERE '.$rules[$type]) as $row) {
            $id=(int)$row[$spec[2]];
            $list[$type.':'.$id]=[$spec[1],$id,'',$row[$spec[3]],$row['SpbbID']??$row['CompanyID']??$id,hash('sha256',serialize($row))];
        }
        return $list;
    }

    public function catalog($type)
    {
        if ($type!=='transactions') return $this->master($type);
        $list=[];
        foreach(self::ROOTS as $key=>$spec) {
            list($label,$pk,$date,$number)=$spec;
            $extra=$key==='Operation'?',Kind':'';
            foreach($this->read('Pipeline'.$key,"$pk,SpbbID,$number,COALESCE($date,CreatedAt) AS EventDate$extra") as $r) {
                $id=(int)$r[$pk];
                $list[$key.':'.$id]=[$r['Kind']??$label,$id,substr($r['EventDate']??'',0,10),$r[$number],$r['SpbbID']];
            }
        }
        uasort($list,function($a,$b){return strcmp($b[2],$a[2]);});
        return $list;
    }

    // Telusuri kedua arah agar invoice gabungan dan dokumen bersama terlihat sebelum konfirmasi.
    private function expand($keys,$catalog)
    {
        $graph=[];
        $links=[
            'FlowRequest'=>['FlowRequest'=>'RequestID','SppCapture'=>'CaptureID','Delivery'=>'DeliveryID'],
            'FlowSource'=>['FlowRequest'=>'RequestID','SppCapture'=>'CaptureID'],
            'SppCapture'=>['SppCapture'=>'CaptureID','FlowRequest'=>'ProposedRequestID','Delivery'=>'DeliveryID'],
            'Operation'=>['Operation'=>'OperationID','Bunker'=>'BunkerID','SppCapture'=>'CaptureID','Parent'=>'ParentID'],
            'Ksop'=>['Ksop'=>'KsopID','Bunker'=>'BunkerID'],
            'OperationInvoice'=>['Invoice'=>'InvoiceID','Operation'=>'OperationID'],
            'InvoiceDelivery'=>['Invoice'=>'InvoiceID','Delivery'=>'DeliveryID'],
            'SppInvoice'=>['Invoice'=>'InvoiceID','SppCapture'=>'CaptureID']
        ];
        foreach($links as $table=>$cols) {
            foreach($this->read('Pipeline'.$table,implode(',',$cols)) as $r) {
                $nodes=[];
                foreach($cols as $kind=>$col) if ($r[$col]) $nodes[]=($kind==='Parent'?'Operation':$kind).':'.(int)$r[$col];
                foreach($nodes as $a) foreach($nodes as $b) $graph[$a][$b]=true;
            }
        }
        $seen=[];
        while ($keys) {
            $node=array_pop($keys);
            if (isset($seen[$node])) continue;
            if (!isset($catalog[$node])) throw new RuntimeException('Data berubah. Muat ulang pratinjau.');
            $seen[$node]=true;
            foreach($graph[$node]??[] as $other=>$_) if(!isset($seen[$other])) $keys[]=$other;
        }
        return array_intersect_key($catalog,$seen);
    }

    public function plan($type,$keys)
    {
        $all=$this->catalog($type);
        $rows=$type==='transactions'?$this->expand($keys,$all):$all;
        if (!$rows) throw new RuntimeException('Tidak ada data yang dapat direset.');
        $ids=[];$counts=[];$files=[];$checks=[];
        ksort($rows);
        foreach($rows as $key=>$item) $ids[explode(':',$key)[0]][]=(int)$item[1];
        $targets=[];
        foreach($ids as $kind=>$values){
            $pk=self::ROOTS[$kind][1]??self::MASTERS[$kind][2];
            $where=$pk.' IN ('.implode(',',$values).')';
            $targets[$kind]=$where;
            foreach(self::CHILDREN as $child=>$parent) if($kind===$parent)$targets[$child]=$where;
            if(in_array($kind,['FlowRequest','Invoice'],true)){
                $target=$kind==='Invoice'?'INVOICE':'ORDER';
                $targets['TransportAssignment'][]="(TargetKind='$target' AND TargetID IN (".implode(',',$values).'))';
            }
        }
        if(isset($targets['TransportAssignment']))$targets['TransportAssignment']=implode(' OR ',$targets['TransportAssignment']);
        foreach($targets as $kind=>$where){
            $table=$kind==='Area'?'SPBB':'Pipeline'.$kind;
            foreach($this->read($table,'*','WHERE '.$where) as $record){
                $checks[]=hash('sha256',$kind.serialize($record));
                $counts[$kind]=($counts[$kind]??0)+1;
                if(isset(self::FILES[$kind])&&!empty($record['StoredName'])) {
                    $files[self::FILES[$kind].'/'.$record['StoredName']]=true;
                }
            }
        }
        sort($checks);
        $digest=hash('sha256',serialize([$type,$rows,$checks]));
        return compact('rows','targets','counts','files','digest');
    }

    public function execute_plan($type,$keys,$expected,$actor)
    {
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        $this->locked=true;
        $pending=[];
        try {
            if(!$this->db->trans_begin())throw new RuntimeException('Transaksi tidak dapat dimulai.');
            $plan=$this->plan($type,$keys);
            if(!hash_equals($expected,$plan['digest']))throw new RuntimeException('Data berubah. Buat pratinjau baru.');
            $targets=$plan['targets'];
            $order=['TransportAssignment','TransportEvidence','Payment','InvoiceLine','InvoiceDelivery','OperationInvoice',
                'SppInvoice','Invoice','FlowApproval','FlowSignedPdf','FlowFile','FlowSource','Operation','Ksop','Bunker',
                'FlowRequest','SppCapture','Document','Delivery','Receipt','Vessel','Company','PassTariff','Rate','Area'];
            if(isset($targets['SppCapture'])) $this->query('UPDATE PipelineSppCapture SET ProposedRequestID=NULL WHERE '.$targets['SppCapture']);
            foreach($order as $kind) if(isset($targets[$kind])){
                $table=$kind==='Area'?'SPBB':'Pipeline'.$kind;
                $this->query("DELETE FROM dbo.$table WHERE ".$targets[$kind]);
                if($this->db->affected_rows()!==($plan['counts'][$kind]??0))throw new RuntimeException('Jumlah data berubah. Reset dibatalkan.');
            }
            $batch=bin2hex(random_bytes(12));
            foreach($plan['rows'] as $key=>$item){
                $audit=json_encode(['batch'=>$batch,'key'=>$key,'reference'=>$item[3],'date'=>$item[2],'counts'=>$plan['counts'],'digest'=>$expected],JSON_UNESCAPED_UNICODE);
                $this->query("INSERT INTO PipelineDocumentAudit (Kind,RecordID,Action,Snapshot,UserID,[At]) VALUES ('reset',?,'RESET',?,?,SYSDATETIME())",[$item[1],$audit,$actor]);
            }
            foreach($plan['files'] as $path=>$_){
                list($dir,$name)=explode('/',$path,2);
                if(!preg_match('/^[a-zA-Z0-9_-]+[.][a-zA-Z0-9]+$/D',$name))throw new RuntimeException('Nama file tidak aman. Reset dibatalkan.');
                foreach(self::FILES as $kind=>$location) if($location===$dir && $this->query("SELECT TOP 1 1 AS used FROM Pipeline$kind WITH (HOLDLOCK) WHERE StoredName=?",[$name])->num_rows())continue 2;
                if($dir==='customer_flow' && $this->query('SELECT TOP 1 1 AS used FROM PipelineShippingProfile WHERE Logo=?',[$name])->num_rows())continue;
                $base=APPPATH.'storage/'.$dir;
                $file=$base.'/'.$name;
                if(!is_file($file))continue;
                if(is_link($base)||is_link($file)||dirname(realpath($file))!==realpath($base))throw new RuntimeException('Lokasi file tidak aman.');
                $tmp=$file.'.reset-'.$batch;
                if(!@rename($file,$tmp))throw new RuntimeException('File sedang digunakan. Reset dibatalkan.');
                $pending[$tmp]=$file;
            }
            if(!$this->db->trans_status()||!$this->db->trans_commit())throw new RuntimeException('Reset tidak berhasil disimpan.');
        } catch(Throwable $e) {
            $this->db->trans_rollback();
            foreach($pending as $tmp=>$file) if(!@rename($tmp,$file))log_message('error','Pemulihan file reset gagal: '.$tmp);
            throw $e;
        } finally {
            $this->locked=false;
            $this->db->db_debug=$debug;
        }
        $left=0;
        foreach($pending as $tmp=>$file) if(!@unlink($tmp)){ $left++;log_message('error','Bersihkan file reset: '.$tmp); }
        return $left;
    }
}
