<?php 

class HelperData{

    public static function getMultiGroup($db,$tbl,$name,$value,$kriteria=array(),$order=null){
        $dbtable = null;
        if(is_string($tbl)){
            $dbtable = new DBTable($db,$tbl);
        }else{
            $dbtable = $tbl;
        }
        $dbtable->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable->setShowAll(true);
        if($order!=null){
            $dbtable->setOrder($order,true);
        }
        foreach($kriteria as $key=>$val){
            $dbtable->addCustomKriteria($key,$val);
        }
        $dt = $dbtable->getData();
        $result = array();
        $lname = explode("|",$name);
        foreach($dt as $d){
            $dval = $d[$value];
            $ddnmame = array();
            foreach($lname as $x){
                $ddnmame[] = $d[$x];
            }
            $dname = implode(" ",$ddnmame);
            $result[$dval]=$dname;
        }
        return $result;
    }

    public static function getIdName($db,$tbl,$name,$value,$kriteria=array(),$order=null){
        $dbtable = null;
        if(is_string($tbl)){
            $dbtable = new DBTable($db,$tbl);
        }else{
            $dbtable = $tbl;
        }
        $dbtable->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable->setShowAll(true);
        if($order!=null){
            $dbtable->setOrder($order,true);
        }
        foreach($kriteria as $key=>$val){
            $dbtable->addCustomKriteria($key,$val);
        }
        $result = array();
        $dt = $dbtable->getData();
        foreach($dt as $d){
            $result[$d[$name]] = $d[$value];
        }
        return $result;
    }

    public static function  getSelector($db,$tbl,$name,$value,$default=NULL,$grup=null,$extra=null,$kriteria=array(),$order=null){
        $dbtable = null;
        if(is_string($tbl)){
            $dbtable = new DBTable($db,$tbl);
        }else{
            $dbtable = $tbl;
        }
        $dbtable->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable->setShowAll(true);
        if($order!=null){
            $dbtable->setOrder($order,true);
        }
        foreach($kriteria as $key=>$val){
            $dbtable->addCustomKriteria($key,$val);
        }
        if($grup!=null){
            $dbtable->setOrder(" $grup ASC ",true);
        }
        $dt = $dbtable->getData();
        $option = new OptionBuilder();
        $lname = explode("|",$name);
        foreach($dt as $d){
            $dgrup = NULL;
            $dextra = NULL;

            $ddnmame = array();
            foreach($lname as $x){
                $ddnmame[] = $d[$x];
            }
            $dname = implode(" ",$ddnmame);
            $dval = $d[$value];
            $df = $default!=NULL && $dval==$default?1:0;
            if($grup !=null){
                $dgrup = $d[$grup];
            }
            if($extra!=null){
                $dextra = array();
                foreach($extra as $e){
                    $dextra[$e]=$d[$e];
                }
            }
            $option->add($dname,$dval,$df,$dgrup,$dextra);
        }
        return $option->getContent();
    }


    public static function  getBlankDefault($name="",$val="0"){
        return array("name"=>$name,"value"=>$val,"default"=>1);
    }

    public static function  getSelectorFixedGroup($db,$tbl,$name,$value,$default=NULL,$grup=null,$extra=null,$kriteria=array(),$order=null){
        $dbtable = null;
        if(is_string($tbl)){
            $dbtable = new DBTable($db,$tbl);
        }else{
            $dbtable = $tbl;
        }
        $dbtable->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable->setShowAll(true);
        if($order!=null){
            $dbtable->setOrder($order,true);
        }
        foreach($kriteria as $key=>$val){
            $dbtable->addCustomKriteria($key,$val);
        }
       
        $dt = $dbtable->getData();
        $option = new OptionBuilder();
        $lname = explode("|",$name);
        foreach($dt as $d){
            $dextra = NULL;

            $ddnmame = array();
            foreach($lname as $x){
                $ddnmame[] = $d[$x];
            }
            $dname = implode(" ",$ddnmame);
            $dval = $d[$value];
            $df = $default!=NULL && $dval==$default?1:0;

            if($extra!=null){
                $dextra = array();
                foreach($extra as $e){
                    $dextra[$e]=$d[$e];
                }
            }
            $dextra['grup']=$grup;
            $option->add($dname,$dval,$df,$grup,$dextra);
        }
        return $option->getContent();
    }

    public static function arrayToSelector($array){
        $option = new OptionBuilder();
        foreach($array as $x){
            $option->addSingle($x);
        }
        return $option->getContent();
    }

}