<?php
class MoneyLogTable extends Table{

    public function getPrintedElement($p,$f){
        return "<pre>".$p->dlog."</pre>";
    }

}