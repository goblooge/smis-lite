<?php
require_once "menuman/function/order_status_helper.php";
require_once "menuman/function/order_status_notice.php";

class OrderHistoryResponder extends DBResponder
{

    public function command($command)
    {
        $this->response_pack = ResponsePackage::getInstance();
        if ($command == "detail") {
            $content         = $this->detail();
            $this->response_pack->updateElementHTML("#detail-loader", null, $content);
            return $this->response_pack->getPackage();
        } else if ($command == "retry_receipt") {
            $content = $this->retryReceipt();
            $this->response_pack->setContent($content);
            $this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
        } else if ($command == "check_beep") {
            $content         = $this->check_beep();
            $this->response_pack->setContent($content);
            $this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
        } else if ($command == "print_all") {
            $content         = $this->printing();
            $this->response_pack->setContent($content);
            $this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
        } else if ($command == 'save') {
            $content         = null;
            if (isset($_POST['id_clone']) && $_POST['id_clone'] != "0") {
                $content         = $this->cloning($_POST['id_clone']);
            } else {
                $content         = $this->save();
            }

            $this->response_pack->setContent($content);
            $this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
        } else {
            return parent::command($command);
        }
    }


    public function printing()
    {
        global $db;
        global $user;

        if ($_POST['command'] == "print_all") {
            $query = "SELECT * FROM mm_order WHERE DATE(ctime) = '" . date("Y-m-d") . "' AND is_auto_print = 0 ";
            if (isset($_POST['merchant_subdomain'])) {
                $query .= "AND subdomain ='" . $_POST['merchant_subdomain'] . "' ";
            } else if ($user->getPatron() == "Restaurant Owner") {
                $query .= "AND subdomain ='" . getSession("kr-subdomain-login") . "' ";
            }
            $printready = $db->get_result($query);
            $alseq = array();
            foreach ($printready as $p) {
                $_POST['id'] = $p->id;
                if (isset($_POST['printersize']) && $_POST['printersize'] == "80") {
                    $alseq[$p->id] = $this->printTextMultiSize80();
                } else {
                    $alseq[$p->id] = $this->printTextMultiSize58();
                }
            }

            $allresutl = array();
            foreach ($alseq as $key => $list) {
                foreach ($list as $l) {
                    $allresutl[] = $l;
                }
                $query = "update mm_order set is_auto_print=1 where id = '" . $key . "' ";
                $db->query($query);
            }
            return $allresutl;
        } else if ($_POST['action'] == "order_mini") {

            if (isset($_POST['is_paid']) && $_POST['is_paid'] == '1') {
                $query = "update mm_order set is_auto_print_paid=0 where id = '" . $_POST['id'] . "' ";
                $db->query($query);

                if (isset($_POST['printersize']) && $_POST['printersize'] == "80") {
                    return $this->printTextPaid80();
                } else {
                    return $this->printTextPaid58();
                }
            } else {
                $query = "update mm_order set is_auto_print=1 where id = '" . $_POST['id'] . "' ";
                $db->query($query);
                if (isset($_POST['printersize']) && $_POST['printersize'] == "80") {
                    return $this->printTextMultiSize80();
                } else {
                    return $this->printTextMultiSize58();
                }
            }
        } else if ($_POST['action'] == "order_mini_section") {

            if (isset($_POST['is_paid']) && $_POST['is_paid'] == '1') {
                $query = "update mm_order set is_auto_print_paid=0 where id = '" . $_POST['id'] . "' ";
                $db->query($query);

                if (isset($_POST['printersize']) && $_POST['printersize'] == "80") {
                    return $this->printTextPaid80();
                } else {
                    return $this->printTextPaid58();
                }
            } else {
                $query = "update mm_order set is_auto_print=1 where id = '" . $_POST['id'] . "' ";
                $db->query($query);
                if (isset($_POST['printersize']) && $_POST['printersize'] == "80") {
                    return $this->printTextMultiSize80Section();
                } else {
                    return $this->printTextMultiSize58();
                }
            }
        } else {
            if (isset($_POST['is_paid']) && $_POST['is_paid'] == '1') {
                $query = "update mm_order set is_auto_print_paid=0 where id = '" . $_POST['id'] . "' ";
                $db->query($query);
                return $this->printPDFPaid();
            } else {
                $query = "update mm_order set is_auto_print=1 where id = '" . $_POST['id'] . "' ";
                $db->query($query);
                return $this->printPDF();
            }
        }
    }

    public function save()
    {
        global $db;

        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            return array("status" => 0);
        }

        $statusName = isset($_POST['status']) ? trim((string)$_POST['status']) : "";
        $statusId = isset($_POST['status_id']) ? intval($_POST['status_id']) : 0;
        $status = menuman_resolve_order_status($db, $statusId, $statusName);

        $update = array();
        if ($status != null) {
            $update["status_id"] = $status->id;
            $update["status"] = $status->status_name;
            $update["last_status_updated_time"] = date("Y-m-d H:i:s");
        } else if ($statusName !== "") {
            if ($statusName === "Accept") {
                $statusName = "Accepted";
            } else if ($statusName === "Reject") {
                $statusName = "Rejected";
            } else if ($statusName === "Done") {
                $statusName = "Delivered";
            }
            $update["status"] = $statusName;
            $update["last_status_updated_time"] = date("Y-m-d H:i:s");
        }

        if (count($update) > 0) {
            $table = new DBTable($db, "mm_order");
            $table->update($update, array("id" => $id));
            if ($status != null) {
                menuman_send_order_status_notices($db, $id, $status);
            }
        }

        return array("status" => 1, "id" => $id);
    }

    private function f($align, $length, $text, $newline = "")
    {
        if (strlen($text) > $length) {
            $text = substr($text, 0, $length - 3) . "";
            // $text = substr($text,0,$length-3)."***";
        }
        $sisa = $length - strlen($text);
        if ($sisa < 0) {
            $sisa = 0;
        }
        if ($sisa == 0) {
            return $text . $newline;
        }
        $additonal_front = "";
        $additonal_back  = "";
        if ($align == 0) { //left
            for ($i = 0; $i < $sisa; $i++) {
                $additonal_back .= " ";
            }
        } else if ($align == 1) { //rigth
            for ($i = 0; $i < $sisa; $i++) {
                $additonal_front .= " ";
            }
        } else { //center
            $sisa_kiri = floor($sisa / 2);
            $sisa_kanan = $sisa - $sisa_kiri;
            for ($i = 0; $i < $sisa_kiri; $i++) {
                $additonal_front .= " ";
            }
            for ($i = 0; $i < $sisa_kanan; $i++) {
                $additonal_back .= " ";
            }
        }

        return  $additonal_front . $text . $additonal_back . $newline;
    }

    private function retryReceipt()
    {
        global $db;
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            $this->response_pack->setAlert(true, "Failed", "Order ID is invalid.", "alert-error");
            return array("status" => 0);
        }

        $order = new DBTable($db, "mm_order");
        $current = $order->select($id);
        if ($current == null) {
            $this->response_pack->setAlert(true, "Failed", "Order not found.", "alert-error");
            return array("status" => 0);
        }

        $order->update(array("printed" => "0"), array("id" => $id));
        $this->response_pack->setAlert(true, "Retry Queued", "Receipt has been queued for reprint.", "alert-info");
        return array("status" => 1, "id" => $id);
    }

    private function fcut($length, $text)
    {
        $asli = trim($text);
        $word = explode(" ", $asli);
        $current_length = 0;
        $result = array();
        $newchar = 0;
        foreach ($word as $w) {
            if (!isset($result[$newchar])) {
                $result[$newchar] = "";
            }

            $looped = true;
            while ($looped) {
                if ($current_length >= $length) {
                    $newchar++;
                }
                $wlen = strlen($w);
                if ($wlen < $length) {
                    if ($current_length + $wlen + 1 < $length) {
                        if ($current_length == 0) {
                            $current_length += ($wlen);
                            $result[$newchar] .= " " . $w;
                        } else {
                            $current_length += ($wlen + 1);
                            $result[$newchar] .= " " . $w;
                        }
                    } else if ($current_length + $wlen + 1 == $length) {
                        if ($current_length == 0) {
                            $result[$newchar] .= " " . $w;
                        } else {
                            $current_length += ($wlen + 1);
                            $result[$newchar] .= " " . $w;
                        }
                        $newchar++;
                        $current_length = 0;
                    } else {
                        $newchar++;
                        $result[$newchar] = " " . $w;
                        $current_length = $wlen;
                    }
                    $looped = false;
                } else if ($wlen == $length) {
                    if ($current_length == 0) {
                        $result[$newchar] = " " . $w;
                        $current_length = 0;
                        $newchar++;
                    } else {
                        $newchar++;
                        $result[$newchar] = " " . $w;
                        $newchar++;
                        $current_length = 0;
                    }
                    $looped = false;
                } else {
                    $sisa = 0;
                    if ($current_length == 0) {
                        $sisa = $wlen - $current_length;
                    } else {
                        $sisa = $wlen - $current_length - 1;
                    }
                    if ($sisa == 0) {
                        $newchar++;
                        $sub = substr($w, 0, $length);
                        $result[$newchar]  = " " . $sub;
                        $current_length = 0;
                        $w = substr($w, $length);
                    } else {
                        $sub = substr($w, 0, $sisa);
                        $result[$newchar] .= " " . $sub;
                        $w = substr($w, $sisa);
                    }
                }
            }
        }
        return $result;
    }


    private function printTextPaid80()
    {
        global $db;
        $xdata = new DBTable($db, "mm_order");
        $pd = $xdata->select($_POST['id']);

        $customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
        $phone = trim($pd->phone) != "" ? trim($pd->phone) : "No";
        $is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Un Paid";

        $fd = array();
        $fd[] = array("t" => "    PAID NOTIFICATION   \n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "_______________________\n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "        MEGAPOS        \n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "_______________________\n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "Name    : $customername\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Phone   : $phone.\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Numb    : " . $pd->number . "\n", "s" => 2, "a" => 0);
        if(trim($pd->desk)!=""){
            $fd[] = array("t" => "Desk    : " . $pd->desk . "\n", "s" => 2, "a" => 0);
        }
        $fd[] = array("t" => "Payment : $is_paid\n", "s" => 3, "a" => 0);

        $fd[] = array("t" => "_______________________________\n", "s" => 0, "a" => 0);
        $fd[] = array("t" => "\n", "s" => 3, "a" => -100);
        $fd[] = array("t" => "\n\n\n", "s" => 3, "a" => 0);
        return $fd;
    }


    private function printTextPaid58()
    {
        global $db;
        $xdata = new DBTable($db, "mm_order");
        $pd = $xdata->select($_POST['id']);

        $customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
        $phone = trim($pd->phone) != "" ? trim($pd->phone) : "No";
        $is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Un Paid";

        $fd = array();
        $fd[] = array("t" => "    PAID NOTIFICATION   \n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "_______________\n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "     MEGAPOS     \n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "_______________\n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "Name   : $customername\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Phone  : $phone.\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Numb   : " . $pd->number . "\n", "s" => 2, "a" => 0);
        if(trim($pd->desk)!=""){
            $fd[] = array("t" => "Desk   : " . $pd->desk . "\n", "s" => 2, "a" => 0);
        }
        $fd[] = array("t" => "Payment: $is_paid\n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "_______________________________\n", "s" => 0, "a" => 0);
        $fd[] = array("t" => "\n", "s" => 3, "a" => -100);
        $fd[] = array("t" => "\n\n\n", "s" => 3, "a" => 0);
        return $fd;
    }





    private function printTextMultiSize58()
    {
        global $db;
        $xdata = new DBTable($db, "mm_order");
        $pd = $xdata->select($_POST['id']);

        $customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
        $phone = trim($pd->phone) != "" ? trim($pd->phone) : "No";
        $is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Not Paid";

        $fd = array();
        //$fd[] = array("t"=>"1234567890abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQR\n","s"=>0,"a"=>0); //64
        //$fd[] = array("t"=>"1234567890abcdefghijklmnopqrstuvwxyz1234567890AB\n","s"=>1,"a"=>0); //48
        //$fd[] = array("t"=>"1234567890abcdefghijklmn\n","s"=>2,"a"=>0);//24
        //$fd[] = array("t"=>"1234567890abcdefghijklmn\n","s"=>3,"a"=>0);//16\
        //$fd[] = array("t"=>"\n\n\n","s"=>0,"a"=>0); //42

        $fd[] = array("t" => "         MEGAPOS        \n", "s" => 3, "a" => 0);
        $fd[] = array("t" => "\n", "s" => 3, "a" => 0);

        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);
        $fd[] = array("t" => "Name   : $customername\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Phone  : $phone.\n", "s" => 2, "a" => 0);
        if(trim($pd->desk)!=""){
            $fd[] = array("t" => "Desk   : " . $pd->desk . "\n", "s" => 2, "a" => 0);
        }
        $fd[] = array("t" => "Payment: $is_paid\n", "s" => 3, "a" => 0);

        if ($pd->dine_pick_delivery == "delivery") {
            $fd[] = array("t" => "Address : \n", "s" => 2, "a" => 0);
            $fd[] = array("t" => " " . $pd->delivery . "\n", "s" => 0, "a" => 0);
        }

        $type = $pd->dine_pick_delivery == "" ? "Shop" : $pd->dine_pick_delivery;

        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);
        $fd[] = array("t" => "Type     : " . $type . "\n", "s" => 2, "a" => 0);
        $fd[] = array("t" => "Order No.: " . $pd->number . "\n", "s" => 2, "a" => 0);
        //$fd[] = array("t"=>$this->f(2,20,$pd->service,"\n"),"s"=>2,"a"=>0);
        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);

        $fd[] = array("t" => "\n", "s" => 3, "a" => 0);
        if ($pd->service == "Scheduled") {
            $fd[] = array("t" => $this->f(2, 16, "Scheduled : " . ArrayAdapter::format("date h:i A", $pd->delivery), "\n"), "s" => 3, "a" => 0);
        } else {
            $fd[] = array("t" => $this->f(2, 16, "Soon As", "\n"), "s" => 3, "a" => 0);
        }
        //$fd[] = array("t"=>"_______________\n","s"=>2,"a"=>0);
        //$fd[] = array("t"=>"Item    Q  Price\n","s"=>3,"a"=>0);

        $detail = new DBTable($db, "mm_order_detail");
        $detail->setFetchMethode(DBTable::$ARRAY_FETCH);
        $detail->setShowAll(true);
        $detail->addCustomKriteria("order_id", "='" . $_POST['id'] . "'");
        $cart_detail = $detail->getData();
        $total_item = 0;
        foreach ($cart_detail as $c) {
            $fd[] = array("t" => " - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            //PENULISAN JUDUL TITLE
            $res = $this->fcut(10, $c['item_qty'] . "x " . $c['item_base_name']);
            $first = true;
            foreach ($res as $r) {
                $r = $this->f(0, 10, $r);
                if ($first) {
                    $first = false;
                    $fd[] = array("t" => $r, "s" => 3, "a" => 0);
                    $fd[] = array("t" => $this->f(1, 6, $c['item_total'], "\n"), "s" => 3, "a" => 0);
                } else {
                    $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                }
            }

            $c['item_variant'] = trim(str_replace($c['item_base_name'], "", $c['item_variant'])); //membersihkan nama base item dari variant

            //penulisan variant
            if (trim($c['item_variant']) != "") {
                $res = $this->fcut(8, $c['item_variant']);
                $first = true;
                foreach ($res as $r) {
                    if ($first) {
                        $r = $this->f(0, 10, "* " . $r);
                        $first = false;
                        $fd[] = array("t" => $r, "s" => 3, "a" => 0);
                        //$fd[] = array("t"=>$this->f(2,4,$c['item_qty']==1?"":$c['item_qty']),"s"=>1,"a"=>0);
                        $fd[] = array("t" => $this->f(1, 6, $c['item_price'] == 0 ? "" : $c['item_price'], "\n"), "s" => 3, "a" => 0);
                    } else {
                        $r = $this->f(0, 10, "  " . $r);
                        $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                    }
                }
                $fd[] = array("t" => "\n\n", "s" => 3, "a" => 0);
            }


            $detail_modifier = json_decode($c['item_modifier'], true);
            $mdx = array();
            foreach ($detail_modifier as $md) {
                $group_name = $md['group_name'];
                if (!isset($mdx[$group_name])) {
                    $mdx[$group_name] = array();
                }
                $mdx[$group_name][] = $md;
            }

            foreach ($mdx as $title => $lmod) {

                $res = $this->fcut(16, $title . " : ");
                $first = true;
                foreach ($res as $r) {
                    $r = $this->f(0, 16, $r);
                    $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                }

                foreach ($lmod as $mod) {
                    $modname = $mod['name'];
                    if (intval($mod['modqty']) > 1) {
                        $modname = $mod['name'] . " x" . $mod['modqty'];
                    }
                    $res = $this->fcut(16, $modname);
                    $first = true;
                    foreach ($res as $r) {
                        if ($first) {
                            $r = $this->f(0, 10, "* " . $r);
                            $first = false;
                            $fd[] = array("t" => $r, "s" => 3, "a" => 0);
                            //$fd[] = array("t"=>$this->f(2,4,$mod['modqty']==1?"":$mod['modqty']),"s"=>1,"a"=>0);
                            $fd[] = array("t" => $this->f(1, 6, $mod['price'] == 0 ? "" : $mod['price'], "\n"), "s" => 3, "a" => 0);
                        } else {
                            $r = $this->f(0, 10, "  " . $r);
                            $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                        }
                    }
                }
                $fd[] = array("t" => "\n\n", "s" => 3, "a" => 0);
            }

            //$fd[] = array("t"=>$this->f(0,6,"Total"),"s"=>3,"a"=>0);
            //$fd[] = array("t"=>$this->f(1,10,($c['item_price']*$c['item_qty']),"\n"),"s"=>3,"a"=>0);
            if (trim($c['note']) != "") {
                $fd[] = array("t" => $this->f(0, 16, "Note : ", "\n"), "s" => 2, "a" => 0);
                $fd[] = array("t" => $c['note'] . "\n", "s" => 3, "a" => 0);
            }
            //$fd[] = array("t"=>"_______________________________\n","s"=>0,"a"=>0);
            $total_item += $c['item_qty'];
        }

        $fd[] = array("t" => " - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        $fd[] = array("t" => $this->f(0, 7, "TOTAL: "), "s" => 3, "a" => 0);
        $fd[] = array("t" => $this->f(1, 9, "GBP " . number_format($pd->total, 2), "\n"), "s" => 3, "a" => 0);
        $fd[] = array("t" => " \n", "s" => 1, "a" => 0);
        $fd[] = array("t" => $this->f(0, 7, "ITEM : "), "s" => 3, "a" => 0);
        $fd[] = array("t" => $this->f(1, 9, $total_item, "\n"), "s" => 3, "a" => 0);
        $fd[] = array("t" => " - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        $fd[] = array("t" => "\n", "s" => 3, "a" => -100);
        $fd[] = array("t" => "\n\n\n", "s" => 3, "a" => 0);
        return $fd;
    }




    private function printTextMultiSize80()
    {
        global $db;
        $xdata = new DBTable($db, "mm_order");
        $pd = $xdata->select($_POST['id']);

        $customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
        $phone = trim($pd->phone) != "" ? trim($pd->phone) : "No";
        $is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Not Paid";

        $fd = array();
        //$fd[] = array("t"=>"1234567890abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQR\n","s"=>0,"a"=>0); //64
        //$fd[] = array("t"=>"1234567890abcdefghijklmnopqrstuvwxyz1234567890AB\n","s"=>1,"a"=>0); //48
        //$fd[] = array("t"=>"1234567890abcdefghijklmn\n","s"=>2,"a"=>0);//24
        //$fd[] = array("t"=>"1234567890abcdefghijklmn\n","s"=>3,"a"=>0);//24\
        //$fd[] = array("t"=>"\n\n\n","s"=>0,"a"=>0); //42

        // $fd[] = array("t"=>"         MEGAPOS        \n","s"=>3,"a"=>0);
        // $fd[] = array("t"=>"         MEGAPOS        \n","s"=>9,"a"=>0);
        // $fd[] = array("t"=>"         MEGAPOS        \n","s"=>13,"a"=>0);
        // $fd[] = array("t"=>"         MEGAPOS        \n","s"=>15,"a"=>0);
        // $fd[] = array("t"=>"         MEGAPOS        \n","s"=>17,"a"=>0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        // $result[] = array("t"=>f(2,24,ArrayAdapter::format("date d M Y",date("Y-m-d")),"\n\n\n\n"),"s"=>3,"a"=>0);

        $fd[] = array("t" => $this->f(2, 24, "MEGAPOS", "\n"), "s" => 17, "a" => 0);

        // $fd[] = array("t"=>"\n","s"=>3,"a"=>0);
        $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);

        $fd[] = array("t" => "Name   : ", "s" => 9, "a" => 0);
        $fd[] = array("t" => "" . $customername . "\n\n", "s" => 9, "a" => 0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        $fd[] = array("t" => "Phone  : ", "s" => 9, "a" => 0);
        $fd[] = array("t" => "" . $phone . "\n\n", "s" => 9, "a" => 0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);

        if ($pd->dine_pick_delivery == "delivery") {
            $fd[] = array("t" => "Address: ", "s" => 9, "a" => 0);
            $fd[] = array("t" => "" . $pd->delivery . "\n\n", "s" => 9, "a" => 0);
        }

        $type = $pd->dine_pick_delivery == "" ? "Shop" : $pd->dine_pick_delivery;

        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);
        $fd[] = array("t" => "Type   : ", "s" => 9, "a" => 0);
        $fd[] = array("t" => "" . $type . "\n\n", "s" => 9, "a" => 0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        $fd[] = array("t" => "Order #: ", "s" => 9, "a" => 0);
        $fd[] = array("t" => "" . $pd->number . "\n\n", "s" => 9, "a" => 0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        //$fd[] = array("t"=>$this->f(2,20,$pd->service,"\n"),"s"=>2,"a"=>0);
        //$fd[] = array("t"=>"________________\n","s"=>3,"a"=>0);

        $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        if ($pd->service == "Scheduled") {
            $fd[] = array("t" => $this->f(2, 24, "Scheduled : " . ArrayAdapter::format("date h:i A", $pd->delivery), "\n"), "s" => 13, "a" => 0);
        } else {
            $fd[] = array("t" => $this->f(2, 24, "Soon As", "\n"), "s" => 13, "a" => 0);
        }
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        //$fd[] = array("t"=>"_______________\n","s"=>2,"a"=>0);
        //$fd[] = array("t"=>"Item    Q  Price\n","s"=>3,"a"=>0);

        $detail = new DBTable($db, "mm_order_detail");
        $detail->setFetchMethode(DBTable::$ARRAY_FETCH);
        $detail->setShowAll(true);
        $detail->addCustomKriteria("order_id", "='" . $_POST['id'] . "'");
        $cart_detail = $detail->getData();
        $total_item = 0;
        foreach ($cart_detail as $c) {


            $item_id = intval($c['item_id']);
            $variant_id = intval($c['variant_id']);

            $query = "SELECT * FROM mm_variant WHERE id=$variant_id AND prop!='del' ";
            $mm_variant = $db->get_row($query);
            $variant_name = $mm_variant->name;

            $query = "SELECT * FROM mm_item WHERE id=$item_id AND prop!='del' ";
            $mm_item = $db->get_row($query);
            $item_des = $mm_item->image_text;
            $item_base_name = $mm_item->name;

            // if($mm_item->is_single_variant){
            //     $variant_name='';
            // }

            $query = "SELECT * FROM mm_category WHERE id=$mm_item->category_id AND prop!='del' ";
            $mm_category = $db->get_row($query);

            if ($mm_category->show_desc) {
                $item_base_name = $item_des;
            }


            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);

            //START TITLE OF THE ITEM
            $res = $this->fcut(17, $c['item_qty'] . "x " . $variant_name . ", " . $item_base_name . "");
            $first = true;
            foreach ($res as $r) {
                if ($first) {
                    $first = false;
                    $r = $this->f(0, 18, $r);
                    $fd[] = array("t" => $r, "s" => 13, "a" => 0);
                    $fd[] = array("t" => $this->f(1, 6, number_format($c['item_base_price'] * $c['item_qty'], 2), "\n"), "s" => 13, "a" => 0);
                } else {
                    // $r = $this->f(0,24,"  ".$r);
                    $fd[] = array("t" => $r . "\n", "s" => 13, "a" => 0);
                }
            }
            $fd[] = array("t" => "\n", "s" => 3, "a" => 0);
            //END TITLE OF THE ITEM

            //START VARIANT NAME
            /** 
            $c['item_variant'] = trim(str_replace($c['item_base_name'],"",$c['item_variant'])); //membersihkan nama base item dari variant
            if(trim($c['item_variant'])!=""){
                $res = $this->fcut(16,$c['item_variant']);
                $first = true;
                foreach($res as $r){                
                    if($first){
                        $fd[] = array("t"=>"\n","s"=>3,"a"=>0);
                        $r = $this->f(0,18,"* ".$r);
                        $first = false;
                        $fd[] = array("t"=>$r,"s"=>13,"a"=>0);
                        //$fd[] = array("t"=>$this->f(2,4,$c['item_qty']==1?"":$c['item_qty']),"s"=>1,"a"=>0);
                        $fd[] = array("t"=>$this->f(1,6,$c['item_price']==0?"":$c['item_price'],"\n"),"s"=>3,"a"=>0);
                    }else{
                        $r = $this->f(0,18,"  ".$r);
                        $fd[] = array("t"=>$r."\n","s"=>3,"a"=>0);
                    }
                }
                $fd[] = array("t"=>"\n","s"=>3,"a"=>0);
                // $fd[] = array("t"=>"\n\n","s"=>3,"a"=>0);
            }
             */
            //END VARIANT NAME


            //START GROUP MODIFIER
            $detail_modifier = json_decode($c['item_modifier'], true);
            $mdx = array();
            foreach ($detail_modifier as $md) {
                $group_name = $md['group_name'];
                if (!isset($mdx[$group_name])) {
                    $mdx[$group_name] = array();
                }
                $mdx[$group_name][] = $md;
            }

            //START FOR EACH MODIFIER
            foreach ($mdx as $title => $lmod) {

                //this is where $title is actually the group modifier name 
                $first = true;
                /** this is code group modifier name
                 * 
                    $res = $this->fcut(18,$title." : ");
                    foreach($res as $r){
                        $r = $this->f(0,18,$r);
                        $fd[] = array("t"=>$r."\n","s"=>3,"a"=>0);
                    }
                 */

                foreach ($lmod as $mod) {
                    $modname = $mod['name'];
                    if (intval($mod['modqty']) > 1) {
                        $modname = $mod['name'] . " x" . $mod['modqty'];
                    }
                    $res = $this->fcut(16, $modname);
                    $first = true;
                    foreach ($res as $r) {
                        if ($first) {
                            $r = $this->f(0, 18, "* " . $r);
                            $first = false;
                            $fd[] = array("t" => $r, "s" => 3, "a" => 0);
                            $fd[] = array("t" => $this->f(1, 6, $mod['price'] == 0 ? "" : number_format($mod['price'], 2), "\n"), "s" => 3, "a" => 0);
                        } else {
                            $r = $this->f(0, 18, "  " . $r);
                            $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                        }
                    }
                }
                $fd[] = array("t" => "\n", "s" => 3, "a" => 0);
                // $fd[] = array("t"=>"\n\n","s"=>3,"a"=>0);
            }
            //START FOR EACH MODIFIER

            //END  GROUP MODIFIER

            //$fd[] = array("t"=>$this->f(0,6,"Total"),"s"=>3,"a"=>0);
            //$fd[] = array("t"=>$this->f(1,10,($c['item_price']*$c['item_qty']),"\n"),"s"=>3,"a"=>0);
            if (trim($c['note']) != "") {
                $fd[] = array("t" => $this->f(0, 16, "Note : ", "\n"), "s" => 3, "a" => 0);
                $fd[] = array("t" => trim($c['note']) . "\n", "s" => 3, "a" => 0);
            }
            //$fd[] = array("t"=>"_______________________________\n","s"=>0,"a"=>0);
            $total_item += $c['item_qty'];
        }

        $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        $fd[] = array("t" => $this->f(0, 7, "TOTAL: "), "s" => 3, "a" => 0);
        $fd[] = array("t" => $this->f(1, 17, "GBP " . number_format($pd->total, 2), "\n\n"), "s" => 3, "a" => 0);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        $fd[] = array("t" => $this->f(0, 7, "ITEM : "), "s" => 3, "a" => 0);
        $fd[] = array("t" => $this->f(1, 17, $total_item, "\n"), "s" => 3, "a" => 0);
        $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
        $fd[] = array("t" => "Payment :  $is_paid\n", "s" => 18, "a" => 0);
        $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n\n\n", "s" => 0, "a" => 0);
        $fd[] = array("t" => $this->f(2, 24, "Thank You!", "\n\n"), "s" => 17, "a" => 0);
        $fd[] = array("t" => $this->f(2, 48, $pd->ctime), "s" => 2, "a" => 0);
        $fd[] = array("t" => "", "s" => 0, "a" => -100);
        $fd[] = array("t" => "", "s" => 1, "a" => -100);
        // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
        //$fd[] = array("t"=>"\n\n\n","s"=>3,"a"=>0); // it will make Megapos On Right Top
        return $fd;
    }
    private function printTextMultiSize80Section()
    {
        global $db;

        $mm_printer = new DBTable($db, "mm_printer");
        $mm_printer->setFetchMethode(DBTable::$ARRAY_FETCH);
        $mm_printer->setShowAll(true);
        // $mm_printer->addCustomKriteria(" prop "," != del ");
        $printer_detail = $mm_printer->getData();
        // print_r($printer_detail);
        $final = array();
        foreach ($printer_detail as $printer) {

            $xdata = new DBTable($db, "mm_order");
            $pd = $xdata->select($_POST['id']);

            $customername = trim($pd->name) != "" ? trim($pd->name) : "No Name";
            $phone = trim($pd->phone) != "" ? trim($pd->phone) : "No";
            $is_paid = trim($pd->is_paid) == "1" ? "Paid" : "Not Paid";

            $fd = array();

            $fd[] = array("t" => $this->f(2, 24, "MEGAPOS", "\n\n"), "s" => 17, "a" => 0);
            // $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            $fd[] = array("t" => $this->f(2, 32, "Order #: " . $pd->number, "\n"), "s" => 18, "a" => 0);
            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            $fd[] = array("t" => $this->f(2, 32, ucwords($pd->service), "\n"), "s" => 18, "a" => 0);
            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            if ($pd->delivery != "") {
                $fd[] = array("t" => $this->f(2, 24, "Scheduled : " . ArrayAdapter::format("date h:i A", $pd->delivery), "\n"), "s" => 13, "a" => 0);
            } else {
                $fd[] = array("t" => $this->f(2, 24, "Soon As", "\n"), "s" => 13, "a" => 0);
            }

            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);


            $fd[] = array("t" => "Name   : ", "s" => 9, "a" => 0);
            $fd[] = array("t" => "" . $customername . "\n\n", "s" => 9, "a" => 0);

            $fd[] = array("t" => "Phone  : ", "s" => 9, "a" => 0);
            $fd[] = array("t" => "" . $phone . "\n\n", "s" => 9, "a" => 0);


            if ($pd->pickup != "") {
                $fd[] = array("t" => "Address:", "s" => 9, "a" => 0);
                // $fd[] = array("t" => "" . $pd->pickup . "\n\n", "s" => 9, "a" => 0);

                $res = $this->fcut(15, $pd->pickup);
                $first = true;
                foreach ($res as $r) {
                    if ($first) {
                        $first = false;
                        $r = $this->f(0, 14, $r);
                        $fd[] = array("t" => $r . "\n", "s" => 9, "a" => 0);
                    } else {
                        $r = $this->f(0, 14, $r);
                        $fd[] = array("t" => "        " . $r . "\n", "s" => 9, "a" => 0);
                    }
                }
            }

            // $type = ucwords($pd->service);


            // $fd[] = array("t" => "Type   : ", "s" => 9, "a" => 0);
            // $fd[] = array("t" => "" . $type . "\n\n", "s" => 9, "a" => 0);

            // $fd[] = array("t" => "Order #: ", "s" => 9, "a" => 0);
            // $fd[] = array("t" => "" . $pd->number . "\n\n", "s" => 9, "a" => 0);


            

            $detail = new DBTable($db, "mm_order_detail");
            $detail->setFetchMethode(DBTable::$ARRAY_FETCH);
            $detail->setShowAll(true);
            $detail->addCustomKriteria("order_id", "='" . $_POST['id'] . "'");
            $cart_detail = $detail->getData();
            $total_item = 0;
            $item_count = 0;
            foreach ($cart_detail as $c) {


                $item_id = intval($c['item_id']);
                $variant_id = intval($c['variant_id']);

                $query = "SELECT * FROM mm_variant WHERE id=$variant_id AND prop!='del' ";
                $mm_variant = $db->get_row($query);
                $variant_name = $mm_variant->name;

                $query = "SELECT * FROM mm_item WHERE id=$item_id AND prop!='del' ";
                $mm_item = $db->get_row($query);
                $item_des = $mm_item->image_text;
                $item_base_name = $mm_item->name;

                // if($mm_item->is_single_variant){
                //     $variant_name='';
                // }

                // if(in_array($mm_item->category_id,$printer->category_used)){
                //     continue;
                // }
                $cat_used = json_decode($printer['category_used'], true);
                $check = false;
                foreach ($cat_used as $cat_u) {
                    if (intval($cat_u) == $mm_item->category_id) {
                        $check = true;
                        break;
                    }
                }
                if (!$check) {
                    continue;
                }

                $query = "SELECT * FROM mm_category WHERE id=$mm_item->category_id AND prop!='del' ";
                $mm_category = $db->get_row($query);

                if ($mm_category->show_desc) {
                    $item_base_name = $item_des;
                }


                $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);

                //START TITLE OF THE ITEM
                $res = $this->fcut(17, $c['item_qty'] . "x " . $variant_name . ", " . $item_base_name . "");
                $first = true;
                foreach ($res as $r) {
                    if ($first) {
                        $first = false;
                        $r = $this->f(0, 18, $r);
                        $fd[] = array("t" => $r, "s" => 13, "a" => 0);
                        $fd[] = array("t" => $this->f(1, 6, number_format($c['item_base_price'] * $c['item_qty'], 2), "\n"), "s" => 13, "a" => 0);
                    } else {
                        // $r = $this->f(0,24,"  ".$r);
                        $fd[] = array("t" => $r . "\n", "s" => 13, "a" => 0);
                    }
                }
                $fd[] = array("t" => "\n", "s" => 3, "a" => 0);
                //END TITLE OF THE ITEM




                //START GROUP MODIFIER
                $detail_modifier = json_decode($c['item_modifier'], true);
                $mdx = array();
                foreach ($detail_modifier as $md) {
                    $group_name = $md['group_name'];
                    if (!isset($mdx[$group_name])) {
                        $mdx[$group_name] = array();
                    }
                    $mdx[$group_name][] = $md;
                }

                //START FOR EACH MODIFIER
                foreach ($mdx as $title => $lmod) {

                    //this is where $title is actually the group modifier name 
                    $first = true;


                    foreach ($lmod as $mod) {
                        $modname = $mod['name'];
                        if (intval($mod['modqty']) > 1) {
                            $modname = $mod['name'] . " x" . $mod['modqty'];
                        }
                        $res = $this->fcut(16, $modname);
                        $first = true;
                        foreach ($res as $r) {
                            if ($first) {
                                $r = $this->f(0, 18, "* " . $r);
                                $first = false;
                                $fd[] = array("t" => $r, "s" => 3, "a" => 0);
                                $fd[] = array("t" => $this->f(1, 6, $mod['price'] == 0 ? "" : number_format($mod['price'], 2), "\n"), "s" => 3, "a" => 0);
                            } else {
                                $r = $this->f(0, 18, "  " . $r);
                                $fd[] = array("t" => $r . "\n", "s" => 3, "a" => 0);
                            }
                        }
                    }
                    $fd[] = array("t" => "\n", "s" => 3, "a" => 0);
                    // $fd[] = array("t"=>"\n\n","s"=>3,"a"=>0);
                }
                //START FOR EACH MODIFIER

                //END  GROUP MODIFIER


                if (trim($c['note']) != "") {
                    $fd[] = array("t" => $this->f(0, 16, "Note : ", "\n"), "s" => 3, "a" => 0);
                    $fd[] = array("t" => trim($c['note']) . "\n", "s" => 3, "a" => 0);
                }
                //$fd[] = array("t"=>"_______________________________\n","s"=>0,"a"=>0);
                $total_item += $c['item_qty'];
                $item_count++;
            }
            if (!$item_count > 0) {
                continue;
            }

            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            // $fd[] = array("t"=>"\n","s"=>0,"a"=>0);
            $fd[] = array("t" => $this->f(0, 7, "ITEM : "), "s" => 3, "a" => 0);
            $fd[] = array("t" => $this->f(1, 17, $total_item, "\n"), "s" => 3, "a" => 0);
           
            $fd[] = array("t" => $this->f(0, 7, "TOTAL: "), "s" => 3, "a" => 0);
            $fd[] = array("t" => $this->f(1, 17, "GBP " . number_format($pd->total, 2), "\n\n"), "s" => 3, "a" => 0);
           
            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
            $fd[] = array("t" => "Payment :  $is_paid\n", "s" => 18, "a" => 0);
            if ($pd->note != "") {
                $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
                // $fd[] = array("t" => "Delivery Not :  $pd->note\n", "s" => 3, "a" => 0);
                $res = $this->fcut(48, "Delivery Note : " . $pd->note);
                $first = true;
                foreach ($res as $r) {
                    if ($first) {
                        $first = false;
                        $r = $this->f(0, 48, $r);
                        $fd[] = array("t" => $r . "\n", "s" => 2, "a" => 0);
                    } else {
                        $r = $this->f(0, 48, $r);
                        $fd[] = array("t" => " ".$r . "\n", "s" => 2, "a" => 0);
                    }
                }
            }
            $fd[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n\n\n", "s" => 0, "a" => 0);
            $fd[] = array("t" => $this->f(2, 24, "Thank You!", "\n\n"), "s" => 17, "a" => 0);
            $fd[] = array("t" => $this->f(2, 48, $pd->ctime), "s" => 2, "a" => 0);
            $fd[] = array("t" => "", "s" => 0, "a" => -100);
            // $fd[] = array("t" => "", "s" => 1, "a" => -100);

            $final[] = array("printer" => $printer['name'], "data" => $fd);
        }
        return $final;

        // return $fd;

    }

    private function printPlainText()
    {
        global $db;
        $xdata = new DBTable($db, "mm_order");
        $payment_data = (array) $xdata->select($_POST['id']);

        require_once "smis-base/class/TableText.php";
        $tt = new TableText(28, 2);
        $tt->setColumnLength(0, 6);
        $tt->setColumnLength(1, 22);

        $tt->addColumn(getSettings($db, "smis_autonomous_title", ""), 2, "center");
        $tt->commit("header");
        $tt->addColumn(getSettings($db, "smis_autonomous_contact", ""), 2, "center");
        $tt->commit("header");
        $tt->addColumn("Time", 1);
        $tt->addColumn(trim(ArrayAdapter::format("date m/d/Y g:i A", date("Y-m-d H:i"))), 1);
        $tt->commit("header");
        $tt->addColumn("Number", 1);
        $tt->addColumn("#" . $payment_data['id'], 1);
        $tt->commit("header");

        $tt->addColumn("Total", 1);
        $tt->addColumn(ArrayAdapter::format("only-money GBP", $payment_data['total']), 1, "right");
        $tt->commit("header");

        $tt->addColumn("ITEMS", 2, "center");
        $tt->commit("header");

        $tt->initColumnBase(28, 2);
        $tt->setColumnLength(0, 20);
        $tt->setColumnLength(1, 8);

        $detail = new DBTable($db, "mm_order_detail");
        $detail->setFetchMethode(DBTable::$ARRAY_FETCH);
        $detail->setShowAll(true);
        $detail->addCustomKriteria("order_id", "='" . $_POST['id'] . "'");
        $cart_detail = $detail->getData();

        $no = 0;
        foreach ($cart_detail as $c) {
            $tt->addColumn($c['item_name'], 1);
            $tt->addColumn(ArrayAdapter::format("only-money GBP", $c['item_price']) . " x " . $c['item_qty'], 1);
            $tt->commit("body");

            if (trim($c['note']) != "") {
                $tt->addColumn(trim($c['note']), 3);
                $tt->commit("body");
                $tt->addLine("body");
            }
        }
        $tt->addColumn("Thank You", 2, "center");
        $tt->commit("footer");
        return $tt->getText() . "\n\n";
    }

    private function printPDFPaid()
    {
        global $db;
        $filename = "smis-temp/paid_" . $_POST['id'] . ".pdf";
        $mm_order = new DBTable($db, "mm_order");
        $korder = $mm_order->select($_POST['id']);

        if (!file_exists($filename)) {

            //need create new file
            $tp = new TablePrint("receipt_print");
            $tp->addColumn("<h3>Mega POS</h3>", 5, 1, null, null, "center")
                ->commit("header");
            $tp->addColumn("<h5>Paid Notification</h5>", 5, 1, null, null, "btom center")
                ->commit("header");

            $tp->addColumn("Time", 2, 1)
                ->addColumn(ArrayAdapter::format("date m/d/Y g:i A", date("Y-m-d H:i")), 3, 1)
                ->commit("header");
            $tp->addColumn('Number', 2, 1)
                ->addColumn("#" . $korder->number, 3, 1)
                ->commit("header");
            $tp->addColumn('Price', 2, 1)
                ->addColumn(ArrayAdapter::format("only-money", $korder->total), 3, 1)
                ->commit("header");
            if(trim($korder->desk)!=""){
                $tp->addColumn('Desk', 2, 1)
                    ->addColumn($korder->desk, 3, 1)
                    ->commit("header");
            }
            $tp->addColumn('Payment', 2, 1)
                ->addColumn($korder->is_paid == "1" ? "Paid" : "Not Paid", 3, 1)
                ->commit("header");

            require_once "smis-libs-out/mpdf-7.1.0/vendor/autoload.php";
            $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => [80, 400]]);
            $stylesheet = file_get_contents('menuman/resource/css/success-test.css');
            $mpdf->WriteHTML($stylesheet, 1);
            $mpdf->WriteHTML("<html><body>" . $tp->getHtml() . "</body><html>");
            $mpdf->showImageErrors = true;
            $mpdf->Output($filename, "F");
            //return get_base_url()."/".$filename;
        }

        $fullfile = get_base_url() . $filename;
        $r = ResponsePackage::getInstance();

        $owner = new DBTable($db, "mm_owner");
        $ow = $owner->select(array("subdomain" => $korder->subdomain));
        $machine_server = $ow->machine_server == "" ? "http://localhost:8082/" : $ow->machine_server;
        $machine_code = $ow->machine_code == "" ? "1234567890" : $ow->machine_code;

        $timestamp = date("Y-m-d H:i:s");
        $tk = MD5($timestamp . "#" . $machine_code);
        $path = $machine_server . "?authdate=" . urlencode($timestamp) . "&&authtoken=" . $tk . "&&request=print_pdf&&urlpath=" . urlencode($fullfile);

        $r->setLink(true, $path, array(), ResponsePackage::$LINK_TYPE_POST);
        return null;
    }

    private function printPDF()
    {
        global $db;
        $pdata = new DBTable($db, "mm_stripe_payment");
        $payment_data = (array) $pdata->select(array("id_order" => $_POST['id']));
        $random_id = $payment_data['random_id'];
        $filename = "smis-temp/$random_id.pdf";
        $mm_order = new DBTable($db, "mm_order");
        $korder = $mm_order->select($_POST['id']);
        if (!file_exists($filename)) {
            $filename = "smis-temp/o_" . $_POST['id'] . ".pdf";

            //need create new file
            $tp = new TablePrint("receipt_print");
            $tp->addColumn("<h3>Mega POS</h3>", 5, 1, null, null, "center")
                ->commit("header");
            $tp->addColumn("<h5>Shop order</h5>", 5, 1, null, null, "btom center")
                ->commit("header");

            $tp->addColumn("Time", 2, 1)
                ->addColumn(ArrayAdapter::format("date m/d/Y g:i A", date("Y-m-d H:i")), 3, 1)
                ->commit("header");
            $tp->addColumn('Number', 2, 1)
                ->addColumn("#" . $korder->number, 3, 1)
                ->commit("header");
            $tp->addColumn('Price', 2, 1)
                ->addColumn(ArrayAdapter::format("only-money", $korder->total), 3, 1)
                ->commit("header");
            if(trim($korder->desk)!=""){
                $tp->addColumn('Desk', 2, 1)
                    ->addColumn($korder->desk, 3, 1)
                    ->commit("header");
            }
            $tp->addColumn('Payment', 2, 1)
                ->addColumn($korder->is_paid == "1" ? "Paid" : "Not Paid", 3, 1)
                ->commit("header");

            $tp->addColumn("<h5>ITEMS</h5>", 3, 1, null, null, "receipt_title center");
            $tp->addColumn("<h5>Qty</h5>", 1, 1, null, null, "receipt_title center");
            $tp->addColumn("<h5>Price</h5>", 1, 1, "body", null, "receipt_title center");

            $mm_detail = new DBTable($db, "mm_order_detail");
            $mm_detail->addCustomKriteria(" order_id ", " = " . $_POST['id'] . " ");
            $mm_detail->addCustomKriteria(" prop ", " != del ");
            $mm_detail->setShowAll(true);
            $detail = $mm_detail->getData();

            $no = 0;
            foreach ($detail as $c) {
                $tp->addColumn(++$no . ".", 1, 1, null, null, "item")
                    ->addColumn($c->item_base_name, 2, 1, null, null, "item bold")
                    ->addColumn($c->item_qty, 1, 1, null, null, "item")
                    //->addColumn(ArrayAdapter::format("only-money", $c->item_total), 1,1,null,null,"right item")
                    ->addColumn("", 1, 1, null, null, "right item")
                    ->commit("body");
                $name_variant = str_replace($c->item_base_name, "", $c->item_variant);
                $tp->addColumn("", 1)
                    ->addColumn("<i>" . $name_variant . "</i>", 2, 1, null, null, "variant")
                    ->addColumn("", 1)
                    ->addColumn(ArrayAdapter::format("only-money", $c->item_base_price), 1, 1, null, null, "right variant")
                    ->commit("body");

                $modifier = json_decode($c->item_modifier, true);
                foreach ($modifier as $m) {
                    $tp->addColumn("", 1);
                    $tp->addColumn($m['name'], 2);
                    $tp->addColumn($m['modqty'] == "1" ? "" : $m['modqty'], 1);
                    $tp->addColumn(ArrayAdapter::format("only-money", $m['price'] * $m['modqty']), 1, 1, null, null, "right ");
                    $tp->commit("body");
                }

                if (trim($c->note) != "") {
                    $tp->addColumn("Note", 5, 1, "body")
                        ->addColumn($c->note, 5, 1, "body")
                        ->addColumn("&nbsp;", 5, 1, "body");
                }
            }

            $tp->addColumn("Thank You", 5, 1, null, null, "title btom btop")
                ->commit("footer");


            require_once "smis-libs-out/mpdf-7.1.0/vendor/autoload.php";
            $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => [80, 400]]);
            $stylesheet = file_get_contents('menuman/resource/css/success-test.css');
            $mpdf->WriteHTML($stylesheet, 1);
            $mpdf->WriteHTML("<html><body>" . $tp->getHtml() . "</body><html>");
            $mpdf->showImageErrors = true;
            $mpdf->Output($filename, "F");
            //return get_base_url()."/".$filename;
        } else {
            /*
            require_once "smis-base/class/PrintSpooler.php";
            $p = PrintSpooler::getInstance($db);            
            $p->addPrintJob(get_base_url()."/".$filename,"receipt");
            $this->response_pack->setAlert(true,"Print Success",$random_id.".pdf file sending to printer !!!","alert-info");  
            return null; */
            //return get_base_url()."/".$filename;
        }

        $fullfile = get_base_url() . $filename;
        $r = ResponsePackage::getInstance();

        $owner = new DBTable($db, "mm_owner");
        $ow = $owner->select(array("subdomain" => $korder->subdomain));
        $machine_server = $ow->machine_server == "" ? "http://localhost:8082/" : $ow->machine_server;
        $machine_code = $ow->machine_code == "" ? "1234567890" : $ow->machine_code;

        $timestamp = date("Y-m-d H:i:s");
        $tk = MD5($timestamp . "#" . $machine_code);
        $path = $machine_server . "?authdate=" . urlencode($timestamp) . "&&authtoken=" . $tk . "&&request=print_pdf&&urlpath=" . urlencode($fullfile);

        $r->setLink(true, $path, array(), ResponsePackage::$LINK_TYPE_POST);
        return null;
    }

    public function check_beep()
    {
        global $db;
        $current_day = date("Y-m-d");
        $current_hour = date("H");
        if (intval($current_hour) < 7) {
            $current_day = date('Y-m-d', strtotime("-1 days"));
        }
        $printername = "IposPrinter";
        $vers = "";
        global $user;

        $query = "SELECT * FROM mm_order WHERE ctime >= '" . $current_day . " 07:00:00'    ";
        if ($user->isAdministrator() && isset($_POST['s_subdomain'])) {
            $query .= "AND subdomain ='" . $_POST['s_subdomain'] . "' ";
        } else if ($user->getPatron() == "Restaurant Owner") {
            $qprint = "SELECT printername,vers FROM mm_owner WHERE subdomain = '" . getSession("kr-subdomain-login") . "' ";
            $row = $db->get_row($qprint);
            $printername = trim($row->printername);
            $vers = trim($row->vers);
            if ($printername == "") {
                $printername = "IposPrinter";
            }

            $query .= "AND subdomain ='" . getSession("kr-subdomain-login") . "' ";
        }
        $query .= " AND (status = '' OR status = 'New') ORDER BY id ASC";

        $list = $this->getDB()->get_result($query);
        $total = count($list);

        if ($total == 0) {
            //try check printer paid
            $query = "SELECT * FROM mm_order WHERE ctime >= '" . $current_day . " 07:00:00'  ";
            if ($user->isAdministrator() && isset($_POST['s_subdomain'])) {
                $query .= "AND subdomain ='" . $_POST['s_subdomain'] . "' ";
            } else if ($user->getPatron() == "Restaurant Owner") {
                $query .= "AND subdomain ='" . getSession("kr-subdomain-login") . "' ";
            }
            $query .= " AND is_auto_print_paid!='0' ORDER BY id ASC";
            $list = $this->getDB()->get_result($query);
            $total = count($list);
            if ($total == 0) {
                return array(
                    "total" => 0,
                    "html" => "",
                    "printername" => $printername,
                    "vers" => $vers,
                    "auto_print_paid" => "0"
                );
            } else {
                $one   = $list[0];
                $result = array(
                    "total" => 0,
                    "html" => "",
                    "printername" => $printername,
                    "vers" => $vers,
                    "auto_print_paid" => $one->id,
                    "auto_print_paid_number" => $one->number
                );
                return $result;
            }
        }
        $one   = $list[0];

        $accept = new Button("accept_button", "", "Accept");
        $accept->setIcon("fa fa-check");
        $accept->setIsButton(Button::$ICONIC_TEXT);
        $accept->setClass("btn btn-success btn-right big-button");
        $accept->setAction($_POST['action'] . ".accept('" . $one->id . "')");

        $reject = new Button("reject_button ", "", "Reject");
        $reject->setIcon("fa fa-trash");
        $reject->setIsButton(Button::$ICONIC_TEXT);
        $reject->setClass("btn btn-danger big-button");
        $reject->setAction($_POST['action'] . ".reject('" . $one->id . "')");

        $html  = "<h1 style='text-align:center;'>Order Number : " . $one->number . "</h1>";
        $html .= "<h2 style='text-align:center;'>Name : " . $one->name . "</h2>";
        $html .= "<h2 style='text-align:center;'>Price : " . ArrayAdapter::format("only-money", $one->total) . "</h2>";
        $html .= "<div>" . $accept->getHtml() . " " . $reject->getHtml() . "</div>";

        $result = array("total" => $total, "html" => $html, "id" => $one->id);
        //asumtipn if there not more item tha tneed to shout then all already printed
        $auto_print = "1";
        $auto_print_id = "0";
        $auto_print_qty = 1;

        foreach ($list as $l) {
            if ($l->is_auto_print == "0") {
                $auto_print = $l->is_auto_print;
                $auto_print_id = $l->id;
                $query = "update mm_order set is_auto_print=1 where id = '" . $l->id . "' ";
                $db->query($query);
                break;
            }
        }
        $result['auto_print'] = $auto_print;
        $result['auto_print_id'] = $auto_print_id;
        $result['auto_print_qty'] = $auto_print_qty;
        $result['auto_print_paid'] = "0";
        $result['printername'] = $printername;
        $result['vers'] = $vers;
        return $result;
    }

    public function detail()
    {
        global $db;
        global $user;

        $query = "SELECT * FROM mm_order WHERE id= " . $_POST['id'] . " and prop != 'del'";
        $mm_order = $db->get_result($query);
        if (!count($mm_order) > 0) {
            return;
        }


        $delbtn = new Button("", "", "");
        $delbtn->setIsButton(Button::$ICONIC_TEXT);
        $delbtn->setClass("btn btn-primary");
        $delbtn->setAction("order_history.del('" . $_POST['id'] . "')");
        $delbtn->setIcon("fa fa-trash");

        $p = $this->select($query);
        $table   = new TablePrint("");
        $table->setDefaultBootrapClass(true);
        $table->setMaxWidth(false);

        $table->addColumn("Detail Order No. " . $p->number, 1, 1, null, null, "t_wrap");
        // if($user->isAdministrator()){
        $table->addColumn(" " . $delbtn->getHtml(), 4, 1);
        // }
        $table->commit("title");

        $table->addColumn("<strong>Name</strong>", 1, 1);
        $table->addColumn($p->name, 2, 1);
        $table->addColumn("<strong>Phone</strong>", 1, 1);
        $table->addColumn($p->phone, 1, 1);
        $table->commit("body");

        $table->addColumn("<strong>Ordered At</strong>", 1, 1);
        $table->addColumn(ArrayAdapter::format("date d M Y H:i:s", $p->ctime), 2, 1);
        $table->addColumn("<strong>Price</strong>", 1, 1);
        $table->addColumn(ArrayAdapter::format("money", $p->total), 1, 1, null, null, "t_wrap");
        $table->commit("body");

        $statusLabel = menuman_get_order_status_name($p);
        $status = "<span class='badge'>" . htmlspecialchars($statusLabel) . "</span>";
        if (in_array($statusLabel, array("Accepted", "Ready", "Preparing"))) {
            $status = "<span class='badge badge-success'>" . htmlspecialchars($statusLabel) . "</span>";
        } else if (in_array($statusLabel, array("Rejected", "Cancelled", "Disposed"))) {
            $status = "<span class='badge badge-danger'>" . htmlspecialchars($statusLabel) . "</span>";
        } else if (in_array($statusLabel, array("Delivered"))) {
            $status = "<span class='badge badge-warning'>" . htmlspecialchars($statusLabel) . "</span>";
        }
        $table->addColumn("<strong>Status</strong>", 1, 1);
        $table->addColumn($status, 2, 1);
        // $table->commit("body");

        $table->addColumn("<strong>Type</strong>", 1, 1);
        $table->addColumn("<span class='badge badge-success'>" . ucwords($p->service) . "</span>", 2, 1);
        $table->commit("body");

        if ($p->delivery != "") {
            $table->addColumn("<strong>Order Schedule At</strong>", 1, 1, null, null, "t_wrap");
            $table->addColumn("<span class='badge badge-success'>" . $p->delivery . "</span>", 4, 1);
            $table->commit("body");
        }
        if (trim($p->desk) != "") {
            $table->addColumn("<strong>Desk</strong>", 1, 1);
            $table->addColumn("<span class='badge badge-warning'>" . $p->desk . "</span>", 4, 1);
            $table->commit("body");
        }
        if ($p->pickup != "") {
            $table->addColumn("<strong>Address</strong>", 1, 1);
            $table->addColumn($p->pickup, 4, 1);
            $table->commit("body");
        }


        $table->addColumn("&nbsp;", 5, 1);
        $table->commit("body");


        $table->addColumn("<strong>No.</strong>", 1, 1);
        $table->addColumn("<strong>Name</strong>", 1, 1);
        $table->addColumn("<strong>Price</strong>", 1, 1);
        $table->addColumn("<strong>Quantity</strong>", 1, 1);
        $table->addColumn("<strong>Total</strong>", 1, 1);
        $table->commit("body");

        $dbtabel = new DBTable($db, "mm_order_detail");
        $dbtabel->addCustomKriteria(" order_id ", " ='" . $p->id . "' ");
        $dl = $dbtabel->view();
        $l = 1;
        foreach ($dl['data'] as $x) {

            $item_id = intval($x->item_id);
            $variant_id = intval($x->variant_id);

            $query = "SELECT * FROM mm_variant WHERE id=$variant_id AND prop!='del' ";
            $mm_variant = $db->get_row($query);
            $variant_name = $mm_variant->name;

            $query = "SELECT * FROM mm_item WHERE id=$item_id AND prop!='del' ";
            $mm_item = $db->get_row($query);
            $item_des = $mm_item->image_text;
            $item_base_name = $mm_item->name;

            $query = "SELECT * FROM mm_category WHERE id=$mm_item->category_id AND prop!='del' ";
            $mm_category = $db->get_row($query);

            if ($mm_category->show_desc) {
                $item_base_name = $item_des;
            }

            $table->addColumn(($l++) . ".", 1, 1, null, null, "nbt");
            $table->addColumn("<i class='fa fa-tags'></i> " . $variant_name . "<a href='#' style='color:var(--color-hover);'> &nbsp; &nbsp; &nbsp;(" . ($item_base_name) . ") </a>", 1, 1, null, null, "nbt");
            $table->addColumn(ArrayAdapter::format("only-money", $x->item_price), 1, 1, null, null, "nbt t_wrap");
            $table->addColumn("<div class='bluebox'>" . $x->item_qty . "</div>", 1, 1, null, null, "");
            $table->addColumn(ArrayAdapter::format("only-money", $x->item_total), 1, 1, null, null, "nbt t_wrap");
            $table->commit("body");

            $detail_modifier = json_decode($x->item_modifier);
            foreach ($detail_modifier as $mod) {
                $table->addColumn("", 1, 1, null, null, "nbt ntp");
                if (intval($mod->modqty) > 1) {
                    $table->addColumn(" &nbsp; &nbsp; &nbsp; <i class='fa fa-plus fa-sm'></i> " . $mod->name . " x" . $mod->modqty, 1, 1, null, null, "nbt ntp");
                } else {
                    $table->addColumn(" &nbsp; &nbsp; &nbsp; <i class='fa fa-plus fa-sm'></i> " . $mod->name, 1, 1, null, null, "nbt ntp");
                }
                $table->addColumn("", 1, 1, null, null, "nbt ntp");
                $table->addColumn("", 1, 1, null, null, "nbt ntp");
                $table->addColumn("", 1, 1, null, null, "nbt ntp");
                $table->addColumn("", 1, 1, null, null, "nbt ntp");

                //$table->addColumn(ArrayAdapter::format("money",$mod->price),1,1,null,null,"nbt ntp");
                //$table->addColumn($mod->modqty,1,1,null,null,"nbt ntp");
                //$table->addColumn(ArrayAdapter::format("money",$mod->price*$mod->modqty),1,1,null,null,"nbt ntp");
                //$table->addColumn("",1,1,null,null,"nbt ntp");
                $table->commit("body");
            }
            $table->addColumn(" Note : ", 1, 1, null, null, "nbt ntp tright");
            $table->addColumn($x->note, 4, 1, null, null, "nbt ntp");
            $table->commit("body");
        }
        $pay = $p->is_paid == "1" ? "<font style='color:#52ccfb'>Paid</font>" : "<font  style='color:#FF5D33'>Pending</font>";
        $delivery_note = "";
        if ($p->note != "") {
            $delivery_note = "<strong>Delivery Note: </strong>" . $p->note;
        }
        $final_tab = "<div class='tab_container_scroll'>" . $table->getHtml() . "" . $delivery_note . "</div>";
        $topright = "<div class='paymark'>" . $p->paywith . " Total : " . ArrayAdapter::format("only-money", $p->total) . "
                        <h1>$pay</h1>
                     </div>";

        $retryReceipt = new Button("retry_receipt_order_history", "", "Retry Receipt");
        $retryReceipt->setIsButton(Button::$ICONIC_TEXT);
        $retryReceipt->setClass("btn btn-warning btn-left big-button");
        $retryReceipt->setAction("order_history.retry_receipt('" . $_POST['id'] . "')");
        $retryReceipt->setIcon("fa fa-print");

        $currentStatus = menuman_get_order_status_name($p);
        if ($currentStatus == "New") {
            $plus = new Button("", "", "Accept");
            $plus->setIsButton(Button::$ICONIC_TEXT);
            $plus->setClass("btn btn-primary btn-right");
            $plus->setAction("order_history.accept('" . $_POST['id'] . "')");
            $plus->setIcon("fa fa-plus");

            $minus = new Button("", "", "Reject");
            $minus->setIsButton(Button::$ICONIC_TEXT);
            $minus->setClass("btn btn-inverse btn-left");
            $minus->setAction("order_history.reject('" . $_POST['id'] . "')");
            $minus->setIcon("fa fa-trash");
            return $topright . $final_tab . "<div class='clear'></div>" . $retryReceipt->getHtml() . " " . $plus->getHtml() . " " . $minus->getHtml();
        } else  if ($currentStatus == "Accepted" || $currentStatus == "Accept") {
            $minus = new Button("print_button_order_history", "", "Print");
            $minus->setIsButton(Button::$ICONIC_TEXT);
            $minus->setClass("btn btn-success btn-right big-button");
            $minus->setAction("order_history.printelement('" . $_POST['id'] . "')");
            $minus->setIcon("fa fa-print");
            return $topright . $final_tab . "<div class='clear'></div>" . $retryReceipt->getHtml() . " " . $minus->getHtml();
        } else  if ($currentStatus == "Rejected" || $currentStatus == "Reject") {
            $minus = new Button("", "", "Delete");
            $minus->setIsButton(Button::$ICONIC_TEXT);
            $minus->setClass("btn btn-danger btn-right");
            $minus->setAction("order_history.del('" . $_POST['id'] . "')");
            $minus->setIcon("fa fa-trash");
            return $topright . $final_tab . "<div class='clear'></div>" . $minus->getHtml();
        }

        return $topright . $final_tab . "<div class='clear'></div>" . $retryReceipt->getHtml();
    }
}
