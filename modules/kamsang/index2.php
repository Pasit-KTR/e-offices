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
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top><BR><hr>	
				<TABLE width="500" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk7&op=tkk7_del&action=multidel" name="myform" method="post">
 <table width="200" align=center cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td  align=center width="200"><font size=4 color="#FFFFFF"><B>เลขทะเบียนคำสั่ง</B></font></td>
  </tr>  
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 1 ;
$SUMPAGE = $db->num_rows(TB_KAMSANG,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['kamsang'] = $db->select_query("SELECT * FROM ".TB_KAMSANG." WHERE year='".$arr['year']['name']."' ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['kamsang'] = $db->fetch($res['kamsang']))
	{
	if ($count==0) { echo "<TR>"; }
?>

			<tr bgcolor="#E6FEDE">
<td align="center" ><font size=4 color="#FF0000">
  <B><?php echo $arr['kamsang']['idtabain'];?>/<?php echo $arr['kamsang']['year'];?></B><BR>
<?php 
$count++;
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
<BR>
				<BR><BR>
			<!-- End kamsang -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

<BR><BR><BR>
