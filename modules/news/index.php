    <TABLE cellSpacing=0 cellPadding=0 width=100% height=420 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
		  <BR>
<table width="100%" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td width="100%" valign="top"><div align="left"><?php 
				if($_SESSION['user_user'] OR $_SESSION['usersch_user']){
			//Admin Login Show Icon
			?>
				 <IMG src="images/trash_16[1].gif"  align="absbottom"> <a href="?name=news&file=add&op=news_add" align="absbottom"><FONT COLOR="#990000"><b> เพิ่มเรื่องใหม่</b></FONT></a>
				<?php 
			}
		 { 	  
		?>
		<?php  } ?></div></td>
  </tr>
</table>
<hr>
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$_GET['category'] = intval($_GET['category']); //SEC-006: news category is a numeric id
$SQLwhere = ""; $SQLwhere2 = ""; if($_GET['category']){ //SEC-023: never from the request
	$SQLwhere = " category='".$_GET['category']."' ";
	$SQLwhere2 = " WHERE category='".$_GET['category']."' ";
}
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 9 ;
$SUMPAGE = $db->num_rows(TB_NEWS,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['news'] = $db->select_query("SELECT * FROM ".TB_NEWS." $SQLwhere2 ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['news'] = $db->fetch($res['news'])){
	if ($count==0) { echo "<TR>"; }
	//ชื่อหมวดหมู่ 
	$res['category'] = $db->select_query("SELECT category_name FROM ".TB_NEWS_CAT." WHERE id='".$arr['news']['category']."' "); 
	$arr['category'] = $db->fetch($res['category']);
?>
			<TD width="35%" valign=top>	
				<TABLE width="100%">
				<TR>
					<TD><FONT COLOR="#990000"><B>
					ผู้เขียน : <?=$arr['news']['posted'];?><br><?= ThaiTimeConvert($arr['news']['post_date'],"","");?>
					</B></FONT></TD>
				</TR>
				<TR><TD height="3" ></TD></TR>
				<TR>
					<TD>
					<A HREF="?name=news&file=readnews&id=<?=$arr['news']['id'];?>">
					<IMG SRC="data/newsicon/<?=$arr['news']['post_date'];?>.jpg " WIDTH="48" HEIGHT="48" BORDER="0" ALIGN="left" class="topicicon"><B><?=$arr['news']['topic'];?></A></B>
					<BR><?=$arr['news']['headline'];?><A HREF="?name=news&file=readnews&id=<?=$arr['news']['id'];?>"> <FONT COLOR="#990000">อ่านต่อ...</FONT></A><?php NewsIcon(TIMESTAMP, $arr['news']['post_date'], "images/icon_new.gif");?>
					</TD>
				</TR>
				<TR><TD height="3" ></TD></TR>
				</TABLE>
			</TD>
<?php 
$count++;
if (($count%3) == 0) { echo "</TR>"; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
				</TABLE>
				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td align=right>
				<?php 
				SplitPage($page,$totalpage,"?name=news&category=".$_GET['category']."");
				echo $ShowSumPages ;

				echo $ShowPages ;
				?>
						</td>
					</tr>
				</table>
				<BR><BR>
			<!-- End News -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
	<BR><BR><BR>