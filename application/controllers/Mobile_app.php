<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mobile_app extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('Android_release');
    }

    public function download()
    {
        if(!in_array($this->input->method(),['get','head'],true))show_error('Metode tidak tersedia.',405);
        $r=$this->android_release->current();
        if(!$r)show_404();
        $file=$this->android_release->directory().$r['sha256'].'.apk';
        if(!is_file($file)||filesize($file)!==$r['bytes']||!hash_equals($r['sha256'],hash_file('sha256',$file)))show_error('Paket aplikasi tidak tersedia.',503);
        session_write_close();
        header('Content-Type: application/vnd.android.package-archive');
        header('Content-Disposition: attachment; filename="iSmartEnergy-'.$r['version'].'-arm64.apk"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: '.$r['bytes']);
        if($this->input->method()==='get')readfile($file);
        exit;
    }

    private function guard()
    {
        is_login();
        $this->load->library('Pipeline_access');
        $this->pipeline_access->require_menu('mobile_release');
    }

    public function index()
    {
        $this->guard();
        $data=['judul'=>'Aplikasi Android','release'=>$this->android_release->current()];
        $this->load->view('templates/header',$data);
        $this->load->view('templates/sidebar');
        $this->load->view('pipeline/mobile_release',$data);
        $this->load->view('templates/footer');
    }

    public function upload()
    {
        $this->guard();
        if($this->input->method()!=='post')show_error('Gunakan formulir unggah.',405);
        $this->output->set_content_type('application/json');
        try{
            $dir=$this->android_release->directory();
            if(!is_dir($dir)&&!mkdir($dir,0770,true))throw new RuntimeException('Penyimpanan tidak tersedia.');
            $key=$this->input->post('key');
            $offset=$this->input->post('offset');
            $total=$this->input->post('total');
            $chunk=$_FILES['part']??null;
            if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key)||!is_string($total)||!ctype_digit($total)
                ||!is_string($offset)||!ctype_digit($offset)||!$chunk||$chunk['error']!==UPLOAD_ERR_OK
                ||!is_uploaded_file($chunk['tmp_name'])||!$chunk['size']||$chunk['size']>1048576
                ||(int)$total>Android_release::MAX||(int)$offset+$chunk['size']>(int)$total)
                throw new RuntimeException('Bagian APK tidak valid.');
            $actor=$this->session->userdata('MIS_LOGGED_ID');
            $file=$dir.hash('sha256',$actor.':'.$key).'.part.apk';
            if((int)$offset===0){
                foreach(glob($dir.'*.part.apk')?:[] as $partial)if(filemtime($partial)<time()-86400)@unlink($partial);
            }
            clearstatcache(true,$file);
            if((is_file($file)?filesize($file):0)!==(int)$offset)throw new RuntimeException('Urutan unggahan berubah. Pilih ulang APK.');
            if(file_put_contents($file,file_get_contents($chunk['tmp_name']),FILE_APPEND|LOCK_EX)!==$chunk['size'])
                throw new RuntimeException('Penyimpanan gagal.');
            $done=(int)$offset+$chunk['size']===(int)$total;
            if($done){
                clearstatcache(true,$file);
                try{$this->android_release->publish($file,$actor);}
                finally{if(is_file($file))@unlink($file);}
            }
            $result=['ok'=>true,'done'=>$done];
        }catch(Throwable $e){
            $result=['ok'=>false,'message'=>$e instanceof RuntimeException?$e->getMessage():'APK tidak dapat diterbitkan.'];
        }
        $this->output->set_output(json_encode($result));
    }
}
