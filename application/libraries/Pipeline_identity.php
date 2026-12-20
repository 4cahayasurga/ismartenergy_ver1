<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Pipeline_identity {
 public function account($id){
    if(!is_string($id)||$id==='')return null;
    $ci=get_instance();
    $ci->db->select('L.UserID,L.UserName,L.UserRole,L.Active,L.AksesCompany,L.BusinessEntityID,B.CompanyName,B.IsActive CompanyActive')
        ->from('Login L')->join('JbtBusinessEntity B','B.BusinessEntityID=L.BusinessEntityID','left')->where('L.UserID',$id);
    if($ci->db->table_exists('PipelineUserSecurity'))
        $ci->db->select('S.AccessVersion,S.DeletedAt')->join('PipelineUserSecurity S','S.UserID=L.UserID','left');
    $row=$ci->db->get()->row_array();
    if(!$row||(string)$row['Active']!=='1'||isset($row['DeletedAt']))return null;
    $apps=array_map('trim',explode(',',(string)$row['AksesCompany']));
    if(!in_array((string)$ci->config->item('Company'),$apps,true))return null;
    if(($row['UserRole']==='CUSTOMER'||(int)$row['BusinessEntityID']>0) && (int)$row['CompanyActive']!==1)return null;
    return $row;
 }
 public function valid($freshLogin=false){
    $ci=get_instance();
    $row=$this->account($ci->session->userdata('MIS_LOGGED_ID'));
    if(!$row)return false;
    $version=(int)($row['AccessVersion']??1);
    $previous=$ci->session->userdata('pipeline_access_version');
    $company=(int)$row['BusinessEntityID'];
    $priorCompany=$ci->session->userdata('pipeline_company_id');
    if(!$freshLogin && ((int)($previous??1)!==$version ||
        ($priorCompany!==null&&(int)$priorCompany!==$company)))return false;
    $ci->session->set_userdata(['pipeline_access_version'=>$version,'USER_ROLE'=>$row['UserRole'],
        'MIS_LOGGED_NAME'=>$row['UserName'],'pipeline_company_id'=>$company,'pipeline_company_name'=>$row['CompanyName']]);
    return true;
 }
}
