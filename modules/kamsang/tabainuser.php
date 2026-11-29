<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500" border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['year'] = $db->fetch($res['year']);
?> 
&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<font color=red><B>แฟ้มจัดทำคำสั่ง ของ <?php  echo $arr['user']['category_name'];?></font></B>
<form action="?name=admin&file=kamsang&op=kamsang_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="1" cellpadding="1" >
  <tr bgcolor="#6dbae0" height=25>
		<td  align=center width="5%"><font color="#FFFFFF"><B>แก้ไข</B></font></td>
		<td  align=center width="5%"><font color="#FFFFFF"><B>คำสั่งที่</B></font></td>
		<td  align=center width="45%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%" align=center ><font color="#FFFFFF"><B>ตั้งแต่วันที่</B></font></td>
		<td width="15%"  align=center ><font color="#FFFFFF"><B>สั่ง ณ วันที่</B></font></td>
		<td width="15%"  align=center ><font color="#FFFFFF"><B>ไฟล์</B></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_KAMSANG,"id","$SQLwhere cate='".$arr['user']['id']."' and year='".$arr['year']['name']."' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$search=$_POST['search'];
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['kamsang'] = $db->select_query("SELECT * FROM ".TB_KAMSANG." WHERE cate='".$arr['user']['id']."' and year='".$arr['year']['name']."'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['kamsang'] = $db->fetch($res['kamsang']))
	{
?>
<tr bgcolor="#FFFFFF">
<td width="30" ><div align="center"><A HREF="?name=kamsang&file=addschool&op=kamsang_edit&id=<?php echo $arr['kamsang']['id'];?>"><B><img alt=แก้ไข src=" images/admin/edit.gif" ></B></a> </div>
</td>
<td align="left" ><?php echo $arr['kamsang']['idtabain'];?>/<?php echo $arr['kamsang']['year'];?></td> 
<td valign="top">&nbsp;&nbsp;<?php echo $arr['kamsang']['topic'];?></td>
	<td valign="top"><div align="left">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date']),'','');?></div></td>
	<td valign="top"><div align="left">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date1']),'','');?></div></td>
  <td valign="top"><CENTER> 
 <?php 
					 if($arr['kamsang']['full_text']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_text'];?>" target="_blank">ไฟล์ 1</A>,
<?php  } else {echo "ไม่มีไฟล์แนบ";}?>
 <?php 
					 if($arr['kamsang']['full_texts']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_texts'];?>" target="_blank">ไฟล์ 2</A>,
<?php  } ?>
 <?php 
					 if($arr['kamsang']['full_textu']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_textu'];?>" target="_blank">ไฟล์ 3</A>
<?php  } ?>
 <?php 
					 if($arr['kamsang']['full_texto']){ 	  
?>
<a href="data/kamsang/<?php echo $arr['kamsang']['full_texto'];?>" target="_blank">ไฟล์ 4</A>,
<?php  } ?>
</CENTER>
</td>
</tr>
<tr>
<td colspan="6" height="1" class="dotline" color=FFFF00></td>
</tr>
<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
</table>
</form>				

				<?php 
				SplitPage($page,$totalpage,"?name=kamsang&file=tabainuser&op=kamsang_read&category=".$_GET['category']."");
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