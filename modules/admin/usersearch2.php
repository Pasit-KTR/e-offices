<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-023/SEC-029: staff directory, admin only
include 'includes/connect.php';

?>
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

<b><img src="images/admin/admins.gif"  border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a><br><br>
<form name="form3" method="post" action="?name=admin&file=usersearch2">
  
  <table width=1000  border="0" align="left" cellpadding="0" cellspacing="0">

    <tr class="unnamed1">
		<td width="11" class="unnamed2">
			<img src="images/admin/search.jpg" alt="s" width="19" height="18">
		</td>
		
		<td width="70" class="unnamed2">
			<div align="left">
			<strong>ระบุเงื่อนไข</strong>
			</div>
		</td>
		<td width="100">
			<label>
			</label>
				<input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>" >
		</td>
      <td width="110">
        <div align="left">
          <input type="submit" name="Submit2" value="ค้นหา">
        </div></td>
<td width="300">
        <div align="right">
<b><a href="?name=admin&amp;file=user_cp&amp;op=user_add"><img src="images/admin/user.gif"  border="0" align="absmiddle" /> เพิ่มบุคลากร</a>
        </div></td>
    </tr>
  </table>
  <br>
  </form>
<?php 


	$strSQL = "SELECT * FROM ".TB_user." where id like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or name like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or address like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ";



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


<br>
<table width="1000"  border="1" align="center" cellpadding="0" cellspacing="0" bordercolor="#999999" bordercolordark="#FFFFFF">
	 
	<tr>
		<td colspan="8"><br>
			มีข้อมูล จำนวน <b><?= $Num_Rows;?></b> รายการ 

			<?php 
			$pages = new Paginator;
			$pages->items_total = $Num_Rows;
			$pages->mid_range = 10;
			$pages->current_page = $Page;
			$pages->default_ipp = $Per_Page;
			$pages->url_next = $_SERVER["PHP_SELF"]."?name=admin&file=usersearch2&search=$search&QueryString=value&Page=";

			$pages->paginate();

			echo $pages->display_pages()
			?>
			<br><font color="#FFFFFF">.</font>
		</td>
	</tr>

	<tr bgcolor="#009900">
		<td width="20" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ที่</div></font></td>
		<td width="100" class="unnamed1"><font color="#FFFFFF"><div align="center" class="style3">ชื่อผู้ใช้</div></font></td>
		<td width="200" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ชื่อ-สกุล</div></font></td>
		<td width="200" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">กลุ่มงาน</div></font></td>
		<td width="120" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">สถานะ</div></font></td>
		<td width="50" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">แก้ไข</div></font></td>
	</tr>
<?php 
$i=1;
while($objResult = mysql_fetch_array($objQuery))
{

  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="ffffff" class="unnamed1"><?php 
} ?>

    <td class="unnamed2"><div align="center"><?php  echo"$objResult[id]"; ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php  echo"$objResult[username]"; ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php  echo"$objResult[name]"; ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='$objResult[level]' ");
	$arr['groups'] = $db->fetch($res['groups']);
?>&nbsp; 
<?php  echo $arr['groups']['name'];?>
<div></td>


	<td class="unnamed2"><div align="left">&nbsp;<?php  echo"$objResult[tel]"; ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<a href="?name=admin&amp;file=tkk1edit_category&amp;op=tkk1cat_edit&amp;id=<?php  echo"$objResult[id]"; ?>"><img src="images/icon/edit.gif" border="0" alt="แก้ไข" /></a></td></div></td>
  </tr>
<?php 
	$i++;
}
?>
<tr>
		<td colspan="8"><br>
			มีข้อมูล จำนวน <b><?= $Num_Rows;?></b> รายการ 

			<?php 
			$pages = new Paginator;
			$pages->items_total = $Num_Rows;
			$pages->mid_range = 10;
			$pages->current_page = $Page;
			$pages->default_ipp = $Per_Page;
			$pages->url_next = $_SERVER["PHP_SELF"]."?name=admin&file=usersearch2&search=$search&QueryString=value&Page=";

			$pages->paginate();

			echo $pages->display_pages()
			?>
			<br><font color="#FFFFFF">.</font>
		</td>
	</tr>
</table>

<br>
		

<?php 
mysql_close();
?>
</body>
</html>