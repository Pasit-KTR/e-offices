# Graph Report - e-offices  (2026-12-09)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 2343 nodes · 3163 edges · 664 communities (54 shown, 610 thin omitted)
- Extraction: 85% EXTRACTED · 15% INFERRED · 0% AMBIGUOUS · INFERRED: 471 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `2ff6bd4e`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- .fetchAll
- telegram.in.php
- mysql_query
- function.in.php
- mysql_fetch_assoc
- mysql_real_escape_string
- years.in.php
- calendars
- ui.php
- security.in.php
- Calendar
- calendarswork
- thainumDigit
- social_login.in.php
- Calendarcar
- news/read.php
- readnews.php
- Security
- thai-datepicker.js
- _tkk2_helpers.php
- class.mysql.php
- fonts.in.php
- system_images.in.php
- google_calendar.in.php
- register_export_tools.php
- upgrade_tables.sql
- calendarswork/person.php
- tkk2/addgroup.php
- buildMatrix
- legacy-compat.js
- hft_image
- tkk1_refs.in.php
- schema.sql
- datepicker.js
- time_config.in.php
- Router
- tkk4_addtabain.php
- mysql_fetch_array
- approval/readtwo.php
- addschoolska.php
- car_add.php
- system_update.php
- idle-logout.js
- export_register_excel.php
- calendar/addevent.php
- _calendar_helpers.php
- .e
- approval_add.php
- shell.js
- schema_upgrader.in.php
- Paginator
- telegram_settings.php
- Paginator
- Paginator
- Paginator
- Paginator
- Paginator
- tkk1/add.php
- addarea.php
- holiday_helper.php
- Paginator
- Paginator
- Paginator
- Paginator
- circular_addbook.php
- pdf-stamp.js
- xlsx_writer.in.php
- manage_years.php
- Paginator
- Paginator
- Paginator
- tkk1/addedit.php
- tkk1/sent.php
- tkk6/readod.php
- readodrest.php
- readtkk6.php
- Paginator
- Paginator
- user/user.php
- CaptchaSecurityImages
- sql_importer.in.php
- google_calendar.php
- tkk1/readtree.php
- newpass.php
- signature_upload_widget.tpl.php
- module_colors.php
- snapshot_tools.php
- time_signers.php
- readapproval.php
- print.php
- readsupper.php
- readtkk1.php

## God Nodes (most connected - your core abstractions)
1. `mysql_query()` - 87 edges
2. `mysql_fetch_assoc()` - 50 edges
3. `mysql_real_escape_string()` - 48 edges
4. `Security` - 45 edges
5. `DocumentFormModel` - 33 edges
6. `mysql_num_rows()` - 33 edges
7. `calendars` - 23 edges
8. `mo_telegram_db_connect()` - 23 edges
9. `Calendar` - 22 edges
10. `calendarswork` - 22 edges

## Surprising Connections (you probably didn't know these)
- `{closure#1}()` --calls--> `mysql_real_escape_string()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/class.mysql.php
- `{closure#4}()` --calls--> `mo_e()`  [INFERRED]
  modules/tkk6/readtkk6_1.php → includes/ui.php
- `mo_render_person_reports_fold()` --calls--> `mo_role_can()`  [INFERRED]
  index.php → includes/function.in.php
- `mo_render_saraban_tiles()` --calls--> `mo_role_can()`  [INFERRED]
  index.php → includes/function.in.php
- `{closure#3}()` --calls--> `thainumDigit()`  [INFERRED]
  modules/tkk6/_leave_review_doc.tpl.php → includes/function.in.php

## Import Cycles
- None detected.

## Communities (664 total, 610 thin omitted)

### Community 0 - ".fetchAll"
Cohesion: 0.05
Nodes (18): AdminController, DocumentFormController, GroupReportController, OfficeReportController, Controller, Database, DbOptimizer, DocumentFormModel (+10 more)

### Community 1 - "telegram.in.php"
Cohesion: 0.07
Nodes (86): mo_csrf_token(), mo_login_rate_check(), mo_login_rate_fail(), mo_login_rate_file(), mo_login_rate_reset(), ThaiTimeConvert(), mo_staff_is_admin_id(), mo_social_render_profile_widget() (+78 more)

### Community 2 - "mysql_query"
Cohesion: 0.04
Nodes (25): mysql_num_rows(), mo_user_ensure_home_view_mode_col(), approval_count_unread(), mo_cw_ensure_columns(), car_count_unread(), tkk6_1_count_unread(), kamsang_count_unread(), tkk16_count_unread() (+17 more)

### Community 3 - "function.in.php"
Cohesion: 0.05
Nodes (20): dirsize(), mo_admin_pin_check(), mo_admin_pin_configured(), mo_admin_pin_hash(), mo_admin_pin_state(), mo_captcha_status_file(), mo_csrf_ok(), mo_enforce_session_idle_timeout() (+12 more)

### Community 4 - "mysql_fetch_assoc"
Cohesion: 0.19
Nodes (37): mysql_errno(), mysql_error(), mysql_fetch_assoc(), mysql_query(), mo_approval_backfill_snapshots(), mo_approval_backfill_user_snapshots(), mo_approval_ensure_snapshot_schema(), mo_approval_resolve_person_names() (+29 more)

### Community 5 - "mysql_real_escape_string"
Cohesion: 0.19
Nodes (23): mysql_real_escape_string(), CheckAdmin(), CheckLevel(), CheckLevelUser(), CheckLevelUsersch(), CheckSecretReader(), CheckUser(), CheckUsersch() (+15 more)

### Community 6 - "years.in.php"
Cohesion: 0.07
Nodes (41): {closure#1}(), {closure#2}(), _mo_tkk1_fmt_clean_inline_tree(), _mo_tkk1_fmt_clean_style(), _mo_tkk1_fmt_consume_leading_ws(), _mo_tkk1_fmt_finalize_paragraph(), _mo_tkk1_fmt_get_style_prop(), _mo_tkk1_fmt_node_has_visible_content() (+33 more)

### Community 7 - "calendars"
Cohesion: 0.10
Nodes (4): calendars, Mycalendard, Mycalendare, Mycalendars

### Community 8 - "ui.php"
Cohesion: 0.12
Nodes (24): mo_get_user_tier(), mo_user_is_group_head_role(), mo_bi(), mo_e(), mo_module_color(), mo_module_color_catalog(), mo_module_color_defaults(), mo_module_colors() (+16 more)

### Community 9 - "security.in.php"
Cohesion: 0.16
Nodes (26): mo_sec_audit_dir(), mo_sec_audit_list_months(), mo_sec_audit_log(), mo_sec_audit_log_request(), mo_sec_audit_month_key(), mo_sec_audit_path(), mo_sec_audit_read(), mo_sec_client_ip() (+18 more)

### Community 10 - "Calendar"
Cohesion: 0.11
Nodes (3): Calendar, MyCalendar, MyCalendarc

### Community 11 - "calendarswork"
Cohesion: 0.11
Nodes (3): calendarswork, Mycalendarswork, Mycalendarswork2

### Community 12 - "thainumDigit"
Cohesion: 0.10
Nodes (17): thai_date_fullmonth(), thainumDigit(), {closure#1}(), {closure#3}(), printPage(), updatePrintFooter(), {closure#2}(), {closure#3}() (+9 more)

### Community 13 - "social_login.in.php"
Cohesion: 0.17
Nodes (19): mo_social_config_path(), mo_social_current_relative_url(), mo_social_db_connect(), mo_social_default_config(), mo_social_ensure_schema(), mo_social_find_link_by_provider_uid(), mo_social_get_all_links(), mo_social_get_link() (+11 more)

### Community 15 - "news/read.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 16 - "readnews.php"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 18 - "thai-datepicker.js"
Cohesion: 0.23
Nodes (20): bindDurationTarget(), recalc(), closePopup(), countWeekdaysInclusive(), enhanceDateInput(), ensurePopup(), injectStyles(), isoToThai() (+12 more)

### Community 19 - "_tkk2_helpers.php"
Cohesion: 0.18
Nodes (9): tkk2_history_user(), mo_tkk2_ensure_schema(), mo_tkk2_format_category_label(), mo_tkk2_format_last_actor(), mo_tkk2_get_received_map(), mo_tkk2_get_workgroups(), mo_tkk2_log_history(), mo_tkk2_workgroup_category_value() (+1 more)

### Community 20 - "class.mysql.php"
Cohesion: 0.10
Nodes (10): DB, mysql_affected_rows(), mysql_connect(), __mysql_ensure_link(), mysql_escape_string(), mysql_insert_id(), mysql_pconnect(), mysql_select_db() (+2 more)

### Community 21 - "fonts.in.php"
Cohesion: 0.23
Nodes (15): FCKeditor, mo_fonts_all_families(), mo_fonts_builtin_list(), mo_fonts_ckeditor_options(), mo_fonts_config_path(), mo_fonts_custom_dir(), mo_fonts_delete(), mo_fonts_detect_format() (+7 more)

### Community 22 - "system_images.in.php"
Cohesion: 0.32
Nodes (16): mo_sysimg_backup_default(), mo_sysimg_backup_root(), mo_sysimg_build_ico_from_png(), mo_sysimg_catalog(), mo_sysimg_favicon_targets(), mo_sysimg_file_info(), mo_sysimg_has_backup(), mo_sysimg_load_gd_image() (+8 more)

### Community 23 - "google_calendar.in.php"
Cohesion: 0.23
Nodes (13): mo_gcal_config_path(), mo_gcal_default_executives(), mo_gcal_extract_calendar_id(), mo_gcal_extract_embed_url(), mo_gcal_fetch_ics(), mo_gcal_get_executives(), mo_gcal_get_month_events(), mo_gcal_load_config() (+5 more)

### Community 24 - "register_export_tools.php"
Cohesion: 0.24
Nodes (11): closeModal(), getSortedSeqList(), hasBsModal(), hideFallbackModal(), openModal(), parseSeqInput(), selectedKeys(), showErr() (+3 more)

### Community 25 - "upgrade_tables.sql"
Cohesion: 0.13
Nodes (14): IF, `web_approval_comment_snapshot`, `web_approval_snapshot`, `web_comment_snapshot`, `web_holidays`, `web_odpr_history`, `web_role_permissions`, `web_telegram_config` (+6 more)

### Community 26 - "calendarswork/person.php"
Cohesion: 0.23
Nodes (11): closeCheckoutModal(), fetchGps(), hasBootstrapModal(), haversine(), hideFallbackModal(), openCheckoutModal(), pad(), selectedMode() (+3 more)

### Community 27 - "tkk2/addgroup.php"
Cohesion: 0.21
Nodes (7): moTkk2AddValidate(), moTkk2HideExtSuggest(), moTkk2RenderExtSuggest(), moTkk2SanitizeTabain(), moTkk2ThaiToArabicDigits(), moTkk2ToggleNoTabain(), moTkk2ToggleSrc()

### Community 28 - "buildMatrix"
Cohesion: 0.26
Nodes (10): buildMatrix(), applyFormat(), drawFinder(), setFunc(), formatBits(), gfMul(), renderSvg(), rsEncode() (+2 more)

### Community 29 - "legacy-compat.js"
Cohesion: 0.21
Nodes (4): MM_findObj(), MM_jumpMenu(), MM_jumpMenuGo(), MM_swapImage()

### Community 31 - "tkk1_refs.in.php"
Cohesion: 0.44
Nodes (10): mo_tkk1_ref_lookup(), mo_tkk1_ref_lookup_by_id(), mo_tkk1_ref_popup_url(), mo_tkk1_ref_types(), mo_tkk1_refs_ensure_table(), mo_tkk1_refs_get(), mo_tkk1_refs_render(), mo_tkk1_refs_replace() (+2 more)

### Community 32 - "schema.sql"
Cohesion: 0.18
Nodes (10): IF, `web_admin`, `web_groups`, `web_role_permissions`, `web_telegram_config`, `web_telegram_tokens`, `web_user`, `web_user_telegram` (+2 more)

### Community 33 - "datepicker.js"
Cohesion: 0.38
Nodes (9): adjustiFrame(), displayDatePicker(), drawDatePicker(), getButtonCode(), getDateString(), getFieldDate(), refreshDatePicker(), splitDateString() (+1 more)

### Community 34 - "time_config.in.php"
Cohesion: 0.40
Nodes (7): mo_time_config_path(), mo_time_default_config(), mo_time_effective_receive_timestamp(), mo_time_load_config(), mo_time_save_config(), mo_time_save_signers(), mo_time_save_working_hours()

### Community 36 - "tkk4_addtabain.php"
Cohesion: 0.33
Nodes (5): moTkk4SelectAllSchools(), moTkk4SelectGroup(), moTkk4ToggleDest(), moTkk4ToggleExtOther(), moTkk4UpdateCount()

### Community 37 - "mysql_fetch_array"
Cohesion: 0.20
Nodes (4): mysql_fetch_array(), {closure#1}(), {closure#1}(), {closure#1}()

### Community 38 - "approval/readtwo.php"
Cohesion: 0.28
Nodes (3): getDetail(), needsDetail(), sync()

### Community 39 - "addschoolska.php"
Cohesion: 0.28
Nodes (3): moTkk7SelectAll(), moTkk7SelectGroup(), moTkk7UpdateCount()

### Community 40 - "car_add.php"
Cohesion: 0.39
Nodes (6): calcDays(), moCarCheckConflict(), moCarCount(), moCarGrp(), moCarToggleDriverOther(), moCarToTs()

### Community 41 - "system_update.php"
Cohesion: 0.32
Nodes (3): mo_upd_create_local_backup(), mo_upd_extract_zip_to_root(), mo_upd_is_protected()

### Community 42 - "idle-logout.js"
Cohesion: 0.48
Nodes (4): hideWarning(), recordActivity(), triggerLogout(), writeLastActivity()

### Community 46 - "calendar/addevent.php"
Cohesion: 0.57
Nodes (6): moCalAddDays(), moCalEsc(), moCalToMins(), moCheckCalOverlap(), moSetCalTime(), moUpdateCalDur()

### Community 47 - "_calendar_helpers.php"
Cohesion: 0.38
Nodes (3): mo_cal_ensure_schema(), mo_cal_find_conflict(), mo_cal_to_mins()

### Community 51 - "shell.js"
Cohesion: 0.47
Nodes (5): adjacentText(), clean(), setup(), measure(), stop()

### Community 52 - "schema_upgrader.in.php"
Cohesion: 0.60
Nodes (5): mo_schema_inspect(), mo_schema_upgrade_apply(), mo_schema_upgrade_expected_columns(), mo_schema_upgrade_expected_tables(), mo_schema_upgrade_widen_columns()

### Community 54 - "telegram_settings.php"
Cohesion: 0.53
Nodes (3): allowTgTags(), escHtml(), renderPreview()

### Community 65 - "tkk1/add.php"
Cohesion: 0.47
Nodes (3): doLookup(), esc(), showErr()

### Community 66 - "addarea.php"
Cohesion: 0.47
Nodes (3): checkregis(), moTkk2SanitizeTabain(), moTkk2ThaiToArabicDigits()

### Community 68 - "holiday_helper.php"
Cohesion: 0.53
Nodes (4): mo_tkk6_calc_calendar_days(), mo_tkk6_calc_effective_days(), mo_tkk6_calc_working_days(), mo_tkk6_is_no_holiday_deduct()

### Community 73 - "circular_addbook.php"
Cohesion: 0.60
Nodes (3): moRecipAll(), moRecipCount(), moRecipGroup()

### Community 74 - "pdf-stamp.js"
Cohesion: 0.70
Nodes (4): formatClientThaiDateTime(), loadStampImage(), moStampPdfFile(), renderStampPngBytes()

### Community 75 - "xlsx_writer.in.php"
Cohesion: 0.70
Nodes (4): mo_xlsx_build_file(), mo_xlsx_clean_text(), mo_xlsx_col_letter(), mo_xlsx_download()

### Community 94 - "tkk1/addedit.php"
Cohesion: 0.60
Nodes (3): doLookup(), esc(), showErr()

### Community 102 - "tkk6/readod.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdState()

### Community 103 - "readodrest.php"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdRestState()

### Community 113 - "google_calendar.php"
Cohesion: 0.83
Nodes (3): moGcalAddRow(), moGcalReindex(), moGcalRemoveRow()

## Knowledge Gaps
- **610 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `mysql_query()` connect `mysql_fetch_assoc` to `.fetchAll`, `telegram.in.php`, `mysql_query`, `mysql_fetch_array`, `_calendar_helpers.php`, `_tkk2_helpers.php`, `class.mysql.php`, `tkk1_refs.in.php`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **Are the 79 inferred relationships involving `mysql_query()` (e.g. with `mo_approval_backfill_snapshots()` and `mo_approval_backfill_user_snapshots()`) actually correct?**
  _`mysql_query()` has 79 INFERRED edges - model-reasoned connections that need verification._
- **Should `.fetchAll` be split into smaller, more focused modules?**
  _Cohesion score 0.05098910398815191 - nodes in this community are weakly interconnected._
- **Why does `Security` connect `Security` to `.fetchAll`, `tkk4_addtabain.php`, `car_add.php`, `circular_addbook.php`, `.e`, `approval_add.php`, `register_export_tools.php`, `kamsang_addtabain.php`, `tkk6_addsick.php`, `tkk6_leave.php`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Are the 47 inferred relationships involving `mysql_fetch_assoc()` (e.g. with `mo_approval_backfill_snapshots()` and `mo_approval_backfill_user_snapshots()`) actually correct?**
  _`mysql_fetch_assoc()` has 47 INFERRED edges - model-reasoned connections that need verification._
- **Should `telegram.in.php` be split into smaller, more focused modules?**
  _Cohesion score 0.06661991584852735 - nodes in this community are weakly interconnected._
- **Why does `mysql_real_escape_string()` connect `mysql_real_escape_string` to `.fetchAll`, `telegram.in.php`, `mysql_query`, `mysql_fetch_assoc`, `mysql_fetch_array`, `thainumDigit`, `_calendar_helpers.php`, `_tkk2_helpers.php`, `class.mysql.php`, `tkk1_refs.in.php`?**
  _High betweenness centrality (0.012) - this node is a cross-community bridge._