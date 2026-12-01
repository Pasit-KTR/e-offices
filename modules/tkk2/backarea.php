<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
			<TR>
					<TD width="100%" vAlign=top>
<form action="?name=admin&file=tkk2&op=tkk2_del&action=multidel" name="myform" method="post">
 <TABLE width="100%" cellspacing="2" cellpadding="1" >
		<TR bgcolor="#336633" height=25>
<TD  align=center width="10"><font color="#FFFFFF"><B>ที่</B></font></TD>
   <TD  align=center width="100"><font color="#FFFFFF"><B>ที่ ศธ</B></font></TD>
   <TD  align=center ><font color="#FFFFFF"><B>เรื่อง</B></font></TD>
   <TD  width="100"  align=center ><font color="#FFFFFF"><B>วัน เดือน ปี</B></font></TD>
   <TD width="200" align=center ><font color="#FFFFFF"><B>จากโรงเรียน</B></font></TD>
   <TD width="180" align=center ><font color="#FFFFFF"><B>แจ้งแก้ไข</B></font></TD>
   <TD  align=center width="120"><font color="#FFFFFF"><B>สถานะหนังสือ</B></font></TD>
  </TR>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$sch_id = intval($arr['usersch']['id'] ?? 0);
	$where_back = "cateschool='{$sch_id}' AND edit='แก้ไข' AND (category='' OR category IS NULL)";
	$limit = 20 ;
	$SUMPAGE = $db->num_rows(TB_TKK2,"id",$where_back);
	$page=intval($_GET['page'] ?? 1);
	if ($page < 1){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE {$where_back} ORDER BY id DESC LIMIT $goto, $limit   ");
while($arr['tkk2'] = $db->fetch($res['tkk2']))
	{
 if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FEDE" class="unnamed2"><?php 
} ?>

<TD valign="top" align="center" ><?php echo $arr['tkk2']['id'];?></TD> 
<TD valign="top" align="left" ><?php echo $arr['tkk2']['tabain'];?></TD> 
<TD valign="top" valign="top"><A HREF="popup.php?name=tkk2&file=readtkk2&id=<?php echo $arr['tkk2']['id'];?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 800} )" class="highslide"><?php echo $arr['tkk2']['topic'];?></A><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk2']['post_date'], "images/icon_new.gif");?></TD>
<TD valign="top" align="center" ><div align="center"><?php echo "".thai_date_fullmonth(strtotime($arr['tkk2']['date'])."" );?></div></TD> 
<TD valign="top"><CENTER><?php echo $arr['tkk2']['school'];?><br></CENTER></TD>
<TD  valign="top"><CENTER><?php  echo $arr['tkk2']['group_ska'];?></CENTER></TD>
<TD valign="top" align="center"  >
<?php 
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<A HREF="?name=tkk2&file=addarea2&op=tkk2_edit&id=<?php echo $arr['tkk2']['id'];?>"><FONT COLOR="#FF0000" ><B>แก้ไข</B></FONT></a>	
</font>
</div>
</TD>
	</TR>
	</TD>
	</TR>
<?php 
	$i++;
?>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>

</TABLE>
	</TD>
	</TR>
	</TABLE> 
	</FORM>	
<BR>
<TABLE border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
			<TR>
			<TD>
					<?php 
				SplitPage($page,$totalpage,"?name=tkk2&file=checkarea&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?> 				
			<!-- End tkk2 -->
		  </TD>
        </TR>
      </TBODY>
</TABLE>
