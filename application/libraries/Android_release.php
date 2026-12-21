<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Android_release
{
    const SIGNER='e36819e47a6d6b74691e37a9d25911d468b4352b3ab8e68cf1dc8f9fd326f4cf';
    const MAX=157286400;
    public function directory(){return APPPATH.'storage/android/';}

    public function current()
    {
        $latest=null;
        foreach(glob($this->directory().'release-*.json')?:[] as $file){
            $r=json_decode(file_get_contents($file),true);
            if(!isset($r['code'],$r['sha256'],$r['version'],$r['bytes']) || !preg_match('/^[a-f0-9]{64}$/D',$r['sha256']))continue;
            if(!$latest || $r['code']>$latest['code'])$latest=$r;
        }
        return $latest;
    }

    private function inspect($tool,$args,$file)
    {
        if(!function_exists('exec'))throw new RuntimeException('Pemeriksa APK tidak tersedia di server.');
        if(DIRECTORY_SEPARATOR==='\\'){
            $base=getenv('ANDROID_HOME')?:getenv('USERPROFILE').'/AppData/Local/Android/Sdk';
            $paths=glob($base.'/build-tools/*/'.$tool.($tool==='apksigner'?'.bat':'.exe'))?:[];
            natsort($paths);
            $bin=end($paths);
            if(!getenv('JAVA_HOME'))putenv('JAVA_HOME=C:/Program Files/Android/Android Studio/jbr');
        }else $bin='/usr/bin/'.$tool;
        if(!$bin||!is_file($bin))throw new RuntimeException('Alat validasi APK belum tersedia.');
        exec(escapeshellarg($bin).' '.$args.' '.escapeshellarg($file).' 2>&1',$lines,$status);
        if($status!==0)throw new RuntimeException('APK tidak valid atau verifikasi gagal.');
        return implode("\n",$lines);
    }

    public function publish($file,$actor)
    {
        $size=filesize($file);
        if(!$size||$size>self::MAX)throw new RuntimeException('Ukuran APK tidak valid.');
        $cert=$this->inspect('apksigner','verify --print-certs',$file);
        preg_match_all('/Signer #\d+ certificate SHA-256 digest: ([a-f0-9]{64})/i',$cert,$signers);
        if(count($signers[1])!==1||!hash_equals(self::SIGNER,strtolower($signers[1][0])))
            throw new RuntimeException('Tanda tangan berbeda dari aplikasi resmi.');
        $meta=$this->inspect('aapt','dump badging',$file);
        if(!preg_match("/^package: name='id\\.ifpro\\.ismartenergy' versionCode='([0-9]+)' versionName='([0-9A-Za-z.+_-]{1,50})'/m",$meta,$m)
            || !preg_match("/^native-code: .*'arm64-v8a'/m",$meta))throw new RuntimeException('Pilih APK iSmartEnergy Android ARM64.');
        $code=(int)$m[1];
        $hash=hash_file('sha256',$file);
        $dir=$this->directory();
        $lock=fopen($dir.'publish.lock','c');
        if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Publikasi sedang berlangsung.');
        try {
            $current=$this->current();
            if($code<=($current['code']??0))throw new RuntimeException('Kode versi harus lebih tinggi dari versi aktif.');
            $data=['code'=>$code,'version'=>$m[2],'bytes'=>$size,'sha256'=>$hash,'by'=>$actor,'date'=>gmdate('c')];
            $tmp=$dir.bin2hex(random_bytes(16)).'.tmp';
            if(!file_put_contents($tmp,json_encode($data,JSON_THROW_ON_ERROR)) ||
               !rename($file,$dir.$hash.'.apk') || !rename($tmp,$dir.'release-'.$code.'.json'))
                throw new RuntimeException('Gagal menerbitkan APK. Versi sebelumnya tetap aktif.');
            return $data;
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
}
