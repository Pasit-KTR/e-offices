<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0 align="center">
      <TBODY>
        <TR>
          <TD align="center" vAlign=top><BR>
&nbsp;&nbsp;<font face="'thaisans_neuelight'" COLOR="blue"size=5px>ระบบสืบค้นข้อมูล</FONT>
	<table cellspacing="2" cellpadding="2" align="center"width="700" bgcolor=#FFFFFF border="0">
		 <tr>
		 <td width=200 bgcolor=#FFFF99 align=right>&nbsp;&nbsp;&nbsp;ทะเบียนรับ :</td>
		 <td width=500>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainrub&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
		 <tr>
		 <td align=right bgcolor=#FFFF99>  &nbsp;&nbsp;&nbsp;ทะเบียนส่ง :</td>
		 <td>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainsent&op=read&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
		 <tr>
		 <td align=right bgcolor=#FFFF99>&nbsp;&nbsp;&nbsp;ทะเบียนคำสั่ง :</td>
		 <td>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainkamsang&op=kamsang_read&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
	
<tr>
<td align=right bgcolor=#FFFF99>&nbsp;&nbsp;&nbsp;ทะเบียนหนังสือเวียน :</td>
 <td>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainbook1&op=tkk3_read&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
<tr>
<td align=right bgcolor=#FFFF99>&nbsp;&nbsp;&nbsp;ทะเบียนไปราชการ :</td>
 <td>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainratchakan&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
<tr>
<td align=right bgcolor=#FFFF99>&nbsp;&nbsp;&nbsp;ทะเบียนบันทึกเสนอแฟ้ม :</td>
 <td>
<?php 
$_GET['category'] = intval($_GET['category']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id ASC ");
while($arr['category'] = $db->fetch($res['category'])){
echo '<a href="?name=searchuser&file=tabainban&year='.$arr['category']['name'].'"><span>'.$arr['category']['name'].'</a></span></b>&nbsp&nbsp;';
}
?>
</td>
</tr>
</table>
	</td>
	 </tr>
			</TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
