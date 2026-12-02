<?php 
/*


ตัวคอนฟิกในการควบคุมระบบเว็บไซต์ 
*/

//หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/config\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
    Header("Location: ../index.php");
    die();
}
// คงไฟล์ไว้เพื่อความเข้ากันได้กับโค้ดเดิม (ค่าคอนฟิกหลักทั้งหมดอยู่ใน includes/config.in.php)
?>