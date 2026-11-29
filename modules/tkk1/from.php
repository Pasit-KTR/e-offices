<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
?>
<div class="container-fluid px-0">
  <div class="card border-0 shadow-sm mx-auto" style="max-width: 600px;">
    <div class="card-header bg-white py-3 text-center">
      <h5 class="fw-bold text-primary mb-0">📂 ตรวจสอบเอกสารที่เสนอผู้อำนวยการกลุ่ม</h5>
    </div>
    <div class="card-body p-3 p-md-4">
<?php 
if($_GET['op'] == "tkk1_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
?>
      <div class="list-group">
<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1'  ORDER by id ");
		while ($arr['category'] = $db->fetch($res['category'])){
?>
        <a href="?name=tkk1&file=indexod2&op=tkk1_read&kom=<?=$arr['category']['category_name'];?>" class="list-group-item list-group-item-action fw-semibold text-primary d-flex align-items-center gap-2">
          <span>👤</span>
          <span><?=$arr['category']['category_name'];?></span>
        </a>
<?php 
		}
?>
      </div>
<?php
	}
}
?>
    </div>
  </div>
</div>
