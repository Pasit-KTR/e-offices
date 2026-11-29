<?php 
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
<div class="container-fluid px-0">
  <div class="card border-0 shadow-sm">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <a href="?name=tkk7&file=index" class="btn btn-sm btn-outline-secondary">⬅️ ย้อนกลับ</a>
          <h5 class="fw-bold mb-0">📥 เอกสารเข้าใหม่ ของ <?php echo $arr['usersch']['name']; ?></h5>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered table-hover table-sm align-middle mb-0">
          <thead class="table-primary text-center">
            <tr>
              <th style="width: 48px;"></th>
              <th style="width: 12%;">เลขหนังสือ</th>
              <th style="width: 48%;">เรื่อง</th>
              <th style="width: 20%;">จาก</th>
              <th style="width: 90px;">ดูเอกสาร</th>
              <th style="width: 100px;">สถานะ</th>
            </tr>
          </thead>
          <tbody>
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE category like '%,".$arr['usersch']['id'].",%'  ORDER by update_date DESC ");
$count=0;
$i=1;
while($arr['tkk7'] = $db->fetch($res['tkk7']))
	{
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK7_COMMENT." WHERE tkk7_id='".$arr['tkk7']['id']."' and catno='".$arr['usersch']['id']."' ORDER BY id ");
	$arr['comment'] = $db->fetch($res['comment']);		
?>
<?php 
		if(($arr['tkk7']['id']!=$arr['comment']['tkk7_id'])AND($arr['usersch']['id']!=$arr['comment']['catno'])){ 	  
?>
            <tr>
              <td class="text-center"><img src="images/krut.png" width="15" alt=""></td>
              <td class="text-danger text-nowrap"><?php echo $arr['tkk7']['tabain']; ?></td>
              <td>
                <div class="text-danger fw-semibold">
                  <img src="myoffice/<?php echo $arr['tkk7']['praphet']; ?>.png" width="10" height="10" alt="">&nbsp;<?php echo $arr['tkk7']['topic']; ?>
                </div>
                <div class="small mt-1 d-flex flex-wrap align-items-center gap-2">
                  <span class="fw-semibold text-dark">เอกสาร :</span>
<?php 
					 if($arr['tkk7']['full_text']){ 	  
?>
                  <a href="data/tkk7/<?=$arr['tkk7']['full_text'];?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">📎 หนังสือนำ</a>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_texts']){ 	  
?>
                  <a href="data/tkk7/<?=$arr['tkk7']['full_texts'];?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">📎 สิ่งที่ส่งมาด้วย 1</a>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_textu']){ 	  
?>
                  <a href="data/tkk7/<?=$arr['tkk7']['full_textu'];?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">📎 สิ่งที่ส่งมาด้วย 2</a>
<?php  } else {echo "";}?>
<?php 
					 if($arr['tkk7']['full_texto']){ 	  
?>
                  <a href="data/tkk7/<?=$arr['tkk7']['full_texto'];?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">📎 สิ่งที่ส่งมาด้วย 3</a>
<?php  } else {echo "";}?>
                </div>
              </td>
              <td class="text-center text-danger">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['tkk7']['posted']."' ORDER BY id ");
	$arr['usersch'] = $db->fetch($res['usersch']);	
?>
                <?php echo $arr['usersch']['name']; ?>
              </td>
              <td class="text-center">
                <a href="?name=tkk7&file=readtkk7_1&id=<?php echo $arr['tkk7']['id']; ?>" class="btn btn-sm btn-outline-primary text-nowrap">📄 อ่าน</a>
              </td>
              <td class="text-center">
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
                <form name="form2" method="post" action="?name=tkk7&file=comment&id=<?php echo $arr['tkk7']['id']; ?>" class="m-0">
                  <input type="hidden" name="CATNO" value="<?=$arr['usersch']['id'];?> ">
                  <input type="submit" value="จัดเก็บ" name="submit" class="btn btn-sm btn-warning fw-semibold text-nowrap">
                </form>
              </td>
            </tr>
<?php 
			}
?>
<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
