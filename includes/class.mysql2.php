<?php
if (preg_match("/class.mysql2?.php/i", $_SERVER['PHP_SELF'] ?? '')) {
    Header("Location: ../index.php");
    die();
}

require_once(dirname(__FILE__) . "/class.mysql.php");
?>