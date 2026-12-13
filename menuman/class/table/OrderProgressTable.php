<?php

class OrderProgressTable extends ProductTable
{
    public function getHtml()
    {
        $result = $this->getSearch();
        $result .= '<div class="row-fluid" id="' . $this->name . '_list" ></div>';
        $hidden = new Hidden($this->name . "_number", $this->name . "_number", '0');
        $max = new Hidden($this->name . "_max", $this->name . "_max", '500');
        $result .= $hidden->getHtml() . $max->getHtml();
        return $result;
    }

    public function getPagination($active, $total, $max)
    {
        return new Hidden("", "", "");
    }

    public function getContentButton($id)
    {
        $this->content_button_custom_enable = false;
        $group = new ButtonGroup();
        foreach ($this->content_button as $slug => $btn) {
            $btn->setAction($this->action . "." . $slug . "('" . $id . "')")
                ->setId($this->name . "_" . $slug)
                ->addAtribute(" data-id ", $id)
                ->setIsButton(Button::$ICONIC_TEXT);
            $group->addElement($btn);
        }
        return $group;
    }
}
