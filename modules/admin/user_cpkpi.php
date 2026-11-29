<?php  CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-022: edits other staff records; no menu links it, so admin only
$_GET['id'] = intval($_GET['id']);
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
            <td>
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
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
<?php 
$strSQL = "SELECT * FROM ".TB_user." where id like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or category_name like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ";
$objQuery = mysql_query($strSQL) or die ("Error Query [".$strSQL."]");
$Num_Rows = mysql_num_rows($objQuery);

$Per_Page = 20;   // Per Page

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
                                  <td align="left">
                                      <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a> &nbsp;&nbsp;<img src="images/icon/arrow_wap.gif" border="0" align="absmiddle" />&nbsp;&nbsp; จัดการ จนท.จัดทำคำรับรอง</b> <br />
                                      <!-- แสดงผลรายการ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 200 ;
$SUMPAGE = $db->num_rows(TB_user,"id","$SQLwhere level between   7 and 10  and status='1' ");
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
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>ตำแหน่ง</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>สถานะ</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>จัดการ</b></font></div></td>
                                           
                                          </tr>
                                          <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level between   7 and 13 and status='1' ORDER BY working ASC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."' ");
	$arr['working'] = $db->fetch($res['working']);
?>
                                          <tr>
                                            <td width="230" >&nbsp;&nbsp;<?php  echo $arr['user']['category_name'];?></td>
											<td width="230" ><?php  echo $arr['working']['category_name'];?></td>
<?php 
if  ($arr['user']['cotton']=='C1'){  // ตรวจสิทธิ์ สารบัญกลาง ============================================ 
?>
											 <td align="center" width="100" >-</td>
<?php  } ?>

<?php 
if  ($arr['user']['cotton']=='5'){  // ตรวจสิทธิ์ ผู้รับรายงาน============================================ 
?>
											 <td align="center" width="80" ><font color=blue>ผู้รับรายงาน</font></td>
<?php  } ?>
<?php 
if  ($arr['user']['cotton']=='6'){  // ตรวจสิทธิ์ ผูรายงาน============================================ 
?>
											 <td align="center" width="80" ><font color=red>ไม่แสดง</font></td>
<?php  } ?>
											 <td  width="400" >
											 
<form method="post" action="?name=admin&file=user_cpkpi&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">

										<INPUT TYPE="radio" NAME="COTTON" VALUE="5" ><font color=blue>ผู้รับรายงานตัวชี้วัด</font>
										<INPUT TYPE="radio" NAME="COTTON" VALUE="C1" >จนท.ทั่วไป



<input type="submit" value="บันทึก" />



                                    </form>
											 
											 
											 </td>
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
	SplitPage($page,$totalpage,"?name=admin&file=user_cpkpi");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";



}

else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if($_GET['op']){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

			if(!$_POST['COTTON'] ){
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
					"cotton"=>"".$_POST['COTTON']."", //SEC-022
					"update_date"=>"".TIMESTAMP.""						

//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_cpkpi\">";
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
	if($_GET['op']){
		//ดึงค่าของสมาชิกเวปออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                                      <form method="post" action="?name=admin&file=user_cpkpi&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
                         <TABLE width="100%"  cellSpacing=0 cellPadding=0 border=0>
									<TR> 
										<TD  align="center"valign=top>
                                       <TABLE width="600"  cellSpacing=0 cellPadding=0 border=0 bgcolor=#EBFAAF>
										<TR> 
										<TD valign=top>

										<BR><B>&nbsp;วันนี้</B>
										<BR>
										&nbsp;<img src="images/vtoday.png" /><b><FONT COLOR=blue size=3><?=$arr['user']['category_name'];?> ผู้จัดทำคำรับรอง</FONT></b> 
										<INPUT TYPE="radio" NAME="COTTON" VALUE="5" >จนท.จัดทำคำรับรอง
										<INPUT TYPE="radio" NAME="COTTON" VALUE="00" >จนท.ทั่วไป<BR>


<BR>
<center>
<input type="submit" value=" แก้ไขข้อมูลส่วนตัว " />
</center>
</TD></TR>

</TABLE>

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
								</TD>
										</TR>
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
