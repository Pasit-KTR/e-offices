<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<table width=100%  border="0" height=500 cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td valign="top">
<form name="form3" method="post" action="?name=admin&file=user_laysen">
  <table width=100%  border="0" align="right" cellpadding="0" cellspacing="0">
    <tr>
		<td width="630"><a href="?name=admin&amp;file=main">&nbsp;&nbsp;<img src="images/back.png" align="absmiddle" ><B>หน้าหลักผู้ดูแลระบบ</B></a>&nbsp;&nbsp;<img src="images/admin/admins.gif"  border="0" align="absmiddle" /><B>จัดการลายเซ็นของบุคลากร</B></td>
		<td width="200"><div align="right"><strong>ระบุชื่อ หรือ ชื่อสกุล</strong>&nbsp;&nbsp;</div></td>
		<td width="100"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="70"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
  </td>
  </tr>
  <tr>
		<td valign="top">
                                      <!-- แสดงผลรายการ -->
<?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 50 ;
$SUMPAGE = $db->num_rows(TB_user,"id","$SQLwhere category_name like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  and level>3 and  status='1'  ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                      <form action="?name=admin&amp;file=user_cp&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#99ccac" height="25">
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>กลุ่ม</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ลายเซ็น</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>เพิ่มลายเซ็น</b></font></div></td> 
                                          </tr>
<?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE category_name like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'  and level>3 and  status='1' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" ><?php 
} else {
	?><tr bgcolor="ffffff" ><?php 
} ?>
                                            <td width="250" >&nbsp;&nbsp;<img src="images/admin/admins.gif"  border="0" align="absmiddle" />&nbsp;<?php  echo $arr['user']['category_name'];?></td>
											<td width="250" ><?php  echo $arr['working']['category_name'];?></td>
											<td align="center" width="400">
												<?php
												$__ul_id = intval($arr['user']['id']);
												$__ul_file = 'laysen/' . $__ul_id . '.jpg';
												clearstatcache(true, $__ul_file);
												if ($__ul_id > 0 && is_file($__ul_file)) {
													echo '<img data-sig-raw="1" src="' . htmlspecialchars($__ul_file . '?v=' . @filemtime($__ul_file), ENT_QUOTES, 'UTF-8') . '" alt="ลายเซ็น" border="0" style="max-height:72px;max-width:240px;object-fit:contain;">';
												} else {
													echo '<span class="text-muted small">ยังไม่มีลายเซ็น</span>';
												}
												?>
												<br><b><?= $__ul_id ?></b>
											</td>
                                            <td width="115" align="center"><a href="javascript:NewWindow('popup2.php?name=admin&file=signature2&amp;op=minepass_edit&id=<?= $__ul_id ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm text-nowrap">✍️ แก้ไขลายเซ็น</a></td>
                                          </tr>
										 

<?php 
	$i++;
 } 
 } 
?>
</table> 
</form> 
  <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_laysen");
	echo $ShowSumPages ;
	echo $ShowPages ;
?>
			</td>
          </tr>
      </table>

			</td>
          </tr>
        </tbody>
      </table>