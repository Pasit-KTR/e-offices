
<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-024: account editing is admin-only (decided 2026-10-22)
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
<div align="center">
	  <table cellspacing="0" cellpadding="0" width="1005" height=450 border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td>
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td >
								  <?php 
#[AllowDynamicProperties]
class Paginator{
	var $items_per_page;
	var $items_total;
	var $current_page;
	var $num_pages;
	var $mid_range;
	var $low;
	var $high;
	var $limit;
	var $return;
	var $default_ipp;
	var $querystring;
	var $url_next;

	function __construct()
	{
		$this->current_page = 1;
		$this->mid_range = 7;
		$this->items_per_page = $this->default_ipp;
		$this->url_next = $this->url_next;
	}
	function paginate()
	{

		if(!is_numeric($this->items_per_page) OR $this->items_per_page <= 0) $this->items_per_page = $this->default_ipp;
		$this->num_pages = ceil($this->items_total/$this->items_per_page);

		if($this->current_page < 1 Or !is_numeric($this->current_page)) $this->current_page = 1;
		if($this->current_page > $this->num_pages) $this->current_page = $this->num_pages;
		$prev_page = $this->current_page-1;
		$next_page = $this->current_page+1;


		if($this->num_pages > 10)
		{
			$this->return = ($this->current_page != 1 And $this->items_total >= 10) ? "<a class=\"paginate\" href=\"".$this->url_next.$this->$prev_page."\">&laquo; ย้อนกลับ</a> ":"<span class=\"inactive\" href=\"#\">&laquo; ย้อนกลับ</span> ";

			$this->start_range = $this->current_page - floor($this->mid_range/2);
			$this->end_range = $this->current_page + floor($this->mid_range/2);

			if($this->start_range <= 0)
			{
				$this->end_range += abs($this->start_range)+1;
				$this->start_range = 1;
			}
			if($this->end_range > $this->num_pages)
			{
				$this->start_range -= $this->end_range-$this->num_pages;
				$this->end_range = $this->num_pages;
			}
			$this->range = range($this->start_range,$this->end_range);

			for($i=1;$i<=$this->num_pages;$i++)
			{
				if($this->range[0] > 2 And $i == $this->range[0]) $this->return .= " ... ";
				if($i==1 Or $i==$this->num_pages Or in_array($i,$this->range))
				{
					$this->return .= ($i == $this->current_page And $_GET['Page'] != 'All') ? "<a title=\"Go to page $i of $this->num_pages\" class=\"current\" href=\"#\">$i</a> ":"<a class=\"paginate\" title=\"Go to page $i of $this->num_pages\" href=\"".$this->url_next.$i."\">$i</a> ";
				}
				if($this->range[$this->mid_range-1] < $this->num_pages-1 And $i == $this->range[$this->mid_range-1]) $this->return .= " ... ";
			}
			$this->return .= (($this->current_page != $this->num_pages And $this->items_total >= 10) And ($_GET['Page'] != 'All')) ? "<a class=\"paginate\" href=\"".$this->url_next.$next_page."\">ถัดไป &raquo;</a>\n":"<span class=\"inactive\" href=\"#\">&raquo; ถัดไป</span>\n";
		}
		else
		{
			for($i=1;$i<=$this->num_pages;$i++)
			{
				$this->return .= ($i == $this->current_page) ? "<a class=\"current\" href=\"#\">$i</a> ":"<a class=\"paginate\" href=\"".$this->url_next.$i."\">$i</a> ";
			}
		}
		$this->low = ($this->current_page-1) * $this->items_per_page;
		$this->high = ($_GET['ipp'] == 'All') ? $this->items_total:($this->current_page * $this->items_per_page)-1;
		$this->limit = ($_GET['ipp'] == 'All') ? "":" LIMIT $this->low,$this->items_per_page";
	}

	function display_pages()
	{
		return $this->return;
	}
}
?>
<html>
<head>

</head>
<style type="text/css"> 
<!--
	.paginate {
	font-family: Arial, Helvetica, sans-serif;
	font-size: .7em;
	}
	a.paginate {
	border: 1px solid #000080;
	padding: 2px 6px 2px 6px;
	text-decoration: none;
	color: #000080;
	}
	h2 {
		font-size: 12pt;
		color: #003366;
		}
		
		 h2 {
		line-height: 1.2em;
		letter-spacing:-1px;
		margin: 0;
		padding: 0;
		text-align: left;
		}
	a.paginate:hover {
	background-color: #000080;
	color: #FFF;
	text-decoration: underline;
	}
	a.current {
	border: 1px solid #000080;
	font: bold .7em Arial,Helvetica,sans-serif;
	padding: 2px 6px 2px 6px;
	cursor: default;
	background:#000080;
	color: #FFF;
	text-decoration: none;
	}
	span.inactive {
	border: 1px solid #999;
	font-family: Arial, Helvetica, sans-serif;
	font-size: .7em;
	padding: 2px 6px 2px 6px;
	color: #999;
	cursor: default;
	}
-->
</style>

<body>
<br>
<form name="form3" method="post" action="?name=admin&file=searchschool">
  <table width=100%  border="0" align="right" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td align="right" width="750" class="unnamed2">
			<img src="images/admin/search.jpg" alt="s" width="19" height="18">
		</td>
		<td width="160" class="unnamed2">
			<div align="right">
			<strong>ค้นหาด้วยชื่อ</strong>
			</div>
		</td>
		<td width="120">
			<label>
			</label>
				<input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		</td>
      <td width="80">
        <div align="left">
          <input type="submit" name="Submit2" value="ค้นหา">
        </div></td>
    </tr>
  </table>

  <br>
  </form>
<?php 

	$strSQL = "SELECT * FROM ".TB_user." where id like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or category_name like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ";



$objQuery = mysql_query($strSQL) or die ("Error Query [".$strSQL."]");
$Num_Rows = mysql_num_rows($objQuery);

$Per_Page = 10;   // Per Page

$Page = $_GET["Page"];
if(!$_GET["Page"])
{
	$Page=1;
}

$Prev_Page = $Page-1;
$Next_Page = $Page+1;

$Page_Start = (($Per_Page*$Page)-$Per_Page);
if($Num_Rows<=$Per_Page)
{
	$Num_Pages =1;
}
else if(($Num_Rows % $Per_Page)==0)
{
	$Num_Pages =($Num_Rows/$Per_Page) ;
}
else
{
	$Num_Pages =($Num_Rows/$Per_Page)+1;
	$Num_Pages = (int)$Num_Pages;
}

$strSQL .=" ORDER BY id desc LIMIT $Page_Start , $Per_Page";
$objQuery  = mysql_query($strSQL);
?>

<?php 
mysql_close();
?>
								  </td>
                                </tr>
                                <tr>
                                  <td align="left"><br />
                                      <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a> &nbsp;&nbsp;<img src="images/icon/arrow_wap.gif" border="0" align="absmiddle" />&nbsp;&nbsp; จัดการผู้ใช้ระดับโรงเรียน</b> <br />
                                    <br />
                                      <a href="?name=admin&amp;file=user_cp"><img src="images/admin/admins.gif"  border="0" align="absmiddle" /> จัดการผู้ใช้</a> &nbsp;&nbsp;&nbsp;<a href="?name=admin&amp;file=user_school&amp;op=user_add"><img src="images/admin/user.gif"  border="0" align="absmiddle" /> เพิ่มผู้ใช้</a><br />
                                      <br />
                                      <!-- แสดงผลรายการ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 150 ;
$SUMPAGE = $db->num_rows(TB_user,"id","status='4'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
											<td><div align="center"><font color="#FFFFFF"><b>edit</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>ตำแหน่ง ผอ.ร.ร.</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>สิทธิการใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>เปิด/ปิด การใช้</b></font></div></td>

                                           
                                          </tr>
                                          <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  status='4' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."'  ");
	$arr['groups'] = $db->fetch($res['groups']);
$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
	$arr['usersch'] = $db->fetch($res['usersch']);
?>
                                          <tr bgcolor="#FFFF99">
											<td width="40" ><a href="?name=admin&amp;file=user_school&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><img src="images/edits.png" border="0" alt="แก้ไข" /></a></td>
                                            <td width="80"> <?php echo $arr['user']['username'];?></td>
                                            <td width="150" ><?php  echo $arr['user']['category_name'];?></td>
											<td width="220" ><?php  echo $arr['working']['category_name'];?><?php  echo $arr['usersch']['name'];?></td>
                                            <td  width="100" ><?php  echo $arr['groups']['name'];?></td>

											<?php  
											if  ($arr['user']['status']=='4'){  // ตรวจสิทธิ์ ผอ.Fi'giupo ============================================ 
											?>
											<td align="center" width="120" >
<form method="post" action="?name=admin&file=user_schoolout&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">   
 <INPUT TYPE="hidden" NAME="WORKING" VALUE="0" >
 <INPUT TYPE="hidden" NAME="LEVEL" VALUE="<?=$arr['user']['level'];?>" >
 <INPUT TYPE="hidden" NAME="STATUS" VALUE="2" >
<input type="hidden" name="PASSWORD" size="40" value="111111"  id="PASSWORD" />
<button type="submit" name="submit" class="btn <?= ((string)($arr['user']['status'] ?? '') === '2') ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-sm py-0 px-2" title="ปิดการใช้งาน"><?= ((string)($arr['user']['status'] ?? '') === '2') ? 'ปิด' : 'เปิด' ?></button>


                                    </form>
											</td>
											<?php 
											} else 	if   ($arr['user']['status']=='2'){  // ตรวจสิทธิ์ รอง ผอ.เขต ============================================ 
											?>
											<td align="center" width="60" >
											<a href="?name=user&amp;file=user_school&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><font color="#FF0000"><img src="images/<?php  echo $arr['user']['status'];?>.png"></font></a> 
											</td>
											<?php  } ?>
                                            

                                          </tr>
                                          <tr>
                                            <td colspan="6" height="1" class="dotline"></td>
                                          </tr>
                                          <?php 
 } 
?>
                                        </table>
                                      
                                      </form>
                                    <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_school");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";

$res['groupstext'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." ORDER BY id ");
while ($arr['groupstext'] = $db->fetch($res['groupstext']))
   {
		echo "<LI><B>".$arr['groupstext']['name']." : </B>".$arr['groupstext']['description']."</LI>";
   }
$db->closedb ();

}
else if($_GET['op'] == "user_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	if (!$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME']OR !$_POST['STATUS'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
			}
	//ตรวจสอบมี user นี้หรือยัง
	$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)($_POST['USERNAME'] ?? ''))."' ");
	$rows['user'] = $db->rows($res['user']); 
	$db->closedb ();
		if($rows['user']){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ชื่อสมาชิกเวป : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}else{
		
		/*require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if (($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "usericon/".TIMESTAMP.".jpg" );
			$original_image = "usericon/".TIMESTAMP.".jpg" ;
			$desired_width = _Iuser_W ;
			$desired_height = _Iuser_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("usericon/".TIMESTAMP.".jpg", "JPG");
		}		
		*/
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->add_db(TB_user,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"".md5($_POST['PASSWORD'])."",
				"category_name"=>"$_POST[CATEGORY_NAME]",
				"posit"=>"$_POST[POSIT]",
				"working"=>"$_POST[WORKING]",
				"sangkad"=>"$_POST[SANGKAD]",
				"email"=>"$_POST[EMAIL]",
				"level"=>"$_POST[LEVEL]",
				"post_date"=>"".TIMESTAMP."",
			    "update_date"=>"".TIMESTAMP."",
				"status"=>"$_POST[STATUS]"
			));
			$db->closedb ();

			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มชื่อสมาชิกเวป : ".$_POST['USERNAME']." เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_school\">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "user_add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
?>
                                      <form method="post" action="?name=admin&amp;file=user_school&amp;op=user_add&amp;action=add" enctype="multipart/form-data">
                                        <table width="100%">
                                          <tr>
                                            <td width="150"><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><input type="text" name="USERNAME" size="40" id="USERNAME" /> *** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" id="PASSWORD" />*** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input type="text" name="CATEGORY_NAME" size="40" id="CATEGORY_NAME" />  ***ภาษาไทย</td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b> ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='2' ORDER BY id DESC ");
while ($arr['position'] = $db->fetch($res['position'])){
	   echo "<option value=\"".$arr['position']['category_name']."\"";
	   echo ">".$arr['position']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>
                                          </tr>
 <tr>
                                            <td><div align="right"><b>กลุ่ม :</b></div></td>
                                            <td><SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT."  ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){
	   echo "<option value=\"".$arr['category']['level']."\"";
	   echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>

                                          </tr>
										 <tr>
                                            <td><div align="right"><b>สังกัดโรงเรียน :</b></div></td>
                                            <td><SELECT NAME="SANGKAD"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE status='1' ORDER BY id ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['id']."\"";
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>

                                          </tr>

										<tr>
                                            <td><div align="right"><b>สิทธิการใช้งาน :</b></div></td>
                                            <td>  <select name="LEVEL" id="LEVEL">
                                                <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE   id='3' ORDER BY id ");
   while ($arr['groups'] = $db->fetch($res['groups']))
   {
		echo "<option value=\"".$arr['groups']['id']."\">".$arr['groups']['name']."</option>";
   }
$db->closedb ();
?>
                                            </select>
											</td>
                                          </tr>
										<tr>
										<td><div align="right"><b>ระดับการใช้ :</b></div></td>
                                         <td><div align="left">
										 <input type="radio" name="STATUS"  id="status" value="4">ผ.อ.ร.ร. , รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5">ครู
										 </div></td>
                                          </tr>
										 <tr>
                                            <td><div align="right"><b>อีเมล์ :</b></div></td>
                                            <td><input type="text" name="EMAIL" size="40" id="EMAIL" /></td>
                                          </tr>                
                                          <tr>
                                         <td><div align="right">
										 </div></td>
                                          <td><input type="submit" value=" เพิ่มสมาชิก" /></td>
                                          </tr>
                                        </table>
                                    </form>

                                    <?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}

else if($_GET['op'] == "user_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ User Admin Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_user," id='".$value."' "); 
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบรายการผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการสมาชิกเวป</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "user_del"){
	//////////////////////////////////////////// กรณีลบ User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->del(TB_user," id='".$_GET['id']."' "); 
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบผู้ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=user\"><B>กลับหน้า จัดการสมาชิกเวป</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
			if (!$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME']OR !$_POST['STATUS'] ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรุณากรอกข้อมูลต่างๆให้ครบถ้วน</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_GET['id'];                     //$_SESSION[admin_user];
				if($_POST['PASSWORD']){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "?name=admin&file=user_cp";
					//session_unset();
					//session_destroy();
				}else{
					$NewPass = $_POST['oldpass'];
					$URLre = "?name=admin&file=user_cp";
				}
				
		/*require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if ((($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "usericon/".$arr[user][post_date].".jpg" );
			$original_image = "usericon/".$arr[user][post_date].".jpg" ;
			$desired_width = _Iuser_W ;
			$desired_height = _Iuser_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("usericon/".$arr[user][post_date].".jpg", "JPG");
		}
		*/		
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"username"=>"$_POST[USERNAME]",
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY_NAME]",
					"posit"=>"$_POST[POSIT]",
					"working"=>"$_POST[WORKING]",
					"sangkad"=>"$_POST[SANGKAD]",
					"email"=>"$_POST[EMAIL]",
					"level"=>"$_POST[LEVEL]",					
					"update_date"=>"".TIMESTAMP."",							
					"status"=>"$_POST[STATUS]"
//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_school\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){ //SEC-024
		//ดึงค่าของสมาชิกเวปออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                                      <form method="post" action="?name=admin&file=user_school&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
                                        <table width="100%">
                                          <tr>
                                            <td width="150"><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><input name="USERNAME" type="text" id="USERNAME" style="color=#FF0000;" value="<?=$arr['user']['username'];?>" size="40" /></td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" value="" id="PASSWORD" /></td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input name="CATEGORY_NAME" type="text" id="CATEGORY_NAME" value="<?=$arr['user']['category_name'];?>" size="40" /></td>
                                          </tr>
<tr>
                                            <td><div align="right"><b>ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['position'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='2' ORDER BY id DESC ");
while ($arr['position'] = $db->fetch($res['position'])){
	   echo "<option value=\"".$arr['position']['category_name']."\"";
if($arr['position']['category_name'] == $arr['user']['posit']){echo " Selected";};
	   echo ">".$arr['position']['category_name']."</option>";
}
$db->closedb ();
?>
</SELECT>	</td>
                                          </tr>

<tr>
                                            <td><div align="right"><b>สังกัดโรงเรียน</b></div></td>
 <td><SELECT NAME="SANGKAD"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY id ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['id']."\"";
if($arr['usersch']['id'] == $arr['user']['sangkad']){echo " Selected";};
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>

</SELECT>	</td>

                                          </tr>

<tr>



<tr>

                                            <td><div align="right"><b>กลุ่ม</b></div></td>
 <td><SELECT NAME="WORKING"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT."  ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){

echo "<option value=\"".$arr['category']['level']."\" ";
		if($arr['category']['level'] == $arr['user']['working']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";

}
$db->closedb ();
?>
</SELECT>	</td>


                                          </tr>
								<tr>
                                            <td><div align="right"><b>สิทธิการใช้งาน :</b></div></td>
                                            <td><select name="LEVEL" id="LEVEL">
                                                <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE   id='3' ORDER BY id ");
   while ($arr['groups'] = $db->fetch($res['groups']))
   {
		echo "<option value=\"".$arr['groups']['id']."\" ";
		if($arr['groups']['id'] == $arr['user']['level']){echo " Selected";};
		echo ">".$arr['groups']['name']."</option>";
   }
$db->closedb ();
?>
         </select>
		 </td>                                          
		 </tr>
										<tr>
										<td><div align="right"><b>ระดับการใช้ :</b></div></td>
                                         <td><div align="left">
										 <input type="radio" name="STATUS"  id="status" value="4">ผ.อ.ร.ร. , รอง ผอ.
										<input type="radio" name="STATUS"  id="status" value="5">ครู
										 </div></td>
                                          </tr>
                    
                                            <td><div align="right"><b>อีเมล์:</b></div></td>
                                            <td><input name="EMAIL" type="text" id="EMAIL" value="<?=$arr['user']['email'];?>" size="40" /></td>
                                          </tr>                                
                                          <tr>
                                            <td><div align="right"><input type="hidden" name="STATUS"  id="status" value="4"></div></td>
                                            <td><input type="submit" value=" แก้ไขข้อมูลส่วนตัว " />
                                                <input type="hidden" name="oldpass" value="<?=$arr['user']['password'];?>" /></td>
                                          </tr>
                                        </table>
                                    </form>
                                    <?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
}
?>
                                      <br />
                                    <br />
                                  </td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
            </div></td>
          </tr>
        </tbody>
      </table>
	  
</div>
