<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE width="100%" border="0" height="500" align="left" cellpadding="0" cellspacing="0">
    <TR>
        <TD Valign="top">
            <TABLE align="center" cellSpacing="0" cellPadding="0" width="900" border="0">
                <TR>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth1','acepopup','1024','720','center','front');">มกราคม</A></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth2','acepopup','1024','720','center','front');">กุมภาพันธ์</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth3','acepopup','1024','720','center','front');">มีนาคม</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth4','acepopup','1024','720','center','front');">เมษายน</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth5','acepopup','1024','720','center','front');">พฤษภาคม</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth6','acepopup','1024','720','center','front');">มิถุนายน</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth7','acepopup','1024','720','center','front');">กุรกฎาคม</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth8','acepopup','1024','720','center','front');">สิงหาคม</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth9','acepopup','1024','720','center','front');">กันยายน</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth10','acepopup','1024','720','center','front');">ตุลาคม</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth11','acepopup','1024','720','center','front');">พฤศจิกายน</a></u></b></TD>
                    <TD align="center" vAlign="top"><b><u><A HREF="javascript:NewWindow('popup.php?name=tkk2&file=tabainrubmonth12','acepopup','1024','720','center','front');">ธันวาคม</a></u></b></TD>
                </TR>        
            </TABLE>
            <form name="form3" method="post" action="?name=tkk2&file=tabainrub">
            <?php
            // ดึงค่า
            $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
            $res['year'] = $db->select_query("SELECT * FROM " . TB_YEARS_CAT . " ORDER BY id DESC LIMIT 1 ");
            $arr['year'] = $db->fetch($res['year']);
            
            // Safely assign search variable
            $search = isset($_GET['search']) ? $_GET['search'] : (isset($_POST['search']) ? $_POST['search'] : '');
            ?>
            <table width="100%" border="0" align="left" cellpadding="0" cellspacing="0">
                <tr class="unnamed1">
                    <td align="left" width="60%" class="unnamed2">
                        <A HREF="?name=tkk2&file=tabainrub">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle"></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือราชการ<?= htmlspecialchars($arr['year']['name']); ?></B>&nbsp;<img src="images/iconfile/excel.png" width="20"/>&nbsp;<A HREF="?name=tkk2&file=tabainrubexcel"><B>ดาวน์โหลดเอกสาร Excel</B></a>
                    </td>
                    <td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหรือเลขทะเบียนที่ต้องการคันหา&nbsp;&nbsp;</B> </div></td>
                    <td align="right" width="15%"><input name="search" type="text" id="search" value="<?= htmlspecialchars($search); ?>"></td>
                    <td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
                </tr>
            </table>
            </form>
        </td>
    </tr>
    <tr>
        <td Valign="top">
            <table width="100%" height="500" border="0" align="left" cellpadding="0" cellspacing="0">
                <tr>
                    <td Valign="top">
                        <table width="100%" border="0" align="center" cellpadding="0" cellspacing="2" bordercolor="#999999" bordercolordark="#FFFFFF">
                            <tr height="25" bgcolor="#336633">
                                <td width="5%" align="center"><font color="#FFFFFF"><B>เลขรับ</B></font></td>
                                <td width="15%" align="center"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
                                <td width="5%" align="center"><font color="#FFFFFF"><B>ประเภท</B></font></td>
                                <td width="45%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
                                <td width="15%" align="center"><font color="#FFFFFF"><B>วัน-เดือน-ปี</B></font></td>
                                <td width="15%" align="center"><font color="#FFFFFF"><B>จาก</B></font></td>
                            </tr>
                            <?php
                            $limit = 20;
                            // Make sure $SQLwhere is defined if you use it, otherwise omit it safely.
                            $SQLwhere = isset($SQLwhere) ? $SQLwhere : ''; 
                            
                            $SUMPAGE = $db->num_rows(TB_TKK2, "id", "$SQLwhere (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and praphet!='0' and year='" . $arr['year']['name'] . "' ");
                            
                            $page = isset($_GET['page']) ? $_GET['page'] : 1;
                            if (empty($page)) {
                                $page = 1;
                            }
                            
                            $rt = $SUMPAGE % $limit;
                            $totalpage = ($rt != 0) ? floor($SUMPAGE / $limit) + 1 : floor($SUMPAGE / $limit); 
                            $goto = ($page - 1) * $limit;

                            $res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%') and praphet!='0' and year='" . $arr['year']['name'] . "' ORDER BY id DESC LIMIT $goto, $limit ");
                            
                            while ($arr['tkk2'] = $db->fetch($res['tkk2'])) {
                                // REMOVED the unused TB_user query that was likely crashing Page 2.
                            ?> 
                            <tr bgcolor="#FFFFFF">
                                <td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['idtabain'])); ?></td>
                                <td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['tabain'])); ?></td>
                                <td align="center" valign="top"><IMG SRC="myoffice/<?php echo htmlspecialchars($arr['tkk2']['praphet']); ?>.png"></td>
                                <td align="left" valign="top">&nbsp;<A HREF="popup.php?name=tkk2&file=readtkk2&id=<?php echo $arr['tkk2']['id']; ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo htmlspecialchars(thainumDigit($arr['tkk2']['topic'])); ?></A></td>
                                <td align="center" valign="top"><?php echo @thainumDigit(thai_date_short($arr['tkk2']['post_date'], '', '')); ?></td>
                                <td align="left" valign="top">&nbsp;<?php echo htmlspecialchars(thainumDigit($arr['tkk2']['school'])); ?></td>
                            </tr>
                            <tr>
                                <td colspan="6" height="1" class="dotline"></td>
                            </tr>
                            <?php
                            }
                            ?>
                        </table>    
                        <?php
                        SplitPage($page, $totalpage, "?name=tkk2&file=tabainrub&search=$search");
                        echo $ShowSumPages;
                        echo $ShowPages;
                        ?>
                    </TD>
                </TR>
            </TABLE>
        </TD>
    </TR>
</TABLE>