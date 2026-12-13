<?php 

class PostCodeResponder extends DBResponder{

    public function view(){
        $krit = $_POST['kriteria'];
        $this->dbtable->addCustomKriteria(" postcode ","='$krit'");
        $total = $this->dbtable->count();
        if($total==0){
            $this->fetch_tide_postcode($krit);
        }
        return parent::view();
    }



    public function edit(){        
        $id		= $_POST['id'];
        $fulladd['full_address'] = $this->fetch_tide_id($_POST['idtide']);
        $this->getDBTable()->update($fulladd,array("id"=>$id));
		return $fulladd;
    }

    protected function fetch_tide_id($idtide){
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.tide.co/tide-backend/rest/api/v2/addresses/pca-structured/".urlencode($idtide),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);
        if ($err) {
            global $querylog;
            $querylog->addMessage("fetch_tide_id error >> ".$err);
            return "";
        } else {
            $json = json_decode($response,true);
            $data = $json['data'];

            //$flatNumber = $data['flatNumber']; 
            $buildingName = $data['buildingName']; 
            $buildingNumber = $data['buildingNumber']; 
            $street = $data['street']; 
            $city = $data['city']; 
            //$postcode = $data['postcode']; 
            $county = $data['county']; 
            //$pcaId = $data['pcaId']; 
            //$displayAddress = $data['displayAddress']; 
            //$countryCode = $data['countryCode']; 
            //$addressType = $data['addressType']; 
            //$granularity = $data['granularity']; 
            //$label = $data['label']; 
            $postCode = str_replace(" ","",$data['postCode']); 

            $full_address = $buildingName." ".$buildingNumber.", ".$street."\n".$city.", ".$county."\n".$postCode;
            return trim($full_address);
        }
    }

    protected function fetch_tide_postcode($postal){
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.tide.co/tide-backend/rest/api/v2/addresses/pca?postcode=".$postal,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            global $querylog;
            $querylog->addMessage("fetch_tide_postcode error >> ".$err);
        } else {
            $json = json_decode($response,true);
            $total = count($json['data']);
            if($total>0){
                foreach($json['data'] as $j){
                    $n = array();
                    $n['idtide']  = $j['id'];
                    $n['postcode']  = $postal;
                    $n['fake']  = 0;
                    $n['searcher']  = $postal." - ".$j['displayAddress'];
                    $this->dbtable->insert($n);
                }
            }else{
                $n = array();
                $n['idtide']  = $postal;
                $n['postcode']  = $postal;
                $n['searcher']  = $postal." - Not Found";
                $n['fake']  = 1;
                $this->dbtable->insert($n);
            }
        }
    }

}