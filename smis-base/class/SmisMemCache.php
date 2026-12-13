<?php
class SmisMemCache {
    private $bEnabled   = false;
    private $oCache     = null;
    private $prefix     = "";
    private $is_cached  = false;
    static  $obt        = null;
    
    /**this used to create memcached system in smis
     * @return SmisMemCache
     */
    public static function getSmisMemCache(){
        if(self::$obt==null){
            self::$obt = new SmisMemCache(getSessionPrefix());
        }
        return self::$obt;
    }
    private function __construct($prefix) {
        if (!class_exists('Memcache') && !class_exists('Memcached')) {
            include ("memcached.php");   
        }

        if (class_exists('Memcache') || class_exists('Memcached')) {
            if(class_exists('Memcache')){
                $this->is_cached = false;
                $this->oCache       = new Memcache();
                if (! $this->oCache->connect(get_memcached_server(), get_memcached_port()))  {
                    $this->oCache   = null;
                }
            }else{
                $this->is_cached    = true;
                $this->oCache       = new Memcached();
                if (! $this->oCache->addServer(get_memcached_server(), get_memcached_port()))  {
                    $this->oCache   = null;
                }
            }
            $this->prefix       = $prefix;
            
        }
    }

    public function isSupported(){
        return $this->oCache!=null;
    }

    public function getData($sKey) {
        $vData = $this->oCache->get($this->prefix."-".$sKey);
        return false === $vData ? null : $vData;
    }
    public function setData($sKey, $vData,$timout=0) {
        if($this->is_cached){
            return $this->oCache->set($this->prefix."-".$sKey, $vData, $timout);
        }
        return $this->oCache->set($this->prefix."-".$sKey, $vData, 0, $timout);
    }
    public function delData($sKey) {
        return $this->oCache->delete($this->prefix."-".$sKey);
    }

    public function flushData() {
        if ($this->oCache == null) {
            return false;
        }
        return $this->oCache->flush();
    }

    public function getDataNoPrefix($sKey) {
        $vData = $this->oCache->get($sKey);
        return false === $vData ? null : $vData;
    }

    public function getObject(){
        return $this->oCache;
    } 
}

     
