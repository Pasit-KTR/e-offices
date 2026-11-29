<?php 
//หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/config\.in\.php/i", $PHP_SELF ?? "")) {
    Header("Location: ../index.php");
    die();
}

?>