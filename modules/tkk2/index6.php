<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- tkk2 -->
     <BR>
<TABLE width="770" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk2&op=tkk2_del&action=multidel" name="myform" method="post">
 <table align=center width="770" cellspacing="2" cellpadding="1" background="images/1234.jpg">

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
	$SUMPAGE = $db->num_rows(TB_TKK2,"id","category");
	$page=$_GET['page'];
	if (empty($page)){
	$page=1;
}

$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
while($arr['tkk2'] = $db->fetch($res['tkk2']))
	{
 if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FEDE" class="unnamed2"><?php 
} ?>

			<tr>
   
     <td valign="top"><center><A HREF="popup.php?name=tkk2&file=addarea&op=tkk2_add" onClick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 900, objectHeight: 800} )" class="highslide"></center>
	 <div align=center><b>เลขทะเบียนรับ : <?=$arr['tkk2']['idtabain'];?><BR>|<A HREF="?name=tkk2&file=addgroupno&op=tkk2_add"><font color="#ff0000">ลงรับหนังสือภายนอกไม่มีเลข</FONT></a>|
	 </b></div>
	 </td>
</TR>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>

 </form>		</TR></TD></TABLE>
				
			<!-- End tkk2 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
