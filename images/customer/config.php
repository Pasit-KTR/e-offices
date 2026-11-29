<?php 
/*


ตัวคอนฟิกในการควบคุมระบบเว็บไซต์ 
*/

//หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/config\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
    Header("Location: ../index.php");
    die();
}
//MAXSITE Version
//MYOffice Version
define("_SCRIPT","T&T-2022  All rights reserved ระบบสำนักงานอิเล็กทรอนิกส์  "); 
define("ict","Myoffice V 4.6 final : power by ทวีรัตน์  เทพนะ : taweerath2008@hotmail.com : ลิขสิทธิ์ ") ; 
// WEB_EMAIL, _MNAME, _MFILE ถูก define ไว้แล้วใน includes/config.in.php
?>