<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width=100%   height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <TR>
		<TD Valign="top" >
<TABLE align="center"  cellSpacing=0 cellPadding=0 width=900  border=0>
		<TR >
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth1','acepopup','1024','720','center','front');">มกราคม</A></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth2','acepopup','1024','720','center','front');">กุมภาพันธ์</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth3','acepopup','1024','720','center','front');">มีนาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth4','acepopup','1024','720','center','front');">เมษายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth5','acepopup','1024','720','center','front');">พฤษภาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth6','acepopup','1024','720','center','front');">มิถุนายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth7','acepopup','1024','720','center','front');">กุรกฎาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth8','acepopup','1024','720','center','front');">สิงหาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth9','acepopup','1024','720','center','front');">กันยายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth10','acepopup','1024','720','center','front');">ตุลาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth11','acepopup','1024','720','center','front');">พฤศจิกายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="javascript:NewWindow('popup2.php?name=tkk4&file=tabainsentmonth12','acepopup','1024','720','center','front');">ธันวาคม</a></u></b></TD>
        </TR>        
    </TABLE>
<form name="form3" method="post" action="?name=tkk4&file=tabainsent">
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="55%" class="unnamed2"><A HREF="?name=tkk4&file=tabainsent">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>&nbsp;&nbsp;<B>ทะเบียนส่งหนังสือราชการ<?=WEB_AREA;?></B></td>
		<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหรือเลขทะเบียนที่ต้องการค้นหา&nbsp;&nbsp;</strong></div></td>
		<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
<td width="5%"><div align="center"><A HREF="javascript:NewWindow('popup2.php?name=tkk4&amp;file=printtabain','acepopup','1024','720','center','front');">พิมพ์</FONT></a></div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD>
<table width=100%  height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td Valign="top" >
<table width="100%"  border="0" align="center" cellpadding="1" cellspacing="1" bordercolor="#000000" >
	<tr bgcolor="#336633">
		<td width="15%" align="center"><font color="#FFFFFF">เลขหนังสือ</font></td>
		<td width="5%" align="center"><font color="#FFFFFF">ประเภท</font></td>
		<td width="45%" align="center"><font color="#FFFFFF">เรื่อง</font></td>
		<td width="15%" align="center"><font color="#FFFFFF">วัน เดือน ปี</font></td>
		<td width="20%" align="center"><font color="#FFFFFF">ถึง</font></td>
	</tr>
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($query);
//แสดงบทความ
$limit = 20 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%')  and praphet!='0' and year='".$arr['year']['name']."'   ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%')  and praphet!='0' and year='".$arr['year']['name']."' ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk4'] = $db->fetch($query1)){
?>
<tr bgcolor="#FFFFFF">
	<td valign="top"><div align="left">&nbsp;<?php  echo $arr['tkk4']['tabain']; ?></div></td>
	<td align="center" valign="top"><IMG SRC="myoffice/<?php echo htmlspecialchars($arr['tkk4']['praphet']); ?>.png"></td>
	<td valign="top"><div align="left">&nbsp;&nbsp;<a href="popup.php?name=tkk4&amp;file=readtkk4_3&amp;id=<?php echo intval($arr['tkk4']['id']); ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo $arr['tkk4']['topic']; ?></a></div></td>
	<td align="center" valign="top"><?php echo thai_date_fullmonth(strtotime($arr['tkk4']['date']),'','');?></td>
	<td valign="top"><div align="left">&nbsp;<?php echo $arr['tkk4']['group_ska']; ?></div></td>
  </tr>
            <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
            </tr>
<?php 
}
?>
</table>
&nbsp;&nbsp;
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=tabainsent&op=tkk4_read&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>