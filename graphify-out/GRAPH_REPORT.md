# Graph Report - e-office.sesaok.go.th  (2026-12-17)

## Corpus Check
- 746 files · ~589,774 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 14 file(s) not represented in the graph (top: (none) 13, .webmanifest 1)

## Summary
- 2443 nodes · 3423 edges · 660 communities (56 shown, 604 thin omitted)
- Extraction: 83% EXTRACTED · 17% INFERRED · 0% AMBIGUOUS · INFERRED: 569 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `39205636`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .fetchAll
- telegram.in.php
- function.in.php
- mysql_query
- DocumentFormModel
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
- buildMatrix
- ui.php
- legacy-compat.js
- hft_image
- tkk1_refs.in.php
- datepicker.js
- mo_user_order_sql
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
1. `mysql_query()` - 106 edges
2. `mysql_fetch_assoc()` - 62 edges
3. `mysql_real_escape_string()` - 60 edges
4. `mysql_num_rows()` - 39 edges
5. `DocumentFormModel` - 30 edges
6. `Security` - 28 edges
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
- `{closure#1}()` --calls--> `mysql_real_escape_string()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/class.mysql.php
- `{closure#3}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/function.in.php

## Import Cycles
- None detected.

## Communities (660 total, 604 thin omitted)

### Community 0 - ".fetchAll"
Cohesion: 0.12
Nodes (5): Database, GroupReportModel, OfficeReportModel, mo_school_ensure_sort_column(), mo_school_order_sql()

### Community 1 - "telegram.in.php"
Cohesion: 0.07
Nodes (86): mo_csrf_token(), mo_login_rate_check(), mo_login_rate_fail(), mo_login_rate_file(), mo_login_rate_reset(), ThaiTimeConvert(), mo_staff_is_admin_id(), mo_social_render_profile_widget() (+78 more)

### Community 2 - "function.in.php"
Cohesion: 0.04
Nodes (36): dirsize(), mo_admin_pin_check(), mo_admin_pin_configured(), mo_admin_pin_hash(), mo_captcha_status_file(), mo_csrf_ok(), mo_current_staff_user(), mo_ensure_la_school_column() (+28 more)

### Community 3 - "mysql_query"
Cohesion: 0.04
Nodes (43): mysql_num_rows(), mysql_query(), mo_approval_snapshot_stats(), mo_tkk1_snapshot_stats(), mo_user_ensure_home_view_mode_col(), approval_count_unread(), mo_cal_ensure_schema(), mo_cal_find_conflict() (+35 more)

### Community 4 - "DocumentFormModel"
Cohesion: 0.11
Nodes (4): DocumentFormController, DocumentFormModel, mo_role_can(), mo_workgroup_order_sql()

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
Cohesion: 0.20
Nodes (33): mysql_errno(), mysql_error(), mysql_fetch_assoc(), mo_doc_actor_info(), mo_doc_backfill_all_snapshots(), mo_doc_backfill_user_snapshots(), mo_doc_capture_row_snapshots(), mo_doc_ensure_snapshot_schema() (+25 more)

### Community 11 - "news/read.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 12 - "readnews.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 13 - "Security"
Cohesion: 0.09
Nodes (5): AdminController, Controller, DbOptimizer, Security, {closure#1}()

### Community 14 - "fonts.in.php"
Cohesion: 0.20
Nodes (19): FCKeditor, mo_fonts_all_families(), mo_fonts_builtin_list(), mo_fonts_ckeditor_options(), mo_fonts_config_path(), mo_fonts_custom_dir(), mo_fonts_delete(), mo_fonts_detect_format() (+11 more)

### Community 15 - "years.in.php"
Cohesion: 0.05
Nodes (52): fix_typo_collect_databases(), fix_typo_connect_db(), fix_typo_excerpt(), fix_typo_get_text_columns(), fix_typo_h(), fix_typo_highlight(), fix_typo_process_db(), {closure#1}() (+44 more)

### Community 16 - "class.mysql.php"
Cohesion: 0.11
Nodes (7): DB, mysql_affected_rows(), mysql_connect(), mysql_escape_string(), mysql_insert_id(), mysql_pconnect(), mysql_select_db()

### Community 17 - "thai-datepicker.js"
Cohesion: 0.23
Nodes (20): bindDurationTarget(), recalc(), closePopup(), countWeekdaysInclusive(), enhanceDateInput(), ensurePopup(), injectStyles(), isoToThai() (+12 more)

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
Cohesion: 0.37
Nodes (14): mo_tkk1_ref_display_title(), mo_tkk1_ref_lookup(), mo_tkk1_ref_lookup_by_id(), mo_tkk1_ref_popup_url(), mo_tkk1_ref_types(), mo_tkk1_refs_ensure_table(), mo_tkk1_refs_get(), mo_tkk1_refs_render() (+6 more)

### Community 24 - "datepicker.js"
Cohesion: 0.38
Nodes (9): adjustiFrame(), displayDatePicker(), drawDatePicker(), getButtonCode(), getDateString(), getFieldDate(), refreshDatePicker(), splitDateString() (+1 more)

### Community 25 - "mo_user_order_sql"
Cohesion: 0.29
Nodes (7): mo_proxy_audit(), mo_proxy_build_url_with_exec(), mo_proxy_is_requested(), mo_proxy_list_executives(), mo_proxy_render_banner(), mo_proxy_resolve_actor(), mo_user_order_sql()

### Community 27 - "holiday_helper.php"
Cohesion: 0.27
Nodes (5): mo_tkk6_calc_calendar_days(), mo_tkk6_calc_effective_days(), mo_tkk6_calc_working_days(), mo_tkk6_is_no_holiday_deduct(), {closure#1}()

### Community 28 - "tkk4_addtabain.php"
Cohesion: 0.33
Nodes (5): moTkk4SelectAllSchools(), moTkk4SelectGroup(), moTkk4ToggleDest(), moTkk4ToggleExtOther(), moTkk4UpdateCount()

### Community 30 - "calendarswork/person.php"
Cohesion: 0.23
Nodes (11): closeCheckoutModal(), fetchGps(), hasBootstrapModal(), haversine(), hideFallbackModal(), openCheckoutModal(), pad(), selectedMode() (+3 more)

### Community 31 - "addschoolska.php"
Cohesion: 0.25
Nodes (6): moTkk7SanitizeTabain(), moTkk7SelectAll(), moTkk7SelectGroup(), moTkk7ThaiToArabicDigits(), moTkk7UpdateCount(), moTkk7Validate()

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
Cohesion: 0.39
Nodes (7): mo_schema_drop_unused_tables(), mo_schema_inspect(), mo_schema_unused_tables_catalog(), mo_schema_upgrade_apply(), mo_schema_upgrade_expected_columns(), mo_schema_upgrade_expected_tables(), mo_schema_upgrade_widen_columns()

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

### Community 100 - "addarea.php"
Cohesion: 0.09
Nodes (26): checkregis(), {closure#1}(), moTkk2CloseInlinePreview(), moTkk2FormatBytes(), moTkk2FormatThaiDate(), moTkk2OpenInlinePreview(), moTkk2RevokePreviewUrls(), moTkk2SanitizeTabain() (+18 more)

### Community 117 - "App\Core\Security"
Cohesion: 0.05
Nodes (27): moAppCount(), moAppGrp(), calcDays(), moCarCheckConflict(), moCarCount(), moCarGrp(), moCarToggleDriverOther(), moCarToTs() (+19 more)

### Community 126 - "telegram_settings.php"
Cohesion: 0.53
Nodes (3): allowTgTags(), escHtml(), renderPreview()

### Community 181 - "tkk6/readtwo.php"
Cohesion: 0.47
Nodes (4): checkregis(), moGetReadtwoDetail(), moPickRadioCheckbox(), moSyncReadtwoState()

### Community 182 - "readodrest.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdRestState()

### Community 183 - "tkk6/readod.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdState()

### Community 185 - "readtworest.php"
Cohesion: 0.47
Nodes (4): checkregis(), moGetReadtwoRestDetail(), moPickRestCheckbox(), moSyncReadtwoRestState()

### Community 196 - "tkknola/readtree.php"
Cohesion: 0.29
Nodes (4): {closure#3}(), {closure#4}(), moNolaTreePick(), moNolaTreeSync()

### Community 205 - "approval/readtwo.php"
Cohesion: 0.38
Nodes (3): moAppGetDetail(), moAppSync(), moAppValidate()

### Community 206 - "social_login.in.php"
Cohesion: 0.17
Nodes (19): mo_social_config_path(), mo_social_current_relative_url(), mo_social_db_connect(), mo_social_default_config(), mo_social_ensure_schema(), mo_social_find_link_by_provider_uid(), mo_social_get_all_links(), mo_social_get_link() (+11 more)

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
Cohesion: 0.09
Nodes (41): 2. Database Architecture (Core DB vs Yearly Saraban DBs), __mysql_ensure_link(), mysql_fetch_array(), mysql_real_escape_string(), CheckAdmin(), CheckLevel(), CheckLevelUser(), CheckLevelUsersch() (+33 more)

## Knowledge Gaps
- **604 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Security` connect `Security` to `.safeStr`, `tkk4_addtabain.php`, `DocumentFormModel`, `App\Core\Security`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Are the 98 inferred relationships involving `mysql_query()` (e.g. with `mo_doc_actor_info()` and `mo_doc_backfill_all_snapshots()`) actually correct?**
  _`mysql_query()` has 98 INFERRED edges - model-reasoned connections that need verification._
- **Should `.fetchAll` be split into smaller, more focused modules?**
  _Cohesion score 0.12439024390243902 - nodes in this community are weakly interconnected._
- **Why does `mysql_real_escape_string()` connect `mysql_real_escape_string` to `telegram.in.php`, `function.in.php`, `mysql_query`, `mysql_error`, `readtkk6_1.php`, `class.mysql.php`, `tkk1_refs.in.php`, `mo_user_order_sql`, `holiday_helper.php`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Are the 59 inferred relationships involving `mysql_fetch_assoc()` (e.g. with `mo_doc_actor_info()` and `mo_doc_backfill_all_snapshots()`) actually correct?**
  _`mysql_fetch_assoc()` has 59 INFERRED edges - model-reasoned connections that need verification._
- **Should `telegram.in.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06661991584852735 - nodes in this community are weakly interconnected._
- **Why does `mysql_query()` connect `mysql_query` to `.fetchAll`, `telegram.in.php`, `function.in.php`, `DocumentFormModel`, `mysql_error`, `class.mysql.php`, `mysql_real_escape_string`, `tkk1_refs.in.php`, `mo_user_order_sql`?**
  _High betweenness centrality (0.020) - this node is a cross-community bridge._