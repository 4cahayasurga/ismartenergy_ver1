<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pipeline_entity
{
    private $names = [];
    private $codes = [];

    public function __construct($rows=null)
    {
        if ($rows===null) $rows=get_instance()->db->query('SELECT BusinessEntityID,CompanyName FROM JbtBusinessEntity')->result_array();
        foreach ($rows as $row) {
            $id=(int)$row['BusinessEntityID'];
            $this->names[$id]=$row['CompanyName'];
            $key=$this->key($row['CompanyName']);
            if ($key!=='') $this->codes[$key][$id]=$id;
        }
    }

    // Nama hanya untuk memetakan data lama atau hasil OCR yang belum memiliki kode.
    private function key($name)
    {
        $name=strtoupper(trim((string)$name));
        $name=preg_replace('/^PT[.\s]+|\s*\(\s*PERSERO\s*\)$/','',$name);
        return trim(preg_replace('/\s+/',' ',$name));
    }

    public function resolve($row,$field='Buyer')
    {
        if (isset($row['BusinessEntityID'])) {
            $id=(int)$row['BusinessEntityID'];
            return isset($this->names[$id])?$id:0;
        }
        $ids=$this->codes[$this->key($row[$field]??'')]??[];
        return count($ids)===1?reset($ids):0;
    }

    public function name($row)
    {
        return $this->names[$this->resolve($row)]??trim((string)$row['Buyer']);
    }
}
