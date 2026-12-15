# Graph Report - e-office.sesaok.go.th  (2026-12-15)

## Corpus Check
- 744 files · ~575,278 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 14 file(s) not represented in the graph (top: (none) 13, .webmanifest 1)

## Summary
- 2401 nodes · 3294 edges · 661 communities (59 shown, 602 thin omitted)
- Extraction: 84% EXTRACTED · 16% INFERRED · 0% AMBIGUOUS · INFERRED: 518 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e60e3f55`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .fetchAll
- telegram.in.php
- function.in.php
- mysql_query
- .safeStr
- calendars
- security.in.php
- Calendar
- calendarswork
- mysql_error
- Calendarcar
- news/read.php
- readnews.php
- Security
- fonts.in.php
- years.in.php
- class.mysql.php
- thai-datepicker.js
- mysql_query
- buildMatrix
- ui.php
- legacy-compat.js
- hft_image
- tkk1_refs.in.php
- datepicker.js
- tkk1_format.in.php
- DocumentFormModel
- holiday_helper.php
- tkk4_addtabain.php
- .safeStr
- calendarswork/person.php
- addschoolska.php
- time_config.in.php
- google_calendar.in.php
- system_update.php
- tkknola/readod.php
- shell.js
- schema_upgrader.in.php
- Paginator
- Paginator
- Paginator
- Paginator
- Paginator
- Paginator
- tkk1/add.php
- Paginator
- Paginator
- Paginator
- Paginator
- E-Offices Project Context & Rules (Auto-loaded on any machine)
- pdf-stamp.js
- Paginator
- Paginator
- Paginator
- calendar/addevent.php
- tkk1/addedit.php
- tkk1/sent.php
- Paginator
- Paginator
- user/user.php
- CaptchaSecurityImages
- sql_importer.in.php
- google_calendar.php
- _calendar_helpers.php
- addarea.php
- newpass.php
- App\Core\Security
- manage_years.php
- snapshot_tools.php
- telegram_settings.php
- time_signers.php
- print.php
- readsupper.php
- tkk1/readod.php
- readtkk1.php
- tkk1/readtree.php
- tkk6/readtwo.php
- readodrest.php
- tkk6/readod.php
- readtworest.php
- tkknola/readtree.php
- tkknola/readtwo.php
- Router
- approval/readtwo.php
- social_login.in.php
- readtkk6_1.php
- font_settings.php
- readapproval.php
- .dbIndexes
- readcar.php
- readtkknola_1.php
- thainumDigit
- readtkk6.php
- xlsx_writer.in.php
- module_colors.php
- export_register_excel.php
- idle-logout.js
- signature_upload_widget.tpl.php
- mysql_real_escape_string

## God Nodes (most connected - your core abstractions)
1. `mysql_query()` - 94 edges
2. `mysql_real_escape_string()` - 53 edges
3. `mysql_fetch_assoc()` - 53 edges
4. `mysql_num_rows()` - 35 edges
5. `Security` - 30 edges
6. `DocumentFormModel` - 30 edges
7. `calendars` - 23 edges
8. `mo_telegram_db_connect()` - 23 edges
9. `Calendar` - 22 edges
10. `calendarswork` - 22 edges

## Surprising Connections (you probably didn't know these)
- `{closure#4}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkknola/readtree.php → includes/function.in.php
- `{closure#4}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkknola/readtwo.php → includes/function.in.php
- `{closure#4}()` --calls--> `mo_e()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/ui.php
- `{closure#3}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/function.in.php
- `{closure#4}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkknola/readod.php → includes/function.in.php

## Import Cycles
- None detected.

## Communities (661 total, 602 thin omitted)

### Community 0 - ".fetchAll"
Cohesion: 0.15
Nodes (5): Database, GroupReportModel, OfficeReportModel, mo_school_ensure_sort_column(), mo_school_order_sql()

### Community 1 - "telegram.in.php"
Cohesion: 0.07
Nodes (85): mo_csrf_token(), mo_login_rate_check(), mo_login_rate_fail(), mo_login_rate_file(), mo_login_rate_reset(), ThaiTimeConvert(), mo_staff_is_admin_id(), checkLinkOnce() (+77 more)

### Community 2 - "function.in.php"
Cohesion: 0.05
Nodes (26): dirsize(), mo_admin_pin_check(), mo_admin_pin_configured(), mo_admin_pin_hash(), mo_admin_pin_state(), mo_captcha_status_file(), mo_csrf_ok(), mo_equals() (+18 more)

### Community 3 - "mysql_query"
Cohesion: 0.05
Nodes (21): DB, mysql_num_rows(), mo_user_ensure_home_view_mode_col(), tkk6_1_count_unread(), kamsang_count_unread(), tkk16_count_unread(), tkk2_1_count_unread(), tkk2_count_unread() (+13 more)

### Community 4 - ".safeStr"
Cohesion: 0.18
Nodes (7): DocumentFormController, mo_proxy_audit(), mo_proxy_is_requested(), mo_proxy_render_banner(), mo_proxy_resolve_actor(), mo_user_order_sql(), mo_workgroup_order_sql()

### Community 5 - "calendars"
Cohesion: 0.10
Nodes (4): calendars, Mycalendard, Mycalendare, Mycalendars

### Community 6 - "security.in.php"
Cohesion: 0.11
Nodes (42): mo_sec_audit_dir(), mo_sec_audit_list_months(), mo_sec_audit_log(), mo_sec_audit_log_request(), mo_sec_audit_month_key(), mo_sec_audit_path(), mo_sec_audit_read(), mo_sec_client_ip() (+34 more)

### Community 7 - "Calendar"
Cohesion: 0.11
Nodes (3): Calendar, MyCalendar, MyCalendarc

### Community 8 - "calendarswork"
Cohesion: 0.11
Nodes (3): calendarswork, Mycalendarswork, Mycalendarswork2

### Community 9 - "mysql_error"
Cohesion: 0.18
Nodes (24): mysql_errno(), mysql_error(), mo_approval_backfill_snapshots(), mo_approval_backfill_user_snapshots(), mo_approval_ensure_snapshot_schema(), mo_approval_resolve_person_names(), mo_approval_save_requester_snapshot(), mo_approval_save_signer_snapshot() (+16 more)

### Community 11 - "news/read.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 12 - "readnews.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 13 - "Security"
Cohesion: 0.08
Nodes (8): AdminController, Controller, Security, {closure#1}(), moRecipAll(), moRecipCount(), moRecipGroup(), {closure#1}()

### Community 14 - "fonts.in.php"
Cohesion: 0.20
Nodes (19): FCKeditor, mo_fonts_all_families(), mo_fonts_builtin_list(), mo_fonts_ckeditor_options(), mo_fonts_config_path(), mo_fonts_custom_dir(), mo_fonts_delete(), mo_fonts_detect_format() (+11 more)

### Community 15 - "years.in.php"
Cohesion: 0.08
Nodes (32): fix_typo_collect_databases(), fix_typo_connect_db(), fix_typo_excerpt(), fix_typo_get_text_columns(), fix_typo_h(), fix_typo_highlight(), fix_typo_process_db(), mo_active_year() (+24 more)

### Community 16 - "class.mysql.php"
Cohesion: 0.10
Nodes (9): mysql_affected_rows(), mysql_connect(), mysql_escape_string(), mysql_fetch_array(), mysql_insert_id(), mysql_pconnect(), {closure#1}(), {closure#1}() (+1 more)

### Community 17 - "thai-datepicker.js"
Cohesion: 0.23
Nodes (20): bindDurationTarget(), recalc(), closePopup(), countWeekdaysInclusive(), enhanceDateInput(), ensurePopup(), injectStyles(), isoToThai() (+12 more)

### Community 18 - "mysql_query"
Cohesion: 0.10
Nodes (36): __mysql_ensure_link(), mysql_fetch_assoc(), mysql_query(), mysql_select_db(), mo_approval_requester_info(), mo_approval_signer_info(), mo_approval_snapshot_stats(), mo_comment_actor_info() (+28 more)

### Community 19 - "buildMatrix"
Cohesion: 0.26
Nodes (10): buildMatrix(), applyFormat(), drawFinder(), setFunc(), formatBits(), gfMul(), renderSvg(), rsEncode() (+2 more)

### Community 20 - "ui.php"
Cohesion: 0.12
Nodes (24): mo_get_user_tier(), mo_user_is_group_head_role(), mo_bi(), mo_e(), mo_module_color(), mo_module_color_catalog(), mo_module_color_defaults(), mo_module_colors() (+16 more)

### Community 21 - "legacy-compat.js"
Cohesion: 0.21
Nodes (4): MM_findObj(), MM_jumpMenu(), MM_jumpMenuGo(), MM_swapImage()

### Community 23 - "tkk1_refs.in.php"
Cohesion: 0.44
Nodes (10): mo_tkk1_ref_lookup(), mo_tkk1_ref_lookup_by_id(), mo_tkk1_ref_popup_url(), mo_tkk1_ref_types(), mo_tkk1_refs_ensure_table(), mo_tkk1_refs_get(), mo_tkk1_refs_render(), mo_tkk1_refs_replace() (+2 more)

### Community 24 - "datepicker.js"
Cohesion: 0.38
Nodes (9): adjustiFrame(), displayDatePicker(), drawDatePicker(), getButtonCode(), getDateString(), getFieldDate(), refreshDatePicker(), splitDateString() (+1 more)

### Community 25 - "tkk1_format.in.php"
Cohesion: 0.20
Nodes (17): {closure#1}(), {closure#2}(), _mo_tkk1_fmt_clean_inline_tree(), _mo_tkk1_fmt_clean_style(), _mo_tkk1_fmt_consume_leading_ws(), _mo_tkk1_fmt_finalize_paragraph(), _mo_tkk1_fmt_get_style_prop(), _mo_tkk1_fmt_node_has_visible_content() (+9 more)

### Community 27 - "holiday_helper.php"
Cohesion: 0.27
Nodes (5): mo_tkk6_calc_calendar_days(), mo_tkk6_calc_effective_days(), mo_tkk6_calc_working_days(), mo_tkk6_is_no_holiday_deduct(), {closure#1}()

### Community 28 - "tkk4_addtabain.php"
Cohesion: 0.33
Nodes (5): moTkk4SelectAllSchools(), moTkk4SelectGroup(), moTkk4ToggleDest(), moTkk4ToggleExtOther(), moTkk4UpdateCount()

### Community 29 - ".safeStr"
Cohesion: 0.30
Nodes (3): GroupReportController, OfficeReportController, mo_role_can()

### Community 30 - "calendarswork/person.php"
Cohesion: 0.21
Nodes (12): closeCheckoutModal(), fetchGps(), hasBootstrapModal(), haversine(), hideFallbackModal(), mo_cw_ensure_columns(), openCheckoutModal(), pad() (+4 more)

### Community 31 - "addschoolska.php"
Cohesion: 0.28
Nodes (3): moTkk7SelectAll(), moTkk7SelectGroup(), moTkk7UpdateCount()

### Community 32 - "time_config.in.php"
Cohesion: 0.40
Nodes (7): mo_time_config_path(), mo_time_default_config(), mo_time_effective_receive_timestamp(), mo_time_load_config(), mo_time_save_config(), mo_time_save_signers(), mo_time_save_working_hours()

### Community 33 - "google_calendar.in.php"
Cohesion: 0.23
Nodes (13): mo_gcal_config_path(), mo_gcal_default_executives(), mo_gcal_extract_calendar_id(), mo_gcal_extract_embed_url(), mo_gcal_fetch_ics(), mo_gcal_get_executives(), mo_gcal_get_month_events(), mo_gcal_load_config() (+5 more)

### Community 35 - "system_update.php"
Cohesion: 0.32
Nodes (3): mo_upd_create_local_backup(), mo_upd_extract_zip_to_root(), mo_upd_is_protected()

### Community 36 - "tkknola/readod.php"
Cohesion: 0.36
Nodes (5): checkregis(), {closure#4}(), moNolaGetDetail(), moNolaPick(), moNolaSync()

### Community 37 - "shell.js"
Cohesion: 0.47
Nodes (5): adjacentText(), clean(), setup(), measure(), stop()

### Community 38 - "schema_upgrader.in.php"
Cohesion: 0.60
Nodes (5): mo_schema_inspect(), mo_schema_upgrade_apply(), mo_schema_upgrade_expected_columns(), mo_schema_upgrade_expected_tables(), mo_schema_upgrade_widen_columns()

### Community 52 - "tkk1/add.php"
Cohesion: 0.47
Nodes (3): doLookup(), esc(), showErr()

### Community 59 - "E-Offices Project Context & Rules (Auto-loaded on any machine)"
Cohesion: 0.12
Nodes (13): 1. Project Identity & Production Environment, 3. Key Features & Conventions, 4. Coding & Security Rules (MUST FOLLOW), E-Offices Project Context & Rules (Auto-loaded on any machine), 1. ขั้นตอนติดตั้งระบบเริ่มต้น (แบบ WordPress), 2. การเพิ่มฐานข้อมูลสารบรรณแต่ละปี (2566, 2567, 2568, 2569), 3. การแยกโฟลเดอร์ `data25XX` ไปไว้ดิสก์อื่นหรือ NAS (เพื่อให้แบ็คอัพเว็บเร็วมาก), 4. การตั้งค่าความปลอดภัยใน Nginx (aaPanel) (+5 more)

### Community 60 - "pdf-stamp.js"
Cohesion: 0.39
Nodes (8): extractLegacyAlertMessage(), formatClientThaiDateTime(), loadStampImage(), moRegisterAndStampForm(), runStampAndUpload(), uploadStamped(), moStampPdfFile(), renderStampPngBytes()

### Community 69 - "calendar/addevent.php"
Cohesion: 0.57
Nodes (6): moCalAddDays(), moCalEsc(), moCalToMins(), moCheckCalOverlap(), moSetCalTime(), moUpdateCalDur()

### Community 79 - "tkk1/addedit.php"
Cohesion: 0.60
Nodes (3): doLookup(), esc(), showErr()

### Community 95 - "google_calendar.php"
Cohesion: 0.83
Nodes (3): moGcalAddRow(), moGcalReindex(), moGcalRemoveRow()

### Community 96 - "_calendar_helpers.php"
Cohesion: 0.38
Nodes (3): mo_cal_ensure_schema(), mo_cal_find_conflict(), mo_cal_to_mins()

### Community 100 - "addarea.php"
Cohesion: 0.09
Nodes (24): checkregis(), {closure#1}(), moTkk2CloseInlinePreview(), moTkk2FormatBytes(), moTkk2FormatThaiDate(), moTkk2OpenInlinePreview(), moTkk2RevokePreviewUrls(), moTkk2SanitizeTabain() (+16 more)

### Community 117 - "App\Core\Security"
Cohesion: 0.07
Nodes (19): moAppCount(), moAppGrp(), calcDays(), moCarCheckConflict(), moCarCount(), moCarGrp(), moCarToggleDriverOther(), moCarToTs() (+11 more)

### Community 126 - "telegram_settings.php"
Cohesion: 0.53
Nodes (3): allowTgTags(), escHtml(), renderPreview()

### Community 181 - "tkk6/readtwo.php"
Cohesion: 0.60
Nodes (4): checkregis(), moGetReadtwoDetail(), moPickRadioCheckbox(), moSyncReadtwoState()

### Community 182 - "readodrest.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdRestState()

### Community 183 - "tkk6/readod.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdState()

### Community 185 - "readtworest.php"
Cohesion: 0.60
Nodes (4): checkregis(), moGetReadtwoRestDetail(), moPickRestCheckbox(), moSyncReadtwoRestState()

### Community 196 - "tkknola/readtree.php"
Cohesion: 0.29
Nodes (4): {closure#3}(), {closure#4}(), moNolaTreePick(), moNolaTreeSync()

### Community 205 - "approval/readtwo.php"
Cohesion: 0.38
Nodes (3): moAppGetDetail(), moAppSync(), moAppValidate()

### Community 206 - "social_login.in.php"
Cohesion: 0.18
Nodes (20): mo_social_config_path(), mo_social_current_relative_url(), mo_social_db_connect(), mo_social_default_config(), mo_social_ensure_schema(), mo_social_find_link_by_provider_uid(), mo_social_get_all_links(), mo_social_get_link() (+12 more)

### Community 207 - "readtkk6_1.php"
Cohesion: 0.33
Nodes (6): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), printPage(), updatePrintFooter()

### Community 317 - "readcar.php"
Cohesion: 0.40
Nodes (3): {closure#3}(), printPage(), updatePrintFooter()

### Community 331 - "readtkknola_1.php"
Cohesion: 0.40
Nodes (3): {closure#3}(), printPage(), updatePrintFooter()

### Community 437 - "thainumDigit"
Cohesion: 0.31
Nodes (7): thai_date_fullmonth(), thainumDigit(), {closure#1}(), {closure#4}(), {closure#2}(), {closure#3}(), {closure#3}()

### Community 653 - "xlsx_writer.in.php"
Cohesion: 0.70
Nodes (4): mo_xlsx_build_file(), mo_xlsx_clean_text(), mo_xlsx_col_letter(), mo_xlsx_download()

### Community 657 - "idle-logout.js"
Cohesion: 0.48
Nodes (4): hideWarning(), recordActivity(), triggerLogout(), writeLastActivity()

### Community 659 - "mysql_real_escape_string"
Cohesion: 0.13
Nodes (27): 2. Database Architecture (Core DB vs Yearly Saraban DBs), mysql_real_escape_string(), CheckAdmin(), CheckLevel(), CheckLevelUser(), CheckLevelUsersch(), CheckSecretReader(), CheckUser() (+19 more)

## Knowledge Gaps
- **602 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `mysql_query()` connect `mysql_query` to `.fetchAll`, `telegram.in.php`, `function.in.php`, `mysql_query`, `.safeStr`, `_calendar_helpers.php`, `mysql_error`, `class.mysql.php`, `mysql_real_escape_string`, `tkk1_refs.in.php`, `calendarswork/person.php`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Are the 86 inferred relationships involving `mysql_query()` (e.g. with `mo_approval_backfill_snapshots()` and `mo_approval_backfill_user_snapshots()`) actually correct?**
  _`mysql_query()` has 86 INFERRED edges - model-reasoned connections that need verification._
- **Should `.fetchAll` be split into smaller, more focused modules?**
  _Cohesion score 0.14789915966386555 - nodes in this community are weakly interconnected._
- **Why does `Security` connect `Security` to `.safeStr`, `tkk4_addtabain.php`, `.safeStr`, `App\Core\Security`?**
  _High betweenness centrality (0.021) - this node is a cross-community bridge._
- **Are the 47 inferred relationships involving `mysql_real_escape_string()` (e.g. with `mo_proxy_resolve_actor()` and `CheckAdmin()`) actually correct?**
  _`mysql_real_escape_string()` has 47 INFERRED edges - model-reasoned connections that need verification._
- **Should `telegram.in.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06712852365026278 - nodes in this community are weakly interconnected._
- **Why does `mysql_real_escape_string()` connect `mysql_real_escape_string` to `_calendar_helpers.php`, `telegram.in.php`, `mysql_query`, `.safeStr`, `mysql_error`, `readtkk6_1.php`, `class.mysql.php`, `mysql_query`, `tkk1_refs.in.php`, `holiday_helper.php`?**
  _High betweenness centrality (0.015) - this node is a cross-community bridge._