<?php 
require_once "smis-libs-out/php-excel/PHPExcel.php";
class ExcelResponder extends DBResponder{
    protected $reset_key            = array();
    protected $excel_column         = array();
    protected $sum_col              = array();
    protected $col_total            = "A";
    protected $title                = "";
    protected $fname                = "";
    protected $header_adding        = array();
    protected $first_line           = 1;
    protected $is_default_title     = true;
    protected $is_default_header    = true;
    protected $custom_header        = array();
    protected $start_border         = 2;
    protected $end_line             = false;
    protected $file_path            = "";
    protected $WRITE_ON             = 2;

    public static $WRITE_TO_FILE = 1;
    public static $WRITE_STREAM = 2;

    public function setFilePath($path){
        $this->file_path = $path;
    }

    public function setWriteOn($write){
        $this->WRITE_ON= $write;
    }
    
    public function setStartBorder($start){
        $this->start_border = $start;
        return $this;
    }

    public function generateExcelColumn($header){       
        $adjustedColumnIndex = 0;
        foreach($header as $name){
            $col = PHPExcel_Cell::stringFromColumnIndex($adjustedColumnIndex);
            $this->excel_column[$col] = $name;
            $adjustedColumnIndex++;
        }
    }

    public function getExcelColumnName($index){        
        $col = PHPExcel_Cell::stringFromColumnIndex($index);
        return $col;
    }

    public function getCustomHeader(){
        return $this->custom_header;
    }

    public function addCustomHeader($column,$merge,$data){
        $this->custom_header[] = array(
            "column"=>$column,
            "merge"=>$merge,
            "data"=>$data
        );
        return $this;
    }

    public function setDefaultTitleEnabled($enabled){
        $this->is_default_title = $enabled;
        return $this;
    }

    public function setDefaultHeaderEnabled($enabled){
        $this->is_default_header = $enabled;
        return $this;
    }

    public function setFirstLine($line){
        $this->first_line = $line;
        return $this;
    }

    public function getExcelColumn(){
        return $this->excel_column;
    }

    public function setSummary($tname,$col){
        $this->col_total = $tname;
        $this->sum_col = $col;
        return $this;
    }

    public function setTitle($t){
        $this->title = $t;
        return $t;
    }

    public function setFileName($nm){
        $this->fname = $nm;
        return $this;
    }

    public function setEndLineBoldEnable($bold){
        $this->end_line = $bold;
        return $this;
    }

    public function addResetMoney($column,$name,$dbname){
        $this->reset_key[$column] = array("name"=>$name,"key"=>$dbname);
        return $this;
    }

    public function addColumn($col,$name){
        $this->excel_column[$col]=$name;
        return $this;
    }

    public function addColumnArray(Array $array,$start=-1){
        if($start==-1){
            $start = count($this->excel_column);
        }
        foreach($array as $a){
            $col = $this->getNameFromNumber($start);
            $this->excel_column[$col]=$a;
            $start++;
        }        
        return $this;
    }

    public function setBulkColumn($col,$name){
        $this->excel_column[$col]=$name;
        return $this;
    }

    public function getNameFromNumber($num) {
        $numeric = $num % 26;
        $letter = chr(65 + $numeric);
        $num2 = intval($num / 26);
        if ($num2 > 0) {
            return $this->getNameFromNumber($num2 - 1) . $letter;
        } else {
            return $letter;
        }
    }

    public function getNameFromNumberStart1($num) {
        $numeric = ($num - 1) % 26;
        $letter = chr(65 + $numeric);
        $num2 = intval(($num - 1) / 26);
        if ($num2 > 0) {
            return $this->getNameFromNumberStart1($num2) . $letter;
        } else {
            return $letter;
        }
    }


    public function excel(){
		global $user;
        
        $llist = $this->view("","0");
        $data = $llist['dbtable']['data'];
        $this->adapter->setNumber(0);
        $uidata = $this->adapter->getContent($data);
        
        require_once "smis-libs-out/php-excel/PHPExcel.php";
		$file = new PHPExcel ();
		
		$fillcabang=array();
		$fillcabang['borders']=array();
		$fillcabang['borders']['allborders']=array();
		$fillcabang['borders']['allborders']['style']=PHPExcel_Style_Border::BORDER_THIN ;
		
		$file->setActiveSheetIndex ( 0 );
        $sheet = $file->getActiveSheet ( 0 );
        
        foreach($this->custom_header as $j){
            $merge      = $j['merge'];
            $column     = $j['column'];
            $data       = $j['data'];
            if($merge!=null){
                $sheet->mergeCells($merge);
            }
            $sheet->setCellValue($column,$data);
        }

        $last_column = PHPExcel_Cell::stringFromColumnIndex(count($this->excel_column) - 1);
        if($this->is_default_title){
            $sheet->mergeCells("A".$this->first_line.":".$last_column.$this->first_line)->setCellValue ( "A" . $this->first_line, $this->title.$this->first_line." - ".ArrayAdapter::format("date d M Y",$_POST['dari'])." - ".ArrayAdapter::format("date d M Y",$_POST['sampai']));    
            $this->first_line++;
        }
        //$sheet->setTitle ("P".$this->first_line.$last_column);
        

        if($this->is_default_header){
            foreach($this->excel_column as $col=>$name){
                $sheet->setCellValue ( $col.$this->first_line, $name);        
            }
        }
        
        $sheet->getStyle ( "A1:".$last_column.$this->first_line)->getFont ()->setBold ( true );
        $center = array(
            'alignment' => array(
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
            )
        );
        $sheet->getStyle("A1:".$last_column.$this->first_line)->applyFromArray($center);

        $index  = $this->first_line;
		$no     = 0;
        file_put_contents("smis-temp/y.json",json_encode($uidata));
		foreach($uidata as $x){
			$no++;
            $index++;            
            foreach($this->excel_column as $col=>$name){
                $sheet = $this->setCellValue($sheet,$col.$index,$x[$name]);
                //$sheet->setCellValue ( $col.$index, $x[$name]);
            }
        }

        //$index++;
        /*
        $sheet->setCellValue ( $this->col_total . $index, "Total" );
        foreach($this->sum_col as $colx){
            $sheet->setCellValue ( $colx . $index, "=sum(".$colx."3:".$colx.($index-1).")" );
        }
        */

        $sheet->getStyle ( 'A'.$this->start_border.':'.$last_column.$index )->applyFromArray ( $fillcabang );
        if($this->end_line){
            $sheet->getStyle ( "A".$index.":".$last_column.$index)->getFont ()->setBold ( true );
        }
        
        $currency = get_currency();
        foreach($this->reset_key as $col=>$x){
            //_("$"* #,##0.00_);_("$"* \(#,##0.00\);_("$"* "-"??_);_(@_)

            //$sheet->getStyle($col.'3:'.$col.$index)->getNumberFormat()->setFormatCode($currency.'#,##0.00');
            $format  = '_("'.$currency.'"* #,##0.00_);_("'.$currency.'"* \(#,##0.00\);_("'.$currency.'"* "-"??_);_(@_)';
            $sheet->getStyle($col.'3:'.$col.$index)->getNumberFormat()->setFormatCode($format);
        }

        foreach($this->excel_column as $col=>$name){
            $sheet->getColumnDimension($col)->setAutoSize(true);
            //$sheet->setCellValue ( $col.$index, $x[$name]);
        }

        ob_start();
		header ( 'Content-Type: application/vnd.ms-excel' );
		header ( 'Content-Disposition: attachment;filename="'.$this->fname.'.xls"' );
		header ( 'Cache-Control: max-age=0' );
		$writer = PHPExcel_IOFactory::createWriter ( $file, 'Excel5' );
        ob_get_clean();

        if($this->WRITE_ON & self::$WRITE_STREAM){
            $writer->save ( 'php://output' );
        }
        if($this->WRITE_ON & self::$WRITE_TO_FILE){
            if($this->file_path!=""){
                $writer->save ( $this->file_path );
            }
        }

		return;
	}

    public function setCellValue(&$sheet,$cell,$value){
        $sheet->setCellValue ( $cell, $value);
        return $sheet;
    }
}