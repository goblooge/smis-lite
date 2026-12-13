<?php

class StatusAdapter extends SimpleAdapter
{
    public function adapt($onerow)
    {
        $a = parent::adapt($onerow);
        $a["Status Name"]= htmlspecialchars($onerow->status_name);
        $a["Notice Customer"]= intval($onerow->is_notice_customer) === 1 ? "<span class='badge badge-success'>Yes</span>" : "<span class='badge badge-important'>No</span>";
        $a["Notice Admin"]= intval($onerow->is_notice_admin) === 1 ? "<span class='badge badge-success'>Yes</span>" : "<span class='badge badge-important'>No</span>";
        $a["Final"]= intval($onerow->is_finish) === 1 ? "<span class='badge badge-warning'>Final</span>" : "<span class='badge badge-important'>Open</span>";
        return $a;
    }
}
