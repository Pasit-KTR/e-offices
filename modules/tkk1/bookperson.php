<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<SCRIPT LANGUAGE='JAVASCRIPT' TYPE='TEXT/JAVASCRIPT'>
 <!--
var win=null;
function NewWindow(mypage,myname,w,h,pos,infocus){
if(pos=="random"){myleft=(screen.width)?Math.floor(Math.random()*(screen.width-w)):100;mytop=(screen.height)?Math.floor(Math.random()*((screen.height-h)-75)):100;}
if(pos=="center"){myleft=(screen.width)?(screen.width-w)/2:100;mytop=(screen.height)?(screen.height-h)/2:100;}
else if((pos!='center' && pos!="random") || pos==null){myleft=0;mytop=20}
settings="width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";win=window.open(mypage,myname,settings);
win.focus();}
// -->
</script>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 align=center  border=0>
      <TBODY>
		<TR>
			<TD colspan="3" valign="top" >
			<div align=center><A HREF="index.php">แฟ้มบันทึกข้อความของฉัน<B></A></div>
<form action="?name=report&file=index2&op=report_del&action=multidel" name="myform" method="post">
 <table width="100%"  align=center cellspacing="1" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="50%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="20%" align="center"><font color="#FFFFFF"><B>ไฟล์แนบ</B></font></td>
	<td width="10%"  align="center"><font color="#FFFFFF"><B>แนบไฟล์เพิ่ม</B></font></td>
	<td width="20%"  align="center"><font color="#FFFFFF"><B>ดำเนินการ</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 100 ;
$SUMPAGE = $db->num_rows(TB_TKK1,"id","$SQLwhere posted ='".$arr['user']['id']."'  and category !='o' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE category ='".$arr['user']['id']."'  and comment1='รอเสนอแฟ้ม' or category ='".$arr['user']['id']."'  and comment1='รอเสนอ' or category ='".$arr['user']['id']."'  and edit='5' or category ='".$arr['user']['id']."'  and comment3='ขอพบ'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk1'] = $db->fetch($res['tkk1']))
	{
	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#FFFFFF" ><?php 
			} ?>
<?php 
					 if(($arr['tkk1']['edit']) OR ($arr['tkk1']['comment1']=='แก้ไข')){ 	  
?>
		<td valign="top">      <IMG SRC="myoffice/<?php  echo $arr['tkk1']['praphet'];?>.png">&nbsp;&nbsp;<?php echo $arr['tkk1']['topic'];?><A HREF="javascript:NewWindow('popup2.php?name=tkk1&file=readtkk1&id=<?php echo $arr['tkk1']['id'];?>','acepopup','1024','720','center','front');"> [ ดูตัวอย่าง ]</A></td>
		<td valign="top" >
<?php 
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file']))
	{
?>	
<?php 
$str = $arr['tkk1file']['name'];
$cutstr = substr($str,0,30);
echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" >".$cutstr."</A>";
// 
?>

<font color=red><a href="javascript:Confirm('?name=tkk1&file=addfile&op=tkk1_del&id=<?php  echo $arr['tkk1file']['id'];?>&prefix=<?php  echo $arr['tkk1file']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><img src="images/delete.gif"  border="0" alt="ลบ" ></a></font><BR>
		
	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
	
			</td>

<td valign="top" align="center"  >
<a href="?name=tkk1&amp;file=addfile&amp;op=tkk1file_add&amp;id=<?php echo intval($arr['tkk1']['id']);?>" class="btn btn-primary btn-sm text-nowrap fw-semibold">📎 แนบไฟล์</a></td>
<td valign="top" align="center"  >
<A HREF="?name=tkk1&file=sent&op=tkk1_edit&id=<?php  echo $arr['tkk1']['id'];?>"><font color=red>เสนอแฟ้ม</font></A>
<BR>
 <?php 
					 if(($arr['tkk1']['edit']) OR ($arr['tkk1']['comment1']=='แก้ไข')){ 	  
?>
<hr>
<A HREF="?name=tkk1&file=addedit&op=tkk1_edit&id=<?php  echo $arr['tkk1']['id'];?>">แก้ไขบันทึก</font></A>
		  <?php  } else {
		 echo "";
	 }?>
</td>

	 <?php  }?>

		</TR>
	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 																																	
</table>

 </form>	
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
	<div align=right>
<?php 
SplitPage($page,$totalpage,"?name=tkk1&file=bookperson&op=tkk1_read&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo $ShowPages ;
?>
</div>