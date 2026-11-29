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
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?> 
<A HREF="?name=tkk3&file=bookperson">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>แฟ้มส่งหนังสือเวียนภายในของ<?php  echo $arr['user']['category_name'];?></B>
<form action="?name=tkk3&file=index2&op=tkk3_del&action=multidel" name="myform" method="post">
 <table width="100%"  align=center cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%" align="center"><font color="#FFFFFF"><B>ปี</B></font></td>
   <td width="75%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="15%" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
	<td width="5%"  align="center"><font color="#FFFFFF"><B>ลบ</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK3,"id","$SQLwhere cat ='".$arr['user']['id']."'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE cat ='".$arr['user']['id']."'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk3'] = $db->fetch($res['tkk3']))
	{
	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#FFFFFF" ><?php 
			} ?>
		<td valign="top"align="center"><?php echo $arr['tkk3']['year'];?></td>
		<td valign="top"><a href="?name=tkk3&file=readtkk3&id=<?php echo $arr['tkk3']['id'];?>"><?php echo $arr['tkk3']['topic'];?></a></td>
		<td valign="top" align="center" ><?php echo ThaiTimeConvert($arr['tkk3']['post_date'],'','2');?></td>
		<td valign="top"align="center" ><input type="checkbox" name="list[]" value="<?php  echo $arr['tkk3']['id'];?>"></td> 
		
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
 <input type="submit" name="submit" value="ลบเอกสาร" onclick="return delConfirm(document.myform)"style="background-color:#FFFF99">&nbsp;
 </div> 
 </form>	
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
	<div align=right>
<?php 
SplitPage($page,$totalpage,"?name=tkk3&file=bookperson&op=tkk3_read&category=".$_GET['category']."");
echo $ShowSumPages ;
echo $ShowPages ;
?>
</div>