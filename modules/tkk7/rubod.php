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
<TABLE cellSpacing=0 cellPadding=0 width=100% height="390"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?> 
<form name="form3" method="post" action="?name=tkk7&file=rubod">
  <table width=100%   border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td width="700"  class="unnamed2"><div align="left"><A HREF="?name=tkk7&file=rubod&category=<?php echo $arr['usersch']['id'];?>">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือราชการจากหน่วยงานในระบบ ของ<?php echo $arr['user']['school'];?></B></div></td>
		<td width="230"  align="right" ><div align="right"><strong>ระบุคำที่ต้องค้นหา</strong>&nbsp;&nbsp;</div></td>
		<td width="100"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="70"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD vAlign=top>
<TABLE align=center  cellSpacing=0 cellPadding=0 width=100% height="450"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top >
<TABLE width="100%" align=center cellSpacing=1 cellPadding=1 border=0>
  <tr bgcolor="#336633" height=25>
		<td  align=center width="15"><font color="#FFFFFF"><B></B></font></td>
		<td  align=center width="100"><font color="#FFFFFF"><B>ที่ ศธ</B></font></td>
		<td  align=center width="400"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="200"  align=center ><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="90" align=center ><font color="#FFFFFF"><B>ดูเอกสาร</B></font></td>
		<td width="100" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
  </tr>  
 <?php 


//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_TKK7,"id","$SQLwhere topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and category like '%,".$arr['user']['sangkad'].",%' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk7'] = $db->select_query("SELECT * FROM ".TB_TKK7." WHERE topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and category like '%,".$arr['user']['sangkad'].",%'  ORDER BY post_date DESC LIMIT $goto, $limit ");
$count=0;
$i=1;
while($arr['tkk7'] = $db->fetch($res['tkk7']))
	{

$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['tkk7']['posted']."' ");
$arr['usersch'] = $db->fetch($res['usersch']);
	if ($count==0) { echo "<TR>"; }

			$sql2="select * from web_tkk7_comment where tkk7_id='".$arr['tkk7']['id']."' and catno ='".$arr['user']['sangkad']."' ";
		
			$dbquery2 = mysql_query($sql2);
			$num_rows2 = mysql_num_rows($dbquery2);

			$result2 = mysql_fetch_array($dbquery2);

			if($num_rows2==0)
			{
				?>

			<?php  } else {

			if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#E6FE99" ><?php 
			} ?>
			<td valign="top"align="center" ><IMG SRC="images/crut.png" width="15"></td> 
			<td valign="top"><?php echo $arr['tkk7']['tabain'];?></td> 
			<td valign="top"><?php echo $arr['tkk7']['topic'];?></td>
			<td valign="top"><CENTER><?php  echo $arr['usersch']['name'];?></CENTER></td>
			<td valign="top"><CENTER><a href="?name=tkk7&file=readtkk7_4&id=<?php echo $arr['tkk7']['id'];?>"><img alt=ดู src="images/View.png" /></A></CENTER></td>
			<td valign="top"><CENTER> <font color="#339900"> รับแล้ว</font></CENTER></td>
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
 <div align=right>
<?php 
				SplitPage($page,$totalpage,"?name=tkk7&file=rubod&search=$search&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?>
</div>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
