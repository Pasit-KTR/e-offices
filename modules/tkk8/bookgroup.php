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
<TABLE cellSpacing=0 cellPadding=0 width=1000 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>

		  <!-- tkk4 -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=tkk3&file=index2&op=tkk3_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
 <td width="20"  align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width=""align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="170" align="center"><font color="#FFFFFF"><B>ผู้ส่ง</B></font></td>
   <td width="150" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
   <td width="100" align="center"><font color="#FFFFFF"><B>สถานะการรับ</B></font></td>
 <td width="60"  align="center"><font color="#FFFFFF"><B>ลบ</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_TKK3,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE namecom ='".$arr['user']['category_name']."'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk3'] = $db->fetch($res['tkk3']))
	{
	if ($count==0) { echo "<TR>"; }


	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#E6FE99" ><?php 
			} ?>

		<td valign="top"align="center" >
<?php  echo"".$i?>
		</td> 
		<td valign="top">
			<a href="javascript:NewWindow('popup2.php?name=tkk3&file=readtkk3_1&id=<?php echo $arr['tkk3']['id'];?>','acepopup','650','400','center','front');"><?php echo $arr['tkk3']['topic'];?></a> <?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk3']['post_date'], "images/icon_new.gif");?>
		</td>
		
		<td valign="top"><CENTER>	
			<?php  echo $arr['tkk3']['posted'];?> </CENTER>
		</td>
		<td valign="top" align="center" ><IMG SRC="images/img_palakorn/mdate.gif">
			<?php echo ThaiTimeConvert($arr['tkk3']['post_date'],'','2');?>
		</td>
		<td valign="top" align="center"  ><IMG SRC="images/img_palakorn/find.gif">
			<a href="javascript:NewWindow('popup2.php?name=tkk3&file=readtkk3&id=<?php echo $arr['tkk3']['id'];?>','acepopup','450','400','center','front');">ตรวจสอบการรับ</a> 
		</td>
<td valign="top"align="center" >
<input type="checkbox" name="list[]" value="<?php  echo $arr['tkk3']['id'];?>">
		</td> 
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
<div align="right">
 <input type="hidden" name="ACTION" value="tkk3_del">
 <input type="submit" value="ลบเอกสาร" onclick="return delConfirm(document.myform)">
 </div>
<?php 
				SplitPage($page,$totalpage,"?name=tkk3&file=bookgroup&op=tkk3_group&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?>
 </form>		
			
				<BR><BR>
			<!-- End tkk3 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

<BR><BR><BR>
