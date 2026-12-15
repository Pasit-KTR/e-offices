<?php
if (preg_match("/class.mysql.php/i", $_SERVER['PHP_SELF'] ?? '')) {
    Header("Location: ../index.php");
    die();
}

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

$GLOBALS['__MYSQL_LAST_LINK'] = null;
$GLOBALS['__MYSQL_LINKS'] = array();
$GLOBALS['__MYSQL_SELECTED_DB'] = array();

if (!defined('MYSQL_ASSOC')) define('MYSQL_ASSOC', MYSQLI_ASSOC);
if (!defined('MYSQL_NUM')) define('MYSQL_NUM', MYSQLI_NUM);
if (!defined('MYSQL_BOTH')) define('MYSQL_BOTH', MYSQLI_BOTH);

if (!function_exists('mysql_connect')) {
    function mysql_connect($server = null, $username = null, $password = null, $new_link = false, $client_flags = 0) {
        $host = $server ?: (defined('DB_HOST') ? DB_HOST : 'localhost');
        $user = $username !== null ? $username : (defined('DB_USERNAME') ? DB_USERNAME : 'root');
        $pwd  = $password !== null ? $password : (defined('DB_PASSWORD') ? DB_PASSWORD : '');
        $key  = $host . '|' . $user . '|' . $pwd;
        if (!$new_link && isset($GLOBALS['__MYSQL_LINKS'][$key]) && $GLOBALS['__MYSQL_LINKS'][$key] instanceof mysqli) {
            $existing = $GLOBALS['__MYSQL_LINKS'][$key];
            $alive = false;
            try {
                $alive = (@mysqli_stat($existing) !== false);
            } catch (Throwable $e) {
                $alive = false;
            }
            if ($alive) {
                $GLOBALS['__MYSQL_LAST_LINK'] = $existing;
                return $existing;
            }
            unset($GLOBALS['__MYSQL_LINKS'][$key]);
        }
        $link = @mysqli_connect($host, $user, $pwd);
        if ($link) {
            @mysqli_set_charset($link, 'utf8');
            @mysqli_query($link, "SET SESSION sql_mode=''");
            $GLOBALS['__MYSQL_LINKS'][$key] = $link;
            $GLOBALS['__MYSQL_LAST_LINK'] = $link;
        }
        return $link;
    }

    function mysql_pconnect($server = null, $username = null, $password = null, $client_flags = 0) {
        $host = $server ?: (defined('DB_HOST') ? DB_HOST : 'localhost');
        return mysql_connect('p:' . $host, $username, $password);
    }

    function __mysql_ensure_link($link_identifier = null) {
        if ($link_identifier instanceof mysqli) {
            return $link_identifier;
        }
        if (isset($GLOBALS['__MYSQL_LAST_LINK']) && $GLOBALS['__MYSQL_LAST_LINK'] instanceof mysqli) {
            return $GLOBALS['__MYSQL_LAST_LINK'];
        }
        if (defined('DB_HOST') && defined('DB_USERNAME') && defined('DB_PASSWORD')) {
            $__eu = DB_USERNAME;
            $__ep = DB_PASSWORD;
            if (defined('DB_NAME') && DB_NAME !== '' && function_exists('mo_year_creds_for_db')) {
                $__yc = mo_year_creds_for_db(DB_NAME);
                if (!empty($__yc['db_user'])) {
                    $__eu = $__yc['db_user'];
                    $__ep = $__yc['db_pass'];
                }
            }
            $link = mysql_connect(DB_HOST, $__eu, $__ep);
            if ($link && defined('DB_NAME') && DB_NAME !== '') {
                mysql_select_db(DB_NAME, $link);
            }
            return $link;
        }
        return null;
    }

    function mysql_select_db($database_name, $link_identifier = null) {
        $link = __mysql_ensure_link($link_identifier);
        if (!$link) return false;
        $ok = @mysqli_select_db($link, (string)$database_name);
        if ($ok) {
            $GLOBALS['__MYSQL_SELECTED_DB'][spl_object_id($link)] = (string)$database_name;
        }
        return $ok;
    }

    function mysql_query($query, $link_identifier = null) {
        $link = __mysql_ensure_link($link_identifier);
        if (!$link) return false;
        return @mysqli_query($link, (string)$query);
    }

    function mysql_fetch_array($result, $result_type = MYSQL_BOTH) {
        if (!($result instanceof mysqli_result)) return false;
        $row = @mysqli_fetch_array($result, $result_type);
        return $row === null ? false : $row;
    }

    function mysql_fetch_assoc($result) {
        if (!($result instanceof mysqli_result)) return false;
        $row = @mysqli_fetch_assoc($result);
        return $row === null ? false : $row;
    }

    function mysql_fetch_row($result) {
        if (!($result instanceof mysqli_result)) return false;
        $row = @mysqli_fetch_row($result);
        return $row === null ? false : $row;
    }

    function mysql_fetch_object($result, $class_name = "stdClass", $params = array()) {
        if (!($result instanceof mysqli_result)) return false;
        $obj = empty($params) ? @mysqli_fetch_object($result, $class_name) : @mysqli_fetch_object($result, $class_name, $params);
        return $obj === null ? false : $obj;
    }

    function mysql_num_rows($result) {
        if (!($result instanceof mysqli_result)) return false;
        return @mysqli_num_rows($result);
    }

    function mysql_num_fields($result) {
        if (!($result instanceof mysqli_result)) return false;
        return @mysqli_num_fields($result);
    }

    function mysql_field_name($result, $field_offset) {
        if (!($result instanceof mysqli_result)) return false;
        $info = @mysqli_fetch_field_direct($result, (int)$field_offset);
        return $info ? $info->name : false;
    }

    function mysql_result($result, $row, $field = 0) {
        if (!($result instanceof mysqli_result)) return false;
        if (!@mysqli_data_seek($result, (int)$row)) return false;
        $data = @mysqli_fetch_array($result, MYSQLI_BOTH);
        return isset($data[$field]) ? $data[$field] : false;
    }

    function mysql_real_escape_string($unescaped_string, $link_identifier = null) {
        $str = (string)$unescaped_string;
        $link = __mysql_ensure_link($link_identifier);
        if ($link instanceof mysqli) {
            return @mysqli_real_escape_string($link, $str);
        }
        return addslashes($str);
    }

    function mysql_escape_string($unescaped_string) {
        return mysql_real_escape_string($unescaped_string);
    }

    function mysql_insert_id($link_identifier = null) {
        $link = __mysql_ensure_link($link_identifier);
        if (!$link) return false;
        return @mysqli_insert_id($link);
    }

    function mysql_affected_rows($link_identifier = null) {
        $link = __mysql_ensure_link($link_identifier);
        if (!$link) return -1;
        return @mysqli_affected_rows($link);
    }

    function mysql_error($link_identifier = null) {
        $link = $link_identifier instanceof mysqli ? $link_identifier : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
        if ($link instanceof mysqli) {
            return @mysqli_error($link);
        }
        return (string)@mysqli_connect_error();
    }

    function mysql_errno($link_identifier = null) {
        $link = $link_identifier instanceof mysqli ? $link_identifier : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
        if ($link instanceof mysqli) {
            return (int)@mysqli_errno($link);
        }
        return (int)@mysqli_connect_errno();
    }

    function mysql_close($link_identifier = null) {
        $link = $link_identifier instanceof mysqli ? $link_identifier : ($GLOBALS['__MYSQL_LAST_LINK'] ?? null);
        if ($link instanceof mysqli) {
            $res = @mysqli_close($link);
            if ($GLOBALS['__MYSQL_LAST_LINK'] === $link) {
                $GLOBALS['__MYSQL_LAST_LINK'] = null;
            }
            if (isset($GLOBALS['__MYSQL_LINKS']) && is_array($GLOBALS['__MYSQL_LINKS'])) {
                foreach ($GLOBALS['__MYSQL_LINKS'] as $k => $v) {
                    if ($v === $link) unset($GLOBALS['__MYSQL_LINKS'][$k]);
                }
            }
            return $res;
        }
        return true;
    }

    function mysql_free_result($result) {
        if ($result instanceof mysqli_result) {
            @mysqli_free_result($result);
            return true;
        }
        return false;
    }

    function mysql_data_seek($result, $row_number) {
        if (!($result instanceof mysqli_result)) return false;
        return @mysqli_data_seek($result, (int)$row_number);
    }
}

if (!function_exists('sql_error')) {
    function sql_error($msg = "", $err = "") {
        return false;
    }
}

#[AllowDynamicProperties]
class DB {
	//ส่วนของการเชื่อมต่อ
	var $host = DB_HOST ;
	var $database ;
	var $username ;
	var $password ;
	var $connect_db ;
	var $selectdb ;
	var $db ;
	var $sql ;
	var $table ;
	var $where; 
	var $error = array();
	var $last_insert_id = 0;

	////////////////////// ฟังก์ชั่นต่างๆ //////////////////////
	//เชื่อมต่อดาต้าเบส (ใช้ connection เดิมซ้ำภายใน request เดียว ลด TCP reconnect และ SET NAMES ซ้ำซ้อน)
	function connectdb($db_name="database",$user="username",$pwd="password"){
		if (function_exists('mo_year_creds_for_db')) {
			$__yc = mo_year_creds_for_db($db_name);
			if (!empty($__yc['db_user'])) {
				$user = $__yc['db_user'];
				$pwd  = $__yc['db_pass'];
			}
		}
		$this->database = $db_name;
		$this->username = $user;
		$this->password = $pwd;
		$key = $this->host . '|' . $this->username . '|' . $this->password;
		$reused = isset($GLOBALS['__MYSQL_LINKS'][$key]) && ($GLOBALS['__MYSQL_LINKS'][$key] instanceof mysqli);
		$this->connect_db = mysql_connect($this->host, $this->username, $this->password) or $this->_error();
		$link_id = ($this->connect_db instanceof mysqli) ? spl_object_id($this->connect_db) : 0;
		if (!$reused || !isset($GLOBALS['__MYSQL_SELECTED_DB'][$link_id]) || $GLOBALS['__MYSQL_SELECTED_DB'][$link_id] !== (string)$this->database) {
			$this->db = mysql_select_db($this->database, $this->connect_db) or $this->_error();
			if ($link_id) {
				$GLOBALS['__MYSQL_SELECTED_DB'][$link_id] = (string)$this->database;
			}
		} else {
			$this->db = true;
		}
		return true;
	}

	//ปิดการเชื่อมต่อดาต้าเบส (เก็บ connection ไว้ใช้ต่อใน request เดียวกัน PHP จะปิดให้อัตโนมัติเมื่อจบหน้า)
	function closedb(){
		return true;
	}

	//เพิ่มข้อมูล
	//$db->add_db("table",array("field"=>"value")); 
	function add_db($table="table", $data="data"){
		__mysql_ensure_link();
		$key = array_keys($data); 
        $value = array_values($data); 
		$sumdata = count($key); 
		$add = "";
		$val = "";
		for ($i=0;$i<$sumdata;$i++) 
        { 
            if (empty($add)){ 
                $add="("; 
            }else{ 
                $add=$add.","; 
            } 
            if (empty($val)){ 
                $val="("; 
            }else{ 
                $val=$val.","; 
            } 
            $col = preg_replace('/[^A-Za-z0-9_]/', '', (string)$key[$i]);
            $escaped = mysql_real_escape_string((string)$value[$i]);
            $add=$add.$col; 
            $val=$val."'".$escaped."'"; 
        } 
        $add=$add.")"; 
        $val=$val.")"; 
        $sql="INSERT INTO ".$table." ".$add." VALUES ".$val; 
        if (mysql_query($sql)){ 
            $__ins_id = intval(mysql_insert_id());
            $this->last_insert_id = $__ins_id;
            $__tbl_lc = strtolower(trim((string)$table));
            $__tkk1_tbl = defined('TB_TKK1') ? strtolower(TB_TKK1) : 'web_tkk1';
            $__cmt_tbl  = defined('TB_TKK1_COMMENT') ? strtolower(TB_TKK1_COMMENT) : 'web_tkk1_comment';
            $__app_tbl  = defined('TB_APPROVAL') ? strtolower(TB_APPROVAL) : 'web_approval';
            $__acmt_tbl = defined('TB_APPROVAL_COMMENT') ? strtolower(TB_APPROVAL_COMMENT) : 'web_approval_comment';
            if ($__ins_id > 0 && is_array($data)) {
                if (($__tbl_lc === $__tkk1_tbl || $__tbl_lc === 'web_tkk1') && function_exists('mo_tkk1_save_author_snapshot')) {
                    mo_tkk1_save_author_snapshot($__ins_id, isset($data['posted']) ? $data['posted'] : 0, true);
                } elseif (($__tbl_lc === $__cmt_tbl || $__tbl_lc === 'web_tkk1_comment') && function_exists('mo_tkk1_save_signer_snapshot')) {
                    mo_tkk1_save_signer_snapshot($__ins_id, isset($data['tkk1_id']) ? $data['tkk1_id'] : 0, isset($data['laysen1']) ? $data['laysen1'] : 0, true);
                } elseif (($__tbl_lc === $__app_tbl || $__tbl_lc === 'web_approval') && function_exists('mo_approval_save_requester_snapshot')) {
                    mo_approval_save_requester_snapshot($__ins_id, isset($data['cat']) ? $data['cat'] : 0, array_key_exists('person', $data) ? $data['person'] : null, isset($data['name']) ? $data['name'] : '', true);
                } elseif (($__tbl_lc === $__acmt_tbl || $__tbl_lc === 'web_approval_comment') && function_exists('mo_approval_save_signer_snapshot')) {
                    mo_approval_save_signer_snapshot($__ins_id, isset($data['approval_id']) ? $data['approval_id'] : 0, isset($data['laysen1']) ? $data['laysen1'] : 0, true);
                } elseif (function_exists('mo_comment_snapshot_registry') && function_exists('mo_comment_save_snapshot')) {
                    $__creg = mo_comment_snapshot_registry();
                    if (isset($__creg[$__tbl_lc])) {
                        $__ccfg = $__creg[$__tbl_lc];
                        mo_comment_save_snapshot($__tbl_lc, $__ins_id, isset($data[$__ccfg['parent_col']]) ? $data[$__ccfg['parent_col']] : 0, isset($data[$__ccfg['actor_col']]) ? $data[$__ccfg['actor_col']] : 0, true);
                    }
                }
                if (function_exists('mo_doc_capture_row_snapshots')) {
                    mo_doc_capture_row_snapshots($__tbl_lc, $__ins_id, $data, false);
                }
            }
            if (empty($GLOBALS['MO_SKIP_TELEGRAM_DISPATCH']) && function_exists('mo_telegram_dispatch_db_event')) {
                mo_telegram_dispatch_db_event('insert', $table, $data, $__ins_id, '');
            }
            return true; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
	}

	//แก้ไขข้อมูลแบบหลายฟิลล์ 
	//$db->update_db("tabel",array("field"=>"value"),"where"); 
    function update_db($table="table",$data="data",$where="where"){ 
        __mysql_ensure_link();
        $__tbl_lc = strtolower(trim((string)$table));
        $__user_tbl = defined('TB_user') ? strtolower(TB_user) : 'web_user';
        $__usersch_tbl = defined('TB_usersch') ? strtolower(TB_usersch) : 'web_usersch';
        $__tkk1_tbl = defined('TB_TKK1') ? strtolower(TB_TKK1) : 'web_tkk1';
        $__app_tbl  = defined('TB_APPROVAL') ? strtolower(TB_APPROVAL) : 'web_approval';
        if (is_array($data) && ($__tbl_lc === $__user_tbl || $__tbl_lc === 'web_user') && (function_exists('mo_tkk1_backfill_user_snapshots') || function_exists('mo_approval_backfill_user_snapshots') || function_exists('mo_comment_backfill_user_snapshots'))) {
            foreach (array('category_name', 'posit', 'school', 'work', 'level', 'working') as $__pf_col) {
                if (array_key_exists($__pf_col, $data)) {
                    $__q_u = @mysql_query("SELECT id FROM `" . $table . "` WHERE " . $where);
                    if ($__q_u) {
                        while ($__ru = mysql_fetch_assoc($__q_u)) {
                            if (function_exists('mo_tkk1_backfill_user_snapshots')) {
                                mo_tkk1_backfill_user_snapshots($__ru['id']);
                            }
                            if (function_exists('mo_approval_backfill_user_snapshots')) {
                                mo_approval_backfill_user_snapshots($__ru['id']);
                            }
                            if (function_exists('mo_comment_backfill_user_snapshots')) {
                                mo_comment_backfill_user_snapshots($__ru['id']);
                            }
                            if (function_exists('mo_doc_backfill_user_snapshots')) {
                                mo_doc_backfill_user_snapshots($__ru['id']);
                            }
                        }
                    }
                    break;
                }
            }
        } elseif (is_array($data) && ($__tbl_lc === $__usersch_tbl || $__tbl_lc === 'web_usersch') && array_key_exists('name', $data) && function_exists('mo_comment_backfill_school_snapshots')) {
            $__q_s = @mysql_query("SELECT id FROM `" . $table . "` WHERE " . $where);
            if ($__q_s) {
                while ($__rs = mysql_fetch_assoc($__q_s)) {
                    mo_comment_backfill_school_snapshots($__rs['id']);
                }
            }
        }
        // ----- [ส่วนที่เพิ่มใหม่] ดักจับการส่งหนังสือเพื่อเก็บประวัติ -----
        if (empty($GLOBALS['MO_TKK2_SKIP_AUTO_HISTORY']) && ($table == "web_tkk2" || (defined('TB_TKK2') && $table == TB_TKK2))) {
            if (isset($data['category']) && isset($data['namecom'])) {
                if (preg_match('/id\s*=\s*[\'"]?(\d+)[\'"]?/i', $where, $matches)) {
                    $tkk2_id = $matches[1];
                    // สร้างตารางเก็บประวัติอัตโนมัติหากยังไม่มี
                    mysql_query("CREATE TABLE IF NOT EXISTS web_tkk2_history (
                        history_id INT(11) AUTO_INCREMENT PRIMARY KEY,
                        tkk2_id INT(11) NOT NULL,
                        sender_id VARCHAR(50) NOT NULL,
                        receiver_id VARCHAR(50) NOT NULL,
                        send_date VARCHAR(50) NOT NULL
                    ) ENGINE=MyISAM DEFAULT CHARSET=utf8");
                    
                    // บันทึกประวัติ
                    $sender = mysql_real_escape_string($data['namecom']);
                    $receiver = mysql_real_escape_string($data['category']);
                    $time = time();
                    mysql_query("INSERT INTO web_tkk2_history (tkk2_id, sender_id, receiver_id, send_date) 
                                 VALUES ('$tkk2_id', '$sender', '$receiver', '$time')");
                }
            }
        }
        // --------------------------------------------------

        $key = array_keys($data); 
        $value = array_values($data); 
        $sumdata = count($key); 
        $set=""; 
        for ($i=0;$i<$sumdata;$i++) 
        { 
            if (!empty($set)){ 
                $set=$set.","; 
            } 
            $col = preg_replace('/[^A-Za-z0-9_]/', '', (string)$key[$i]);
            $escaped = mysql_real_escape_string((string)$value[$i]);
            $set=$set.$col."='".$escaped."'"; 
        } 
        $sql="UPDATE ".$table." SET ".$set." WHERE ".$where; 
        if (mysql_query($sql)){ 
            if (is_array($data) && ($__tbl_lc === $__tkk1_tbl || $__tbl_lc === 'web_tkk1') && isset($data['posted']) && function_exists('mo_tkk1_save_author_snapshot')) {
                if (preg_match('/id\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__tm)) {
                    mo_tkk1_save_author_snapshot(intval($__tm[1]), $data['posted'], true);
                }
            } elseif (is_array($data) && ($__tbl_lc === $__app_tbl || $__tbl_lc === 'web_approval') && (isset($data['cat']) || array_key_exists('person', $data) || isset($data['topic'])) && function_exists('mo_approval_save_requester_snapshot')) {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__am)) {
                    mo_approval_save_requester_snapshot(intval($__am[1]), isset($data['cat']) ? $data['cat'] : 0, array_key_exists('person', $data) ? $data['person'] : null, isset($data['name']) ? $data['name'] : '', true);
                }
            } elseif (is_array($data) && function_exists('mo_doc_capture_row_snapshots')) {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dm)) {
                    mo_doc_capture_row_snapshots($__tbl_lc, intval($__dm[1]), $data, false);
                }
            }
            if (function_exists('mo_telegram_dispatch_db_event')) {
                mo_telegram_dispatch_db_event('update', $table, $data, 0, (string)$where);
            }
            return true; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//แก้ไขข้อมูลแบบฟิลล์เดียว
	//$db->update("table","set","where");
	function update($table="table",$set="set",$where="where"){ 
        $sql="UPDATE ".$table." SET ".$set." WHERE ".$where; 
        if (mysql_query($sql)){ 
            return true; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//ลบข้อมูล
	//$db->del("table","where"); 
    function del($table="table",$where="where"){ 
        $sql="DELETE FROM ".$table." WHERE ".$where; 
        if (mysql_query($sql)){ 
            $__tbl_lc = strtolower(trim((string)$table));
            $__tkk1_tbl = defined('TB_TKK1') ? strtolower(TB_TKK1) : 'web_tkk1';
            $__cmt_tbl  = defined('TB_TKK1_COMMENT') ? strtolower(TB_TKK1_COMMENT) : 'web_tkk1_comment';
            $__app_tbl  = defined('TB_APPROVAL') ? strtolower(TB_APPROVAL) : 'web_approval';
            $__acmt_tbl = defined('TB_APPROVAL_COMMENT') ? strtolower(TB_APPROVAL_COMMENT) : 'web_approval_comment';
            if ($__tbl_lc === $__tkk1_tbl || $__tbl_lc === 'web_tkk1') {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dm)) {
                    $__did = intval($__dm[1]);
                    @mysql_query("DELETE FROM `web_tkk1_snapshot` WHERE `tkk1_id`='" . $__did . "'");
                    @mysql_query("DELETE FROM `web_tkk1_comment_snapshot` WHERE `tkk1_id`='" . $__did . "'");
                }
            } elseif ($__tbl_lc === $__cmt_tbl || $__tbl_lc === 'web_tkk1_comment') {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dcid)) {
                    @mysql_query("DELETE FROM `web_tkk1_comment_snapshot` WHERE `comment_id`='" . intval($__dcid[1]) . "'");
                } elseif (preg_match('/\btkk1_id\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dcm)) {
                    @mysql_query("DELETE FROM `web_tkk1_comment_snapshot` WHERE `tkk1_id`='" . intval($__dcm[1]) . "'");
                }
            } elseif ($__tbl_lc === $__app_tbl || $__tbl_lc === 'web_approval') {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dam)) {
                    $__daid = intval($__dam[1]);
                    @mysql_query("DELETE FROM `web_approval_snapshot` WHERE `approval_id`='" . $__daid . "'");
                    @mysql_query("DELETE FROM `web_approval_comment_snapshot` WHERE `approval_id`='" . $__daid . "'");
                }
            } elseif ($__tbl_lc === $__acmt_tbl || $__tbl_lc === 'web_approval_comment') {
                if (preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dacid)) {
                    @mysql_query("DELETE FROM `web_approval_comment_snapshot` WHERE `comment_id`='" . intval($__dacid[1]) . "'");
                } elseif (preg_match('/\bapproval_id\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dacm)) {
                    @mysql_query("DELETE FROM `web_approval_comment_snapshot` WHERE `approval_id`='" . intval($__dacm[1]) . "'");
                }
            } elseif (function_exists('mo_comment_snapshot_registry')) {
                $__creg = mo_comment_snapshot_registry();
                if (isset($__creg[$__tbl_lc])) {
                    $__ccfg   = $__creg[$__tbl_lc];
                    $__etbl   = mysql_real_escape_string($__tbl_lc);
                    $__has_or = (bool)preg_match('/\bOR\b/i', (string)$where);
                    $__has_id = (bool)preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__cidm);
                    $__has_pid = (bool)preg_match('/\b' . preg_quote($__ccfg['parent_col'], '/') . '\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__pidm);
                    if ($__has_id && (!$__has_or || !$__has_pid)) {
                        @mysql_query("DELETE FROM `web_comment_snapshot` WHERE `comment_table`='" . $__etbl . "' AND `comment_id`='" . intval($__cidm[1]) . "'");
                    } elseif ($__has_or) {
                        if ($__has_id) {
                            @mysql_query("DELETE FROM `web_comment_snapshot` WHERE `comment_table`='" . $__etbl . "' AND `comment_id`='" . intval($__cidm[1]) . "'");
                        }
                        if ($__has_pid) {
                            @mysql_query("DELETE FROM `web_comment_snapshot` WHERE `comment_table`='" . $__etbl . "' AND `parent_id`='" . intval($__pidm[1]) . "'");
                        }
                    } elseif ($__has_pid) {
                        @mysql_query("DELETE FROM `web_comment_snapshot` WHERE `comment_table`='" . $__etbl . "' AND `parent_id`='" . intval($__pidm[1]) . "'");
                    }
                } else {
                    foreach ($__creg as $__ctbl => $__ccfg) {
                        if ($__ccfg['parent_tbl'] === $__tbl_lc && preg_match('/\bid\s*=\s*[\'"]?(\d+)[\'"]?/i', (string)$where, $__dpm)) {
                            @mysql_query("DELETE FROM `web_comment_snapshot` WHERE `comment_table`='" . mysql_real_escape_string($__ctbl) . "' AND `parent_id`='" . intval($__dpm[1]) . "'");
                        }
                    }
                }
            }
            return true; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//นับจำนวนแถวข้อมูล
	//$db->num_rows("table","field","where"); 
    function num_rows($table="table",$field="field",$where="where") { 
        if ($where=="") { 
            $where = ""; 
        } else { 
            $where = " WHERE ".$where; 
        } 
        $sql = "SELECT ".$field." FROM ".$table.$where; 
        if($res = mysql_query($sql)){ 
            return mysql_num_rows($res); 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//Query ข้อมูล
	//$res = $db->select_query('SELECT field FROM table WHERE where'); 
    function select_query($sql="sql"){ 
        if ($res = mysql_query($sql)){ 
            return $res; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//นับจำนวนแถวข้อมูล
	//$res = $db->select_query('SELECT field FROM table WHERE where'); 
	//$rows = $db->rows($res); 
    function rows($sql="sql"){ 
      if ($res = mysql_num_rows($sql)){ 
            return $res; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//ดึงค่า array
	//$res = $db->select_query('SELECT field FROM table WHERE where'); 
	//while ($arr = $db->fetch($res)) { 
	//		echo $arr['a']." - ".$arr['c']."<br>\n"; 
	//}
    function fetch($sql="sql"){ 
      if ($res = mysql_fetch_assoc($sql)){ 
            return $res; 
        }else{ 
            $this->_error(); 
            return false; 
        } 
    } 

	//แสดงข้อความผิดพลาด
    function _error(){ 
        $this->error[]=mysql_errno(); 
    } 

}
?>