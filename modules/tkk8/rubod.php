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
<TABLE align=center  cellSpacing=0 cellPadding=0 width=100% height="450"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<form name="form3" method="post" action="?name=tkk8&file=tabainschool">
  <table width=100%   border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td width="700"  class="unnamed2"><div align="right"></div></td>
		<td width="100" class="unnamed2"><div align="left"><strong>ระบุเงื่อนไข</strong></div></td>
		<td width="100"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="110"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
<BR>
		  <!-- tkk8 -->
<table width="100%" border="0" cellspacing="0" cellpadding="0">
	<tr>
	<td width="100%" valign="top"><div align="left">
</td>
  </tr>
</table>
<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>

 <table width="100%" cellspacing="1" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
		<td  align=center width="15"><font color="#FFFFFF"><B></B></font></td>
		<td  align=center width="100"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
		<td  align=center width="420"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="150" align=center ><font color="#FFFFFF"><B>ว/ด/ป/ที่ส่ง</B></font></td>
		<td width="200"  align=center ><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="80"  align=center ><font color="#FFFFFF"><B>ดูเอกสาร</B></font></td>
  </tr>  
 <?php 

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK8,"id","$SQLwhere category like '%,".$arr['user']['sangkad'].",%'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE category like '%,".$arr['user']['sangkad'].",%' ORDER BY update_date DESC LIMIT $goto, $limit ");
$count=0;
$i=1;
while($arr['tkk8'] = $db->fetch($res['tkk8']))
	{
	if ($count==0) { echo "<TR>"; }

			$sql2="select * from web_tkk8_comment where tkk8_id='".$arr['tkk8']['id']."' and catno = '".$arr['user']['sangkad']."'";
		
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);

			$result2 = mysql_fetch_array($dbquery2);

			if($num_rows2==0)
			{
				?>
<?php 
					 if($arr['comment']['catno']=="like '%".$arr['user']['sangkad']."%'"){ 	  
?>
			<tr bgcolor="#FFCCCC">	
			<td valign="top"align="center" ><IMG SRC="images/crut.png" width="15"></td> 
			<td valign="top"align="center" ><font color="#FF0000"><?php echo $arr['tkk8']['tabain'];?></font></td> 
			<td valign="top"><a href="javascript:NewWindow('popup2.php?name=tkk8&file=readtkk8_1&id=<?php echo $arr['tkk8']['id'];?>','acepopup','750','700','center','front');"><font color="#FF0000"  face="MS Sans Serif, Tahoma, sans-serif"><?php echo $arr['tkk8']['topic'];?></A><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk8']['post_date'], "images/icon_new.gif");?></font></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','');?></font></CENTER></td>
			<td valign="top"><CENTER><font color="#FF0000"><?php  echo $arr['tkk8']['posted'];?></font></CENTER></td>
			<form ACTION="demopost.php" METHOD="post" NAME="yourform" TARGET="_blank">
</form>
			<td valign="top"><CENTER>
			<FORM NAME="form2" METHOD=POST ACTION="?name=tkk8&file=comment&id=<?php echo $arr['tkk8']['id'];?>"TARGET="_blank">
	<INPUT TYPE="hidden" NAME="CATNO" style="width:150px" VALUE="<?=$arr['usersch']['id'];?> "  readonly style=\"color: #FF0000" > 
	<INPUT TYPE="submit" value="จัดเก็บ"style="background-color:#FFFF99"></FORM>
	</CENTER></td>
<?php  } else {
		 echo "";
	 }?>
			<?php  } else {

			if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#E6FE99" ><?php 
			} ?>

			<td valign="top"align="center" ><IMG SRC="images/crut.png" width="15"></td> 
			<td valign="top"align="center" ><?php echo $arr['tkk8']['tabain'];?></td> 
			<td valign="top"><a href="javascript:NewWindow('popup2.php?name=tkk8&file=readtkk8_1&id=<?php echo $arr['tkk8']['id'];?>','acepopup','750','700','center','front');"><?php echo $arr['tkk8']['topic'];?></A></td>
			<td valign="top"><CENTER><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','');?></CENTER></td>
			<td valign="top"><CENTER><?php  echo $arr['tkk8']['posted'];?></CENTER></td>
			<td valign="top"><CENTER> <font color="#339900"><a href="?name=tkk8&file=readtkk8_od&id=<?php echo $arr['tkk8']['id'];?>"><img alt=ดู src="images/View.png" /></A></font></CENTER></td>

			<?php 
			}
			?>

		</TR>
	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 

		</td>
</tr>																																		
</table>

 </form>		
 </TR>
 </TD>
 </TABLE>
<?php 
				SplitPage($page,$totalpage,"?name=tkk8&file=rubod&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
