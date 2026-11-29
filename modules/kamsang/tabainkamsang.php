<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
  <table width=100%  height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
		<form name="form3" method="post" action="?name=kamsang&file=tabainkamsang">
		<table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
			<tr class="unnamed1">
				<td align="left" width="60%" class="unnamed2"><A HREF="?name=kamsang&file=tabainkamsang">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนคำสั่ง <?=WEB_AREA;?></B></td>
				<td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหนังสือที่ต้องการคันหา&nbsp;&nbsp;</B> </div></td>
				<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
				<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
			</tr>
		</table>
  </form>
<br>
<table width="100%"   border="0" align="center" cellpadding="1" cellspacing="1" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height=25 bgcolor="#6dbae0">
		<td width="5%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>แก้ไข</B></div></font></td>
		<td width="10%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>เลขที่คำสั่ง</B></div></font></td>
		<td  width="40%"class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">เรื่อง</div></font></td>
		<td width="15%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>ทั้งนี้ต้งแต่วันที่</B></div></font></td>
		<td width="15%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>สั่ง ณ วันที่</B></div></font></td>
		<td width="15%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>ไฟล์แนบ</B></div></font></td>
	</tr>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['category'] = $db->fetch($res['category']);
 ?>
 <?php 
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_KAMSANG,"id","$SQLwhere  year='".$arr['category']['name']."' and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$search=$_POST['search'];
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['kamsang'] = $db->select_query("SELECT * FROM ".TB_KAMSANG." WHERE  year='".$arr['category']['name']."' and topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  ORDER BY id DESC LIMIT $goto, $limit   ");

while($arr['kamsang'] = $db->fetch($res['kamsang']))
	{
 ?>
<tr bgcolor="#FFFFFF" >
<td align="center"><A HREF="?name=kamsang&file=addedit&op=kamsang_edit&id=<?php echo $arr['kamsang']['id'];?>"><B><img alt=แก้ไข src=" images/admin/edit.gif" ></B></a></td>
	<td align="center"><?php  echo $arr['kamsang']['idtabain']; ?>/<?php  echo $arr['kamsang']['year']; ?></td>
	<td align="left"><?php  echo $arr['kamsang']['topic']; ?></td>
	<td valign="top"align="left">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date']),'','');?></td>
	<td valign="top"align="left">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date1']),'','');?></td>
	<td  valign="top" align="center">
<?php 
					 if($arr['kamsang']['full_text']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_text'];?>">ไฟล์ 1</A>,
<?php  } else {echo "ไม่มีไฟล์แนบ";}?>
 <?php 
					 if($arr['kamsang']['full_texts']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_texts'];?>">ไฟล์ 2</A>,
<?php  } ?>
 <?php 
					 if($arr['kamsang']['full_textu']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_textu'];?>">ไฟล์ 3</A>,
<?php  } ?>
 <?php 
					 if($arr['kamsang']['full_texto']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_texto'];?>">ไฟล์ 4</A>,
<?php  } ?>
</div>
</td>
</tr>
<tr>
<td colspan="6" height="1" class="dotline" color=FFFF00></td>
</tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=kamsang&file=tabainkamsang&op=kamsang_read");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
			</td>
			</tr>
			</table>	

