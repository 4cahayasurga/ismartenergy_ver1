<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pipeline_reset extends CI_Controller
{
    public function index($type='transactions')
    {
        is_login();
        $this->load->library('Pipeline_access');
        $this->pipeline_access->require_menu('reset_transactions');
        $this->load->model('Pipeline_reset_model','reset_model');
        $master=Pipeline_reset_model::MASTERS[$type]??null;
        if ($type!=='transactions' && !$master) {show_404();return;}
        if ($master) $this->pipeline_access->require_menu($master[0]);
        $actor=$this->session->userdata('MIS_LOGGED_ID');
        $pipeline_token=$this->session->userdata('pipeline_form_token');
        if (!$pipeline_token) {
            $pipeline_token=bin2hex(random_bytes(24));
            $this->session->set_userdata('pipeline_form_token',$pipeline_token);
        }
        $url=site_url('Pipeline_reset/index/'.$type);
        $judul=$master?'Reset '.$master[1].' yang Belum Dipakai':'Reset Transaksi Pipanisasi';
        $get=function($key){$v=$this->input->get($key);return is_string($v)?trim($v):'';};
        $from=$get('from');$to=$get('to');$kind=$get('kind');$search=$get('q');
        $kinds=Pipeline_reset_model::ROOTS;
        $preview=null;$error='';$list=[];$nonce='';
        $post=$this->input->method()==='post';
        $token=$this->input->post('pipeline_token');
        if ($post && (!is_string($token)||!hash_equals($pipeline_token,$token)))show_error('Form kedaluwarsa.',403);
        try {
            if ($post && $this->input->post('action')==='confirm') {
                $ticket=$this->session->userdata('reset_ticket');
                $this->session->unset_userdata('reset_ticket');
                if (!$ticket || $ticket['actor']!==$actor || $ticket['type']!==$type || $ticket['expires']<time()
                    || $ticket['nonce']!==$this->input->post('nonce') || $this->input->post('phrase')!==$ticket['phrase'])
                    throw new RuntimeException('Konfirmasi tidak sesuai atau kedaluwarsa. Buat pratinjau baru.');
                $left=$this->reset_model->execute_plan($type,$ticket['keys'],$ticket['digest'],$actor);
                $this->session->set_flashdata('reset_result','Reset selesai. '.($left?$left.' file perlu dibersihkan oleh administrator.':'Riwayat audit dipertahankan.'));
                redirect('Pipeline_reset/index/'.$type);return;
            }
            if ($master) {
                $keys=[];
            } else {
                foreach([$from,$to] as $date) if($date!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) || !checkdate((int)substr($date,5,2),(int)substr($date,8),(int)$date)))throw new RuntimeException('Periksa tanggal filter.');
                if (($from && $to && $from>$to) || ($kind!==''&&!isset($kinds[$kind])))throw new RuntimeException('Periksa filter dan periode.');
                foreach($this->reset_model->catalog($type) as $key=>$row){
                    if (($from && $row[2]<$from)||($to && $row[2]>$to)||($kind && strpos($key,$kind.':')!==0))continue;
                    if ($search!=='' && stripos(implode(' ',array_slice($row,0,5)),$search)===false)continue;
                    $list[$key]=$row;
                }
                $keys=[];
                if ($post) {
                    $picked=json_decode((string)$this->input->post('picked'),true);
                    if (!is_array($picked)||!$picked)throw new RuntimeException('Pilih transaksi terlebih dahulu.');
                    foreach($picked as $key) {
                        if (!is_string($key)||!isset($list[$key]))throw new RuntimeException('Pilihan berubah. Muat ulang daftar.');
                        $keys[]=$key;
                    }
                }
            }
            if ($post || $master) {
                $preview=$this->reset_model->plan($type,$keys);
                $nonce=bin2hex(random_bytes(24));
                $phrase='RESET '.count($preview['rows']);
                $this->session->set_userdata('reset_ticket',compact('type','actor','nonce','keys','phrase')+
                    ['expires'=>time()+300,'digest'=>$preview['digest']]);
            }
        } catch(Throwable $e) {
            $error=$e instanceof RuntimeException?$e->getMessage():'Reset dibatalkan. Periksa skema dan koneksi database.';
            $preview=null;
        }
        $data=compact('judul','pipeline_token','master','type','url','list','preview','error','nonce','from','to','kind','search','kinds');
        $data['phrase']=$phrase??'';
        $data['selected']=$keys??[];
        $this->output->set_header('Cache-Control: no-store');
        $this->load->view('templates/header',$data);
        $this->load->view('templates/sidebar');
        $this->load->view('pipeline/reset',$data);
        $this->load->view('templates/footer');
    }
}
