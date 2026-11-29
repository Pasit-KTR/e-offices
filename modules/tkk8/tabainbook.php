<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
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
<form name="form3" method="post" action="?name=tkk8&file=tabainbook">
  
  <table width=1000  border="0" align="right" cellpadding="0" cellspacing="0">

    <tr class="unnamed1">
		<td  align="right" class="unnamed2">
			<img src="images/admin/search.jpg" alt="s" width="19" height="18">
		</td>
		
		<td width="100%" class="unnamed2">
			<div align="right">
			<strong>ระบุเงื่อนไข</strong>
			</div>
		</td>
		<td align="right" >
			<label>
			</label>
				<input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>">
		</td>
      <td width="110">
        <div align="right">
          <input type="submit" name="Submit2" value="ค้นหา">
        </div></td>
    </tr>
  </table>

  <br>
  </form>
<?php 

		$strSQL = "SELECT * FROM ".TB_TKK8." where id like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or posted like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' ";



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
			$pages->url_next = $_SERVER["PHP_SELF"]."?name=tkk3&file=tabainbook&search=$search&QueryString=value&Page=";

			$pages->paginate();

			echo $pages->display_pages()
			?>
			<br><font color="#FFFFFF">.</font>
		</td>
	</tr>

	<tr bgcolor="#009900">
		<td width="20" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ที่</div></font></td>
		<td class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">เรื่อง</div></font></td>
	<td width="150" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">วัน เดือน ปี</div></font></td>
		<td width="180" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">จาก</div></font></td>
		<td width="150" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ตรวจสอบ</div></font></td>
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

    <td width="10" class="unnamed2"><div align="center"><?php  echo"$objResult[id]"; ?></div></td>
	<td class="unnamed2">
		<div align="left">
		<A HREF="popup.php?name=tkk3&file=readtkk3_1&id=<?php  echo"$objResult[id]"; ?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 600, objectHeight: 600} )" class="highslide"><font color="#000000" size="2" face="MS Sans Serif, Tahoma, sans-serif">&nbsp;<?php  echo"$objResult[topic]"; ?></A>
			
		</div>
	</td>
<td width="150"class="unnamed2"><div align="left">&nbsp;

<?php echo ThaiTimeConvert("$objResult[post_date]",'','2');?>


	 </div></td>
	<td width="150"class="unnamed2"><div align="left">&nbsp;<?php  echo"$objResult[posted]"; ?></div></td>
	<td width="100"class="unnamed2"><div align="left">&nbsp;<A HREF="popup.php?name=tkk8&file=readtkk8_1&id=<?php  echo"$objResult[id]"; ?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 600, objectHeight: 600} )" class="highslide"><font color="#000000" size="2" face="MS Sans Serif, Tahoma, sans-serif">&nbsp;ตรวจสอบการรับ</A></div></td>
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
			$pages->url_next = $_SERVER["PHP_SELF"]."?name=tkk3&file=tabainbook&search=$search&QueryString=value&Page=";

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