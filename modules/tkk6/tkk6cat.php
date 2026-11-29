<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['me'] = $db->select_query("SELECT work,la,status FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['me'] = $db->fetch($res['me']);
// ตรวจสิทธิ์ เจ้าหน้าที่วันลา (เงื่อนไขเดียวกับเมนู "บันทึกวันลาสะสม" ใน index.php)
if (!((($arr['me']['work']=='10')OR($arr['me']['la']=='10'))AND($arr['me']['status']==1))) {
	echo "<p style=\"padding:40px;text-align:center\">หน้านี้สำหรับเจ้าหน้าที่วันลาเท่านั้น</p>";
	return;
}

// ปีงบประมาณล่าสุด
$res['yearla'] = $db->select_query("SELECT name FROM ".TB_YEARLA_CAT." ORDER BY id DESC LIMIT 1");
$arr['yearla'] = $db->fetch($res['yearla']);
$yearla = mysql_real_escape_string($arr['yearla']['name']);

// บุคลากร + กลุ่ม + สิทธิวันลาของปีนี้ (ถ้ามีหลายรายการ ใช้รายการแรก) ในคำสั่งเดียว
$res['user'] = $db->select_query("SELECT u.id, u.category_name, w.category_name AS working_name, c.id AS cat_id, c.cumulative, c.claim
	FROM ".TB_user." u
	LEFT JOIN ".TB_WORKING_CAT." w ON w.id = u.working
	LEFT JOIN ".TB_TKK6_CAT." c ON c.id = (SELECT MIN(id) FROM ".TB_TKK6_CAT." WHERE cat = u.id AND yearla = '$yearla')
	WHERE u.level>3 AND u.status!='2'
	ORDER BY u.work, u.working DESC, u.id");
?>
<style>
.lv { padding: 20px 1% 32px; }
.lv-scroll { overflow-x: auto; }
.lv-table { width: 100%; min-width: 640px; border-collapse: separate; border-spacing: 2px; color: #000; }
.lv-table caption { padding: 0 0 12px; font: bold 24px/1.3 'THSarabunNew', sans-serif; text-align: center; }
.lv-table th, .lv-table td { font: 19px/1.3 'THSarabunNew', sans-serif; padding: 2px 10px; }
.lv-table th { background: #99ccff; font-weight: bold; padding: 8px 10px; text-align: center; }
.lv-table td, .lv-table tbody th { background: #4299f8 url(images/124.jpg) repeat-x; vertical-align: middle; }
.lv-table tbody th { font-weight: normal; text-align: left; }
.lv-table tbody tr:hover td, .lv-table tbody tr:hover th { box-shadow: inset 0 0 0 999px rgba(255,255,255,.28); }
.lv-no, .lv-num, .lv-actcell { text-align: center; font-variant-numeric: tabular-nums; }
.lv-no { width: 3em; }
.lv-none { text-align: center; color: #0b2447; font-style: italic; }
.lv-act { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 44px; min-width: 44px; padding: 0 12px; border-radius: 6px; color: #000; font-weight: bold; text-decoration: none; }
.lv-act img { width: 16px; height: 16px; }
.lv-act:hover { background: rgba(255,255,255,.45); }
.lv-act:focus-visible { outline: 3px solid #0b2447; outline-offset: 1px; }
.lv-add { background: #fff; }
.lv-add:hover { background: #e8f2ff; }
</style>
<div class="lv">
<div class="lv-scroll">
<table class="lv-table">
	<caption>ทะเบียนแสดงสิทธิวันลาพักผ่อนของบุคลากร ปีงบประมาณ <?=htmlspecialchars($arr['yearla']['name']);?></caption>
	<thead>
	<tr>
		<th scope="col">ที่</th>
		<th scope="col">ชื่อ - สกุล</th>
		<th scope="col">กลุ่ม</th>
		<th scope="col">วันลาสะสม</th>
		<th scope="col">สิทธิการลาปีนี้</th>
		<th scope="col">จัดการ</th>
	</tr>
	</thead>
	<tbody>
<?php 
$i = 1;
while($arr['user'] = $db->fetch($res['user'])){
	$name = htmlspecialchars($arr['user']['category_name'], ENT_QUOTES);
?>
	<tr>
		<td class="lv-no"><?=$i;?></td>
		<th scope="row"><?=$name;?></th>
		<td><?=htmlspecialchars($arr['user']['working_name']);?></td>
<?php  if ($arr['user']['cat_id']) { ?>
		<td class="lv-num"><?=($arr['user']['cumulative']!=='' ? htmlspecialchars($arr['user']['cumulative']) : '–');?></td>
		<td class="lv-num"><?=($arr['user']['claim']!=='' ? htmlspecialchars($arr['user']['claim']) : '–');?></td>
		<td class="lv-actcell"><a class="lv-act" href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_edit&amp;id=<?=$arr['user']['cat_id'];?>" aria-label="แก้ไขสิทธิวันลา <?=$name;?>"><img src="images/edit.gif" alt="">แก้ไข</a></td>
<?php  } else { ?>
		<td class="lv-none" colspan="2">ยังไม่บันทึกสิทธิปี <?=htmlspecialchars($arr['yearla']['name']);?></td>
		<td class="lv-actcell"><a class="lv-act lv-add" href="?name=admin&amp;file=tkk6_cat&amp;op=tkk6cat_add&amp;id=<?=$arr['user']['id'];?>" aria-label="เพิ่มสิทธิวันลา <?=$name;?>"><img src="images/icon/plus.gif" alt="">เพิ่ม</a></td>
<?php  } ?>
	</tr>
<?php 
	$i++;
}
?>
	</tbody>
</table>
</div>
</div>
