<?php

use function PHPUnit\Framework\isNull;

class DBConnector
{
    private $db_server;
    private $db_name;
    private $db_password;
    private $db_user;
    private $mode;
    private $port;
    private $mysqli_link;
    private $pdo_link;
    private $last_result;
    private $error;
    private $last_errno;
    private $is_close;
    private $in_transaction;
    private static $MYSQL_MODE  = "mysql";
    private static $MYSQLI_MODE = "mysqli";
    private static $PDO_MODE    = "pdo";
    private $already_set;

    public function __construct($server, $name, $user, $password, $mode = null, $port = 3306)
    {
        $this->db_server      = $server;
        $this->db_name        = $name;
        $this->db_password    = $password;
        $this->db_user        = $user;
        $this->is_close       = false;
        $this->in_transaction = false;
        $this->port           = $port;
        $this->already_set    = false;
        $this->pdo_link       = null;
        $this->mysqli_link    = null;
        $this->last_result    = null;
        $this->error          = null;
        $this->last_errno     = 0;

        if ($mode == null) {
            $this->mode = $this->getMode();
        } else {
            $this->mode = $mode;
        }
    }

    public function getDBServer()
    {
        return $this->db_server;
    }

    public function getDBName()
    {
        return $this->db_name;
    }

    public function getDBPassword()
    {
        return $this->db_password;
    }

    public function getDBUser()
    {
        return $this->db_user;
    }

    public function getDBMode()
    {
        return $this->mode;
    }

    public function getDBPort()
    {
        return $this->port;
    }

    public function toString()
    {
        $result = "<table class='table'>";
        $result .= "<tr><th colspan='2'>Loaded DB Settings</th></tr>";
        $result .= "<tr><td>DBLog Server</td>  <td>" . $this->db_server . " </td></tr>";
        $result .= "<tr><td>DBLog Database</td>  <td>" . $this->db_name . " </td></tr>";
        $result .= "<tr><td>DBLog Username</td>  <td>" . $this->db_password . " </td></tr>";
        $result .= "<tr><td>DBLog Password</td> <td>" . $this->db_user . " </td></tr>";
        $result .= "<tr><td>Connection Mode</td> <td> " . $this->mode . " </td></tr>";
        $result .= "</table></br>";
        return $result;
    }

    public function presetSQLMode()
    {
        if ($this->mode == self::$MYSQL_MODE) {
            mysql_query("SET SESSION sql_mode = ''");
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link->exec("SET SESSION sql_mode = ''");
        } else if ($this->mode == self::$MYSQLI_MODE) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            mysqli_query($this->mysqli_link, "SET SESSION sql_mode = ''");
        }
    }

    public function getError()
    {
        return $this->error;
    }

    public function getMysqliLink()
    {
        return $this->mysqli_link;
    }

    public function getPdoLink()
    {
        return $this->pdo_link;
    }

    public function getMode()
    {
        if (defined("SMIS_PHP_MODE"))
            return SMIS_PHP_MODE;
        else return self::$MYSQLI_MODE;
    }

    public function getPort()
    {
        if (defined("SMIS_PORT"))
            return SMIS_PORT;
        else return 3306;
    }

    public function isSetMode()
    {
        if (defined("SMIS_SQL_MODE"))
            return SMIS_SQL_MODE == 1;
        return true;
    }

    public function connect()
    {
        try {
            $this->is_close = false;
            $this->already_set = false;
            $modes = $this->buildConnectionModes();
            foreach ($modes as $mode) {
                if ($this->connectByMode($mode)) {
                    $this->mode = $mode;
                    return true;
                }
            }
            return null;
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            return null;
        }
    }

    /**
     * Check whether an error code or message indicates a dropped/gone-away MySQL connection.
     */
    private function isConnectionLostError($errno, $message)
    {
        $errno = (int) $errno;
        if (in_array($errno, array(1927, 2006, 2013, 2055), true)) {
            return true;
        }
        $msg = strtolower((string) $message);
        if ($msg === "") {
            return false;
        }
        $needles = array(
            "server has gone away",
            "lost connection to mysql server",
            "connection was killed",
            "error while sending query packet",
            "already closed",
            "couldn't fetch mysqli"
        );
        foreach ($needles as $needle) {
            if (strpos($msg, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tear down stale connection handles and open a fresh connection in place.
     */
    public function reconnect()
    {
        if ($this->mysqli_link instanceof mysqli) {
            try {
                @mysqli_close($this->mysqli_link);
            } catch (Throwable $e) {
                // ignore already-closed handle
            }
        }
        $this->mysqli_link = null;
        $this->pdo_link = null;
        $this->last_result = null;
        $this->in_transaction = false;
        $this->is_close = false;
        $this->already_set = false;
        return $this->connect() === true;
    }

    private function buildConnectionModes()
    {
        if ($this->mode == self::$PDO_MODE) {
            return array(self::$PDO_MODE, self::$MYSQLI_MODE, self::$MYSQL_MODE);
        }
        if ($this->mode == self::$MYSQLI_MODE) {
            return array(self::$MYSQLI_MODE, self::$MYSQL_MODE);
        }
        return array(self::$MYSQL_MODE);
    }

    private function connectByMode($mode)
    {
        $this->error = null;
        if ($mode == self::$PDO_MODE) {
            if (!class_exists('PDO')) {
                $this->error = "PDO extension is not available";
                return false;
            }
            try {
                $dsn = "mysql:host=" . $this->db_server . ";port=" . $this->port . ";dbname=" . $this->db_name;
                $options = array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => true
                );
                if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
                    $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8";
                }
                if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                    $options[PDO::MYSQL_ATTR_USE_BUFFERED_QUERY] = true;
                }
                $this->pdo_link = new PDO(
                    $dsn,
                    $this->db_user,
                    $this->db_password,
                    $options
                );
                if ($this->isSetMode() && !$this->already_set) {
                    $this->presetSQLMode();
                    $this->already_set = true;
                }
                return true;
            } catch (Exception $e) {
                $this->pdo_link = null;
                $this->error = $e->getMessage();
                return false;
            }
        }

        if ($mode == self::$MYSQLI_MODE) {
            if (!function_exists('mysqli_connect')) {
                $this->error = "MySQLi extension is not available";
                return false;
            }
            try {
                $link = mysqli_connect(
                    $this->db_server,
                    $this->db_user,
                    $this->db_password,
                    $this->db_name,
                    $this->port
                );
            } catch (Throwable $e) {
                $this->mysqli_link = null;
                $this->last_errno = (int) $e->getCode();
                $this->error = "MySQL error " . $this->last_errno . ": " . $e->getMessage() . "\n<br>When :<br><font class='diff'>try to connect</font><br>";
                return false;
            }
            if (!($link instanceof mysqli) || mysqli_connect_errno()) {
                $errno = ($link instanceof mysqli) ? mysqli_errno($link) : mysqli_connect_errno();
                $errmsg = ($link instanceof mysqli) ? mysqli_error($link) : mysqli_connect_error();
                $this->last_errno = (int) $errno;
                $this->error = "MySQL error " . $errno . ": " . $errmsg . "\n<br>When :<br><font class='diff'>try to connect</font><br>";
                return false;
            }

            $this->mysqli_link = $link;
            if ($this->isSetMode() && !$this->already_set) {
                $this->presetSQLMode();
                $this->already_set = true;
            }
            return true;
        }

        if ($mode == self::$MYSQL_MODE) {
            if (!function_exists('mysql_connect')) {
                $this->error = "Legacy MySQL extension is not available";
                return false;
            }
            $link = mysql_connect(
                $this->db_server,
                $this->db_user,
                $this->db_password
            );
            if (!$link) {
                $this->error = mysql_error();
                return false;
            }
            $res = mysql_select_db($this->db_name);
            if (!$res) {
                $this->error = mysql_error();
                return false;
            }
            if ($this->isSetMode() && !$this->already_set) {
                $this->presetSQLMode();
                $this->already_set = true;
            }
            return true;
        }
        return false;
    }

    /* ==============================
           WRAPPERS FOR DBController
           ============================== */

    public function query($query)
    {
        $this->error = null;
        $this->last_errno = 0;

        if ($this->mode == self::$MYSQL_MODE) {
            $this->last_result = mysql_query($query);
            return $this->last_result;
        } else if ($this->mode == self::$PDO_MODE) {
            if (!($this->pdo_link instanceof PDO) && !$this->reconnect()) {
                $this->last_result = false;
                return false;
            }
            for ($attempt = 0; $attempt < 2; $attempt++) {
                try {
                    $this->error = null;
                    $this->last_errno = 0;
                    $this->last_result = $this->pdo_link->query($query);
                    return $this->last_result;
                } catch (Throwable $e) {
                    $errno = ($e instanceof PDOException && isset($e->errorInfo[1])) ? (int) $e->errorInfo[1] : (int) $e->getCode();
                    $errmsg = $e->getMessage();
                    if ($attempt === 0 && !$this->in_transaction && $this->isConnectionLostError($errno, $errmsg) && $this->reconnect()) {
                        continue;
                    }
                    $this->last_errno = $errno;
                    $this->error = $errmsg;
                    $this->last_result = false;
                    return false;
                }
            }
            return false;
        } else if ($this->mode == self::$MYSQLI_MODE) {
            if (!($this->mysqli_link instanceof mysqli) && !$this->reconnect()) {
                $this->last_result = false;
                return false;
            }
            for ($attempt = 0; $attempt < 2; $attempt++) {
                try {
                    $this->error = null;
                    $this->last_errno = 0;
                    $this->last_result = mysqli_query($this->mysqli_link, $query);
                    if ($this->last_result === false) {
                        $errno = ($this->mysqli_link instanceof mysqli) ? (int) @mysqli_errno($this->mysqli_link) : 0;
                        $errmsg = ($this->mysqli_link instanceof mysqli) ? (string) @mysqli_error($this->mysqli_link) : "MySQLi query failed";
                        if ($attempt === 0 && !$this->in_transaction && $this->isConnectionLostError($errno, $errmsg) && $this->reconnect()) {
                            continue;
                        }
                        $this->last_errno = $errno;
                        $this->error = $errmsg;
                        return false;
                    }
                    return $this->last_result;
                } catch (Throwable $e) {
                    $errno = (int) $e->getCode();
                    $errmsg = $e->getMessage();
                    if ($attempt === 0 && !$this->in_transaction && $this->isConnectionLostError($errno, $errmsg) && $this->reconnect()) {
                        continue;
                    }
                    $this->last_errno = $errno;
                    $this->error = $errmsg;
                    $this->last_result = false;
                    return false;
                }
            }
            return false;
        }
    }

    public function fetch_assoc($res)
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_fetch_assoc($res);
        } else if ($this->mode == self::$PDO_MODE) {
            return $res->fetch(PDO::FETCH_ASSOC);
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_fetch_assoc($res);
        }
    }

    public function fetch_object($res)
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_fetch_object($res);
        } else if ($this->mode == self::$PDO_MODE) {
            return $res->fetchObject();
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_fetch_object($res);
        }
    }

    public function num_rows($res)
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_num_rows($res);
        } else if ($this->mode == self::$PDO_MODE) {
            return $res->rowCount();
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_num_rows($res);
        }
    }

    /**
     * @brief protect from sql injection
     *          this used to prevent sql injection in user input.
     * @param String $string 
     * @return  String escaped file, otherwise false;
     */
    public function escapeString($string)
    {
        // PHP 8: mysqli_real_escape_string() hanya menerima string. Array/objek (mis. data log) di-JSON-kan,
        // null jadi string kosong, agar tidak fatal TypeError (di PHP 7 dulu jadi "Array").
        if (is_array($string) || is_object($string)) {
            $string = json_encode($string);
        } else if ($string === null) {
            $string = "";
        } else if (!is_string($string)) {
            $string = (string) $string;
        }
        if ($this->mode == self::$MYSQL_MODE) {
            if (function_exists('mysql_real_escape_string')) {
                return mysql_real_escape_string($string);
            }
            return addslashes($string);
        } else if ($this->mode == self::$MYSQLI_MODE) {
            if (!($this->mysqli_link instanceof mysqli)) {
                $this->reconnect();
            }
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $link = $this->mysqli_link;
                if (!($link instanceof mysqli)) {
                    break;
                }
                try {
                    return mysqli_real_escape_string($link, $string);
                } catch (Throwable $e) {
                    if ($attempt === 0 && $this->isConnectionLostError($e->getCode(), $e->getMessage()) && $this->reconnect()) {
                        continue;
                    }
                    return addslashes($string);
                }
            }
            return addslashes($string);
        } else if ($this->mode == self::$PDO_MODE) {
            if (!($this->pdo_link instanceof PDO)) {
                $this->reconnect();
            }
            for ($attempt = 0; $attempt < 2; $attempt++) {
                if (!($this->pdo_link instanceof PDO)) {
                    break;
                }
                try {
                    $quoted = $this->pdo_link->quote($string);
                    if ($quoted !== false) {
                        // PDO::quote membungkus hasil dengan tanda kutip ('...'),
                        // potong tanda kutip depan & belakang agar konsisten dengan mysqli_real_escape_string
                        return substr($quoted, 1, -1);
                    }
                } catch (Throwable $e) {
                    $errno = ($e instanceof PDOException && isset($e->errorInfo[1])) ? (int) $e->errorInfo[1] : (int) $e->getCode();
                    if ($attempt === 0 && $this->isConnectionLostError($errno, $e->getMessage()) && $this->reconnect()) {
                        continue;
                    }
                    return addslashes($string);
                }
            }
            return addslashes($string);
        }
        return addslashes($string);
    }


    public function escape($string)
    {
        return $this->escapeString($string);
    }

    public function affected_rows()
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_affected_rows();
        } else if ($this->mode == self::$PDO_MODE) {
            if ($this->last_result instanceof PDOStatement) {
                return $this->last_result->rowCount();
            }
            return 0;
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return $this->mysqli_link ? mysqli_affected_rows($this->mysqli_link) : 0;
        }
    }

    public function insert_id()
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_insert_id();
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link ? $this->pdo_link->lastInsertId() : 0;
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return $this->mysqli_link ? mysqli_insert_id($this->mysqli_link) : 0;
        }
        return 0;
    }

    public function autocommit($auto = true)
    {
        $this->in_transaction = !$auto;
        $comm = $auto ? "1" : "0";
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_query("SET autocommit=" . $comm . ";");
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link->exec("SET autocommit=" . $comm . ";") !== false;
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_autocommit($this->mysqli_link, $auto);
        }
    }

    public function begin()
    {
        $this->in_transaction = true;
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_query("START TRANSACTION;");
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link->beginTransaction();
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return true;
        }
    }

    public function commit()
    {
        $this->in_transaction = false;
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_query("COMMIT;");
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link->commit();
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_commit($this->mysqli_link);
        }
    }

    public function rollback()
    {
        $this->in_transaction = false;
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_query("ROLLBACK;");
        } else if ($this->mode == self::$PDO_MODE) {
            return $this->pdo_link->rollBack();
        } else if ($this->mode == self::$MYSQLI_MODE) {
            return mysqli_rollback($this->mysqli_link);
        }
    }

    public function errno()
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_errno();
        } else if ($this->mode == self::$PDO_MODE) {
            if ($this->last_errno > 0) {
                return $this->last_errno;
            }
            if ($this->last_result instanceof PDOStatement) {
                $error = $this->last_result->errorInfo();
                return isset($error[1]) ? $error[1] : 0;
            }
            if ($this->pdo_link instanceof PDO) {
                $error = $this->pdo_link->errorInfo();
                return isset($error[1]) ? $error[1] : 0;
            }
            return 0;
        } else if ($this->mode == self::$MYSQLI_MODE) {
            if ($this->last_errno > 0) {
                return $this->last_errno;
            }
            if ($this->mysqli_link instanceof mysqli) {
                try {
                    return mysqli_errno($this->mysqli_link);
                } catch (Throwable $e) {
                    return (int) $e->getCode();
                }
            }
            return 0;
        }
    }

    public function error()
    {
        if ($this->mode == self::$MYSQL_MODE) {
            return mysql_error();
        } else if ($this->mode == self::$PDO_MODE) {
            if (!empty($this->error)) {
                return $this->error;
            }
            if ($this->last_result instanceof PDOStatement) {
                $error = $this->last_result->errorInfo();
                return isset($error[2]) ? $error[2] : "";
            }
            if ($this->pdo_link instanceof PDO) {
                $error = $this->pdo_link->errorInfo();
                return isset($error[2]) ? $error[2] : "";
            }
            return "";
        } else if ($this->mode == self::$MYSQLI_MODE) {
            if (!empty($this->error)) {
                return $this->error;
            }
            if ($this->mysqli_link instanceof mysqli) {
                try {
                    return mysqli_error($this->mysqli_link);
                } catch (Throwable $e) {
                    return $e->getMessage();
                }
            }
            return "";
        }
    }

    public function close()
    {
        if ($this->is_close) {
            return null;
        }
        $this->is_close = true;
        $this->in_transaction = false;
        try {
            if ($this->mode == self::$MYSQL_MODE) {
                mysql_close();
            }
            if ($this->mode == self::$MYSQLI_MODE) {
                if ($this->mysqli_link instanceof mysqli) {
                    @mysqli_close($this->mysqli_link);
                }
                $this->mysqli_link = null;
            }
            if ($this->mode == self::$PDO_MODE) {
                $this->last_result = null;
                $this->pdo_link = null;
            }
        } catch (Throwable $e) {
            $this->mysqli_link = null;
            $this->pdo_link = null;
            return null;
        }
    }
}
