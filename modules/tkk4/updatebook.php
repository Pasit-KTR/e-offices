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
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD width="100%" vAlign=top>&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" ><font color=red><b>&nbsp;&nbsp;หนังสือรอแก้ไข<?php  echo $arr['user']['category_name'];?></b></font>
		<?php 
if($_GET['op'] == "tkk4_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?>  <!-- tkk4 -->
<form action="?name=admin&file=tkk4&op=tkk4_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
  <td  align=center width="5%"><font color="#FFFFFF"><B>ที่ </B></font></td>
   <td  align=center width="10%"><font color="#FFFFFF"><B>ที่ ศธ</B></font></td>
   <td  align=center width="55%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
    <td width="10%" align=center ><font color="#FFFFFF"><B>ลงวันที่</B></font></td>
   <td align=center width="15%"  ><font color="#FFFFFF"><B>ถึง</B></font></td>
 <td width="5%" align=center ><font color="#FFFFFF"><B>แก้ไข</B></font></td>
 

  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK4,"id","$SQLwhere cat='".$arr['user']['id']."' and ska2='2'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$query1 = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE cat='".$arr['user']['id']."' and ska2='2'  or posted='".$arr['user']['id']."' and ska2='2' ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['tkk4'] = $db->fetch($query1))
	{
 if ($i%2==0) 
{
	?><tr bgcolor="#FFFFCC" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#FFFFFF" class="unnamed2"><?php 
} ?>
    <td valign="top" align="cente r" >
<img src="images/no.gif" width="15"height="20">
     </td> 
<td valign="top" align="left" >
<?php echo htmlspecialchars(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], false) : (string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>
      </td> 
     <td valign="top"><?php echo $arr['tkk4']['topic'];?></td>
          <td ><CENTER>
<?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'','');?>
		  </CENTER></td>
  <td valign="top"><?php  echo nl2br($arr['tkk4']['group_ska']);?> </td>
<td valign="top"><CENTER> 
 <?php 
					 if($arr['tkk4']['namecom']){ 	  
?>
<A HREF="?name=tkk4&file=addschool&op=tkk4_edit&id=<?php echo $arr['tkk4']['id'];?>"><img alt="แก้ไข" src="images/textedit.gif"></a>
		  <?php  } else {
		 echo "<A HREF=\"?name=tkk4&file=editschool&op=tkk4_edit&id=" .$arr['tkk4']['id']."\"><B><img alt=แก้ไข src=\" images/textedit.gif\" ></B></a>";
	 }?>
	 </CENTER></td></tr>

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
				</table>
 </form>	
				<BR>
				
<?php 
	}
?>	
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}

?>
			</TD>
        </TR>
    </TABLE>	
<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td align=right>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=updatetabain&op=tkk4_read&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
						</td>
					</tr>
				</table>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>