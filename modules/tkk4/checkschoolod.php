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
<TABLE cellSpacing=0 cellPadding=0 width=775 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- tkk4 --><hr>	
				<TABLE width="775" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk4&op=tkk4_del&action=multidel" name="myform" method="post">
 <table width="775" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
  <td  align=center width="15"><font color="#FFFFFF"><B>ที่ </B></font></td>
   <td  align=center width="100"><font color="#FFFFFF"><B>ที่ ศธ</B></font></td>
   <td  align=center width="325"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
    <td width="100" align=center ><font color="#FFFFFF"><B>ว/ด/ป/ที่ส่ง</B></font></td>
   <td width="120"  align=center ><font color="#FFFFFF"><B>จากกลุ่ม</B></font></td>
   <td width="120" align=center ><font color="#FFFFFF"><B>รับหนังสือ</B></font></td>
 

  </tr>  
 <?php 

//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
		$arr['user'] = $db->fetch($query);
//แสดงบทความ
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE ska2 ='1' ORDER BY post_date DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk4'] = $db->fetch($query1))
	{
	if ($count==0) { echo "<TR>"; }
?>
<tr bgcolor="#FFFF99">
<td valign="top"align="center" ><IMG SRC="images/crut.jpg" width="15"></td> 
<td valign="top"align="center" >
  <?php echo $arr['tkk4']['tabain'];?>
      </td> 
     <td valign="top"><a href="?name=tkk4&file=readtkk4_1&id=<?php echo $arr['tkk4']['id'];?>"><font color="#000000" size="2" face="MS Sans Serif, Tahoma, sans-serif"><?php echo $arr['tkk4']['topic'];?></A><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk4']['post_date'], "images/icon_new.gif");?></td>
	 </td> 
          <td valign="top"><CENTER>
<?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?>
		  </CENTER></td>
	 <td valign="top"><CENTER><?php echo $arr['tkk4']['posted'];?></CENTER></td>
<td valign="top" align="center">
<A HREF="popup.php?name=tkk4&file=readtkk4_1&id=<?php echo $arr['tkk4']['id'];?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 700, objectHeight: 800} )" class="highslide">ตรวจสอบการรับ </a>
</td>
</TR>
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
<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=checkschoolod");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?>
 </form>		</TR></TD></TABLE>
		
				<BR><BR>
			<!-- End tkk4 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>

<BR><BR><BR>
