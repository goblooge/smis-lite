<?php 

class PrintSpooler{
    /**@var PrintSpooler */
    private static $instance;

    public static $ORIENTATION_LANDSCAPE = "0";
    public static $ORIENTATION_POTRAIT = "1";
    public static $ORIENTATION_REVERSE_LANDSCAPE = "2";

    public static $METHODE_BINARY = "Binary";
    public static $METHODE_BINARY_CUT = "Binary Cut";
    public static $METHODE_RASTERIZE = "Rasterize";
    public static $METHODE_BITMAP = "Bitmap";
    public static $METHODE_MS_PAINT = "Ms Paint";
    
    /**@var Database*/
    private $db;

    /**@var DBTable */
    private $dbtable;

    /**@var DBTable */
    private $print_settings;

    /**@var PrintSpooler */
    public static function getInstance(Database $db){
        if(self::$instance==null){
            self::$instance = new PrintSpooler($db);
        }
        return self::$instance;
    }

    private function __construct(Database $db){
        $this->db = $db;
        $this->dbtable = new DBTable($db,"smis_adm_print");
        $this->print_settings = new DBTable($db,"smis_adm_print_settings");
    }

    public function addPrintJob($print,$slug=null){
        if($slug==null){
            $this->dbtable->insert(array("print"=>$print,"ctime"=>date("Y-m-d H:i:s")));
        }else{
            $data                  = array();
            $data['slug']          = $slug;
            $data['print']         = $print;
            $data['ctime']         = date("Y-m-d H:i:s");
            $data['is_taken']      = 0;
            /**change this with simple sql query , insert into xxx */
            $this->dbtable->insert($data);
        }
        
    }

    public function addPrint($print,$slug=null,$filter=""){
        $data                  = array();
        if($slug!=null){
            $data['slug']          = $slug;
        }
        if($filter!=""){
            $data['filtering']     = $filter;
        }        
        $data['print']         = $print;
        $data['ctime']         = date("Y-m-d H:i:s");
        $data['is_taken']      = 0;
        /**change this with simple sql query , insert into xxx */
        $this->dbtable->insert($data);
        
    }

      /**
     * @param string $slug name of the printer for easy access ex. kitchen, beverage
     * @param string $printer the printer brand liek Epson, Canon, this is name that put on the printer
     * @param string $methode   methode how printer should do printing
     *                          Printer::$METHODE_BINARY  its print as binay
     *                          Printer::$METHODE_BINARY_CUT its print as binary but with autocut
     *                          Printer::$METHODE_RASTERIZE its printed as rasterise
     *                          Printer::$METHODE_BITMAP its printed as bitmap
     * @param double $width  the width of paper in cm
     * @param double $height  the height of paper in cm
     * @param string $orientation  this is orientation of the printer
     *                              Printer::$ORIENTATION_LANDSCAPE print as landscape
     *                              Printer::$ORIENTATION_POTRAIT print as potrait
     *                              Printer::$ORIENTATION_REVERSE_LANDSCAPE print as lanscape but reverse
     * @param int $char_per_line  how many char per line 
     * @param int $font_size  the size of the font in pixels
     * @param int $line_height  the height of line in pixels
     * @param double $margin_top  in cm
     * @param double $margin_bottom  in cm
     * @param double $margin_left  in cm
     * @param double $margin_right  in cm
     * @param int $rotate_90  it special case for Bitmap methode, if 1 then print rotate 90 degree
     */
    public function addPrinterSettings($slug,$printer,$methode,$width,$height,$orientation,$char_per_line,$font_size,$line_height,$margin_top,$margin_bottom,$margin_left,$margin_right,$rotate_90){
        $data                  = array();
        $data['slug']          = $slug;
        $data['printer']       = $printer;
        $data['methode']       = $methode;
        $data['width']         = $width;
        $data['height']        = $height;
        $data['orientation']   = $orientation;
        $data['char_per_line'] = $char_per_line;
        $data['font_size']     = $font_size;
        $data['line_height']   = $line_height;
        $data['margin_top']    = $margin_top;
        $data['margin_bottom'] = $margin_bottom;
        $data['margin_left']   = $margin_left;
        $data['margin_right']  = $margin_right;
        $data['rotate_90']     = $rotate_90;      
        
        /**change this with simple sql query , insert into xxx */
        $this->print_settings->insertOrUpdate($data,array("slug"=>$slug));
    }



    public function getPrinterPackage($slug,$printext){
        $printer = $this->db->get_row("SELECT * FROM smis_adm_print_settings WHERE slug = '".$slug."' ");
        if($printer!=null){
            $data                  = array();
            $data['printer']       = $printer->printer;
            $data['methode']       = $printer->methode;
            $data['width']         = $printer->width;
            $data['height']        = $printer->height;
            $data['orientation']   = $printer->orientation;
            $data['char_per_line'] = $printer->char_per_line;
            $data['font_size']     = $printer->font_size;
            $data['line_height']   = $printer->line_height;
            $data['margin_top']    = $printer->margin_top;
            $data['margin_bottom'] = $printer->margin_bottom;
            $data['margin_left']   = $printer->margin_left;
            $data['margin_right']  = $printer->margin_right;
            $data['rotate_90']     = $printer->rotate_90;   
            $data['print']         = $printext;
            $data['code']          = "1";  
        }else{
            $data                   = array();
            $data['print']          = "";
            $data['code']           = "0";
        }
        return $data;
    }

}