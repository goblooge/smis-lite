<?php

global $db;
global $user;

require_once "smis-base/class/AppServiceTemplate.php";
require_once "smis-base/class/AppServiceResponder.php";
require_once "smis-framework/smis/database/DBTable.php";
require_once "smis-base/class/PasswordSecurity.php";

$dbtable = new DBTable($db, "smis_adm_user");
$dbtable->setOrder("id DESC", true);
$dbtable->addCustomKriteria("prop", "!='del'");

$service = new AppServiceTemplate($db, $dbtable, "smis-administrator", "user");
$service
    ->setTitle("User Management")
    ->setDescription("Manage SMIS users using mobile service scaffold. This endpoint is administrator only.")
    ->setViewType(AppServiceTemplate::VIEW_CARD)
    ->setServiceMeta("user-management", "smis-administrator", "sapi/user-management")
    ->setIncludeRawData(true)
    ->setIncludeAdaptedData(false)
    ->setListRowTransformer(function ($row) {
        return array(
            "id" => isset($row->id) ? $row->id : "",
            "username" => isset($row->username) ? $row->username : "",
            "name" => isset($row->realname) ? $row->realname : "",
            "realname" => isset($row->realname) ? $row->realname : "",
            "email" => isset($row->email) ? $row->email : "",
            "authority" => isset($row->authority) ? $row->authority : "",
            "revoke_access" => isset($row->revoke_access) ? intval($row->revoke_access) : 0,
            "no_timeout" => isset($row->no_timeout) ? intval($row->no_timeout) : 0,
            "last_login_time" => isset($row->last_login_time) ? $row->last_login_time : "",
            "foto" => isset($row->foto) && trim((string) $row->foto) != "" ? get_fileurl($row->foto) : "",
            "status_text" => (isset($row->revoke_access) && $row->revoke_access == "1") ? "disabled" : ((isset($row->is_active) && trim((string) $row->is_active) != "") ? trim((string) $row->is_active) : "inactive")
        );
    })
    ->setDetailRowTransformer(function ($row) {
        return array(
            "id" => isset($row->id) ? $row->id : "",
            "username" => isset($row->username) ? $row->username : "",
            "name" => isset($row->realname) ? $row->realname : "",
            "realname" => isset($row->realname) ? $row->realname : "",
            "email" => isset($row->email) ? $row->email : "",
            "authority" => isset($row->authority) ? $row->authority : "",
            "patron_name" => isset($row->patron_name) ? $row->patron_name : "",
            "module" => isset($row->module) ? $row->module : "",
            "description" => isset($row->description) ? $row->description : "",
            "allow_all" => isset($row->allow_all) ? intval($row->allow_all) : 0,
            "revoke_access" => isset($row->revoke_access) ? intval($row->revoke_access) : 0,
            "no_timeout" => isset($row->no_timeout) ? intval($row->no_timeout) : 0,
            "is_active" => isset($row->is_active) ? $row->is_active : "",
            "last_login_ip" => isset($row->last_login_ip) ? $row->last_login_ip : "",
            "last_login_time" => isset($row->last_login_time) ? $row->last_login_time : "",
            "last_fetch" => isset($row->last_fetch) ? $row->last_fetch : "",
            "last_change" => isset($row->last_change) ? $row->last_change : "",
            "language" => isset($row->language) ? $row->language : "",
            "user_dashboard" => isset($row->user_dashboard) ? $row->user_dashboard : "",
            "user_navigator" => isset($row->user_navigator) ? $row->user_navigator : "",
            "user_home" => isset($row->user_home) ? $row->user_home : "",
            "foto" => isset($row->foto) && trim((string) $row->foto) != "" ? get_fileurl($row->foto) : "",
            "status_text" => (isset($row->revoke_access) && $row->revoke_access == "1") ? "disabled" : ((isset($row->is_active) && trim((string) $row->is_active) != "") ? trim((string) $row->is_active) : "inactive")
        );
    })
    ->addMeta("entity", "smis_adm_user")
    ->addMeta("admin_only", 1)
    ->addMeta("supports", array("list", "detail", "insert", "update", "delete", "print"))
    ->addMeta("notes", array(
        "password is intentionally not returned in row data",
        "this scaffold is intended for native mobile rendering"
    ))
    ->addHeader("Name", "realname")
    ->addHeader("Username", "username")
    ->addHeader("Email", "email")
    ->addHeader("Authority", "authority")
    ->addHeader("Status", "status_text")
    ->addHeader("Last Login", "last_login_time", "date d M Y H:i:s")
    ->addField("id", "ID", "hidden", "text", false, false)
    ->addField("realname", "Name", "text", "text", true, true, true)
    ->addField("username", "Username", "text", "text", true, true, true)
    ->addField("email", "Email", "text", "text", true, true, false)
    ->addField("authority", "Authority", "select", "text", true, true, true, array(
        array("name" => "All", "value" => "", "default" => 1),
        array("name" => "Administrator", "value" => "administrator", "default" => 0),
        array("name" => "Operator", "value" => "operator", "default" => 0),
        array("name" => "User", "value" => "user", "default" => 0)
    ))
    ->addField("patron_name", "Patron", "text", "text", true, true, false)
    ->addField("allow_all", "Allow All", "checkbox", "text", true, true, false)
    ->addField("revoke_access", "Revoke Access", "checkbox", "text", true, true, false)
    ->addField("language", "Language", "text", "text", true, true, false)
    ->addField("user_dashboard", "Dashboard", "text", "text", true, true, false)
    ->addField("user_navigator", "Navigator", "text", "text", true, true, false)
    ->addField("user_home", "Home", "text", "text", true, true, false)
    ->addField("description", "Description", "textarea", "text", true, true, false)
    ->addField("foto", "Photo", "file-single-image", "image", true, true, false)
    ->addFilter("kriteria", "Search", "text")
    ->addFilter("authority", "Authority", "multiple-select2", array(
        array("name" => "Administrator", "value" => "administrator", "default" => 0),
        array("name" => "Operator", "value" => "operator", "default" => 0),
        array("name" => "User", "value" => "user", "default" => 0),
    ), AppServiceTemplate::FILTER_OPERATOR_FIND_IN_SET)
    ->addFilter("revoke_access", "Disabled", "select2", array(
        array("name" => "-", "value" => "", "default" => 1),
        array("name" => "Enabled", "value" => "0", "default" => 0),
        array("name" => "Disabled", "value" => "1", "default" => 0)
    ), AppServiceTemplate::FILTER_OPERATOR_EQUAL)
    ->addStandardActions(true);

if (User::hasNoTimeoutColumn()) {
    $service->addField("no_timeout", "No Login Timeout", "checkbox", "text", true, true, false);
}

class UserManagementServiceResponder extends AppServiceResponder
{
    protected function handleInsert()
    {
        global $wpdb;
        list($data, $missing) = $this->getMutationData(true);
        if (count($missing) > 0) {
            $this->respondError("Missing required field: " . implode(", ", $missing), 400);
            return;
        }
        $temporaryPassword = PasswordSecurity::generateTemporaryPassword();
        try {
            $data["password"] = PasswordSecurity::hashForDatabase($wpdb, $temporaryPassword);
        } catch (RuntimeException $e) {
            $this->respondError("Change smis_adm_user.password to VARCHAR(255) manually, then try again.", 409);
            return;
        }
        $result = $this->service->getDBTable()->insert($data);
        $id = $this->service->getDBTable()->get_inserted_id();
        if ($result === false || intval($id) <= 0) {
            $this->respondError("User could not be created.", 500);
            return;
        }
        $this->respondSuccess("User created. Save the temporary password now; it is shown only once.", array(
            "type" => "insert",
            "id" => $id,
            "username" => isset($data["username"]) ? $data["username"] : "",
            "temporary_password" => $temporaryPassword,
            "password_shown_once" => 1
        ));
    }

    protected function handleUpdate()
    {
        $id = $this->getID();
        $before = $this->service->getDBTable()->select($id, false, true);
        parent::handleUpdate();
        $after = $this->service->getDBTable()->select($id, false, true);
        if ($before == null || $after == null) {
            return;
        }
        $disabled = (!isset($before->revoke_access) || intval($before->revoke_access) === 0)
            && isset($after->revoke_access) && intval($after->revoke_access) === 1;
        $noTimeoutRemoved = isset($before->no_timeout) && intval($before->no_timeout) === 1
            && (!isset($after->no_timeout) || intval($after->no_timeout) === 0);
        if ($disabled || $noTimeoutRemoved) {
            User::revokePersistentLogin($id, true);
        }
    }

    protected function handleDelete()
    {
        $id = $this->getID();
        parent::handleDelete();
        User::revokePersistentLogin($id, true);
    }
}

$responder = new UserManagementServiceResponder($db, $service, $user);
$responder
    ->setRequireLogin(true)
    ->setRequireAdministrator(true)
    ->setDefaultLimit(5)
    ->setMaxLimit(100)
    ->handle();
