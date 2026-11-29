<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=400 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <BR>
		  <BR>
		  <BR>
<TABLE width="770" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk2&op=tkk2_del&action=multidel" name="myform" method="post">
 <table align=center width="770" cellspacing="2" cellpadding="1" >
  <tr  height=25>
   <td  width="100% align=center ><font color="#FFFFFF"><center><B>ได้ส่งหนังสือเรียบร้อยแล้ว</B></center></font></td>



  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$limit = 1 ;
	$SUMPAGE = $db->num_rows(TB_TKK7,"id","category");
	$page=$_GET['page'];
	if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk7'] = $db->select_query("SELECT id, tabain, topic, posted, full_text, full_texts, full_textu, full_texto, post_date, UNIX_TIMESTAMP(date) AS date2 FROM ".TB_TKK7." WHERE posted='".$arr['usersch']['id']."'  ORDER BY post_date DESC LIMIT $goto, $limit   ");
while($arr['tkk7'] = $db->fetch($res['tkk7']))
	{
?>

<tr>
   <td valign="top"><center><A HREF="popup.php?name=tkk7&file=addarea&op=tkk7_add" onClick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 900, objectHeight: 800} )" class="highslide"><font color="#000000" size="2" face="MS Sans Serif, Tahoma, sans-serif"><b><A HREF="?name=tkk7&file=readtkk7_3&op=tkk7_edit&id=<?php echo $arr['tkk7']['id'];?>"><FONT COLOR="red" size=3>ดูรายละเอียด</FONT></a>	</b></FONT></a><br></center></td>
     
	   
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
				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="770" align=center>
					<tr>
						<td>
				
						</td>
					</tr>
				</table>
				<BR><BR>
			<!-- End tkk7 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

<BR><BR><BR>
