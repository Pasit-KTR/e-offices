# Graph Report - e-offices  (2026-12-09)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 2337 nodes · 3153 edges · 663 communities (53 shown, 610 thin omitted)
- Extraction: 85% EXTRACTED · 15% INFERRED · 0% AMBIGUOUS · INFERRED: 467 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a447a582`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Community 0
- Community 1
- Community 2
- Community 3
- Community 4
- Community 5
- Community 6
- Community 7
- Community 8
- Community 9
- Community 10
- Community 11
- Community 12
- Community 13
- Community 14
- Community 15
- Community 16
- Community 17
- Community 18
- Community 19
- Community 20
- Community 21
- Community 22
- Community 23
- Community 24
- Community 25
- Community 26
- Community 27
- Community 28
- Community 29
- Community 30
- Community 31
- Community 32
- Community 33
- Community 34
- Community 35
- Community 36
- Community 37
- Community 38
- Community 39
- Community 40
- Community 41
- Community 42
- Community 43
- Community 46
- Community 47
- Community 49
- Community 50
- Community 51
- Community 52
- Community 53
- Community 54
- Community 55
- Community 56
- Community 57
- Community 59
- Community 60
- Community 65
- Community 66
- Community 68
- Community 69
- Community 70
- Community 71
- Community 72
- Community 73
- Community 74
- Community 75
- Community 77
- Community 79
- Community 81
- Community 84
- Community 94
- Community 96
- Community 102
- Community 103
- Community 104
- Community 105
- Community 107
- Community 108
- Community 109
- Community 110
- Community 113
- Community 120
- Community 137
- Community 141
- Community 145
- Community 146
- Community 147
- Community 151
- Community 161
- Community 174
- Community 181

## God Nodes (most connected - your core abstractions)
1. `mysql_query()` - 87 edges
2. `mysql_fetch_assoc()` - 50 edges
3. `mysql_real_escape_string()` - 47 edges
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

## Communities (663 total, 610 thin omitted)

### Community 0 - "Community 0"
Cohesion: 0.05
Nodes (18): AdminController, DocumentFormController, GroupReportController, OfficeReportController, Controller, Database, DbOptimizer, DocumentFormModel (+10 more)

### Community 1 - "Community 1"
Cohesion: 0.07
Nodes (86): mo_csrf_token(), mo_login_rate_check(), mo_login_rate_fail(), mo_login_rate_file(), mo_login_rate_reset(), ThaiTimeConvert(), mo_staff_is_admin_id(), mo_social_render_profile_widget() (+78 more)

### Community 2 - "Community 2"
Cohesion: 0.05
Nodes (37): mysql_num_rows(), mysql_query(), mo_user_ensure_home_view_mode_col(), approval_count_unread(), mo_cw_ensure_columns(), car_count_unread(), tkk6_1_count_unread(), kamsang_count_unread() (+29 more)

### Community 3 - "Community 3"
Cohesion: 0.05
Nodes (20): dirsize(), mo_admin_pin_check(), mo_admin_pin_configured(), mo_admin_pin_hash(), mo_admin_pin_state(), mo_captcha_status_file(), mo_csrf_ok(), mo_enforce_session_idle_timeout() (+12 more)

### Community 4 - "Community 4"
Cohesion: 0.17
Nodes (34): mysql_errno(), mysql_error(), mysql_fetch_assoc(), mo_approval_backfill_snapshots(), mo_approval_backfill_user_snapshots(), mo_approval_ensure_snapshot_schema(), mo_approval_resolve_person_names(), mo_approval_save_requester_snapshot() (+26 more)

### Community 5 - "Community 5"
Cohesion: 0.12
Nodes (22): mysql_fetch_array(), mysql_real_escape_string(), CheckAdmin(), CheckLevel(), CheckLevelUser(), CheckLevelUsersch(), CheckSecretReader(), CheckUser() (+14 more)

### Community 6 - "Community 6"
Cohesion: 0.10
Nodes (23): mo_active_year(), mo_hex_mix(), mo_is_readonly_year(), mo_year_color_presets(), mo_year_default_color(), mo_year_sanitize_color(), mo_year_theme(), mo_years_config_path() (+15 more)

### Community 7 - "Community 7"
Cohesion: 0.10
Nodes (4): calendars, Mycalendard, Mycalendare, Mycalendars

### Community 8 - "Community 8"
Cohesion: 0.12
Nodes (24): mo_get_user_tier(), mo_user_is_group_head_role(), mo_bi(), mo_e(), mo_module_color(), mo_module_color_catalog(), mo_module_color_defaults(), mo_module_colors() (+16 more)

### Community 9 - "Community 9"
Cohesion: 0.16
Nodes (26): mo_sec_audit_dir(), mo_sec_audit_list_months(), mo_sec_audit_log(), mo_sec_audit_log_request(), mo_sec_audit_month_key(), mo_sec_audit_path(), mo_sec_audit_read(), mo_sec_client_ip() (+18 more)

### Community 10 - "Community 10"
Cohesion: 0.11
Nodes (3): Calendar, MyCalendar, MyCalendarc

### Community 11 - "Community 11"
Cohesion: 0.11
Nodes (3): calendarswork, Mycalendarswork, Mycalendarswork2

### Community 12 - "Community 12"
Cohesion: 0.10
Nodes (17): thai_date_fullmonth(), thainumDigit(), {closure#1}(), {closure#3}(), printPage(), updatePrintFooter(), {closure#2}(), {closure#3}() (+9 more)

### Community 13 - "Community 13"
Cohesion: 0.17
Nodes (19): mo_social_config_path(), mo_social_current_relative_url(), mo_social_db_connect(), mo_social_default_config(), mo_social_ensure_schema(), mo_social_find_link_by_provider_uid(), mo_social_get_all_links(), mo_social_get_link() (+11 more)

### Community 15 - "Community 15"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 16 - "Community 16"
Cohesion: 0.16
Nodes (19): setBold(), setCenter(), setColor(), setEmail(), setFlash(), setglow(), setImage(), setItalic() (+11 more)

### Community 18 - "Community 18"
Cohesion: 0.23
Nodes (20): bindDurationTarget(), recalc(), closePopup(), countWeekdaysInclusive(), enhanceDateInput(), ensurePopup(), injectStyles(), isoToThai() (+12 more)

### Community 19 - "Community 19"
Cohesion: 0.20
Nodes (17): {closure#1}(), {closure#2}(), _mo_tkk1_fmt_clean_inline_tree(), _mo_tkk1_fmt_clean_style(), _mo_tkk1_fmt_consume_leading_ws(), _mo_tkk1_fmt_finalize_paragraph(), _mo_tkk1_fmt_get_style_prop(), _mo_tkk1_fmt_node_has_visible_content() (+9 more)

### Community 20 - "Community 20"
Cohesion: 0.13
Nodes (10): mysql_affected_rows(), mysql_connect(), __mysql_ensure_link(), mysql_escape_string(), mysql_insert_id(), mysql_pconnect(), mysql_select_db(), mo_approval_requester_info() (+2 more)

### Community 21 - "Community 21"
Cohesion: 0.23
Nodes (15): FCKeditor, mo_fonts_all_families(), mo_fonts_builtin_list(), mo_fonts_ckeditor_options(), mo_fonts_config_path(), mo_fonts_custom_dir(), mo_fonts_delete(), mo_fonts_detect_format() (+7 more)

### Community 22 - "Community 22"
Cohesion: 0.32
Nodes (16): mo_sysimg_backup_default(), mo_sysimg_backup_root(), mo_sysimg_build_ico_from_png(), mo_sysimg_catalog(), mo_sysimg_favicon_targets(), mo_sysimg_file_info(), mo_sysimg_has_backup(), mo_sysimg_load_gd_image() (+8 more)

### Community 23 - "Community 23"
Cohesion: 0.23
Nodes (13): mo_gcal_config_path(), mo_gcal_default_executives(), mo_gcal_extract_calendar_id(), mo_gcal_extract_embed_url(), mo_gcal_fetch_ics(), mo_gcal_get_executives(), mo_gcal_get_month_events(), mo_gcal_load_config() (+5 more)

### Community 24 - "Community 24"
Cohesion: 0.24
Nodes (11): closeModal(), getSortedSeqList(), hasBsModal(), hideFallbackModal(), openModal(), parseSeqInput(), selectedKeys(), showErr() (+3 more)

### Community 25 - "Community 25"
Cohesion: 0.13
Nodes (14): IF, `web_approval_comment_snapshot`, `web_approval_snapshot`, `web_comment_snapshot`, `web_holidays`, `web_odpr_history`, `web_role_permissions`, `web_telegram_config` (+6 more)

### Community 26 - "Community 26"
Cohesion: 0.23
Nodes (11): closeCheckoutModal(), fetchGps(), hasBootstrapModal(), haversine(), hideFallbackModal(), openCheckoutModal(), pad(), selectedMode() (+3 more)

### Community 27 - "Community 27"
Cohesion: 0.21
Nodes (7): moTkk2AddValidate(), moTkk2HideExtSuggest(), moTkk2RenderExtSuggest(), moTkk2SanitizeTabain(), moTkk2ThaiToArabicDigits(), moTkk2ToggleNoTabain(), moTkk2ToggleSrc()

### Community 28 - "Community 28"
Cohesion: 0.26
Nodes (10): buildMatrix(), applyFormat(), drawFinder(), setFunc(), formatBits(), gfMul(), renderSvg(), rsEncode() (+2 more)

### Community 29 - "Community 29"
Cohesion: 0.21
Nodes (4): MM_findObj(), MM_jumpMenu(), MM_jumpMenuGo(), MM_swapImage()

### Community 31 - "Community 31"
Cohesion: 0.44
Nodes (10): mo_tkk1_ref_lookup(), mo_tkk1_ref_lookup_by_id(), mo_tkk1_ref_popup_url(), mo_tkk1_ref_types(), mo_tkk1_refs_ensure_table(), mo_tkk1_refs_get(), mo_tkk1_refs_render(), mo_tkk1_refs_replace() (+2 more)

### Community 32 - "Community 32"
Cohesion: 0.18
Nodes (10): IF, `web_admin`, `web_groups`, `web_role_permissions`, `web_telegram_config`, `web_telegram_tokens`, `web_user`, `web_user_telegram` (+2 more)

### Community 33 - "Community 33"
Cohesion: 0.38
Nodes (9): adjustiFrame(), displayDatePicker(), drawDatePicker(), getButtonCode(), getDateString(), getFieldDate(), refreshDatePicker(), splitDateString() (+1 more)

### Community 34 - "Community 34"
Cohesion: 0.40
Nodes (7): mo_time_config_path(), mo_time_default_config(), mo_time_effective_receive_timestamp(), mo_time_load_config(), mo_time_save_config(), mo_time_save_signers(), mo_time_save_working_hours()

### Community 36 - "Community 36"
Cohesion: 0.33
Nodes (5): moTkk4SelectAllSchools(), moTkk4SelectGroup(), moTkk4ToggleDest(), moTkk4ToggleExtOther(), moTkk4UpdateCount()

### Community 38 - "Community 38"
Cohesion: 0.28
Nodes (3): getDetail(), needsDetail(), sync()

### Community 39 - "Community 39"
Cohesion: 0.28
Nodes (3): moTkk7SelectAll(), moTkk7SelectGroup(), moTkk7UpdateCount()

### Community 40 - "Community 40"
Cohesion: 0.39
Nodes (6): calcDays(), moCarCheckConflict(), moCarCount(), moCarGrp(), moCarToggleDriverOther(), moCarToTs()

### Community 41 - "Community 41"
Cohesion: 0.32
Nodes (3): mo_upd_create_local_backup(), mo_upd_extract_zip_to_root(), mo_upd_is_protected()

### Community 42 - "Community 42"
Cohesion: 0.48
Nodes (4): hideWarning(), recordActivity(), triggerLogout(), writeLastActivity()

### Community 46 - "Community 46"
Cohesion: 0.57
Nodes (6): moCalAddDays(), moCalEsc(), moCalToMins(), moCheckCalOverlap(), moSetCalTime(), moUpdateCalDur()

### Community 47 - "Community 47"
Cohesion: 0.38
Nodes (3): mo_cal_ensure_schema(), mo_cal_find_conflict(), mo_cal_to_mins()

### Community 51 - "Community 51"
Cohesion: 0.47
Nodes (5): adjacentText(), clean(), setup(), measure(), stop()

### Community 52 - "Community 52"
Cohesion: 0.60
Nodes (5): mo_schema_inspect(), mo_schema_upgrade_apply(), mo_schema_upgrade_expected_columns(), mo_schema_upgrade_expected_tables(), mo_schema_upgrade_widen_columns()

### Community 54 - "Community 54"
Cohesion: 0.53
Nodes (3): allowTgTags(), escHtml(), renderPreview()

### Community 65 - "Community 65"
Cohesion: 0.47
Nodes (3): doLookup(), esc(), showErr()

### Community 66 - "Community 66"
Cohesion: 0.47
Nodes (3): checkregis(), moTkk2SanitizeTabain(), moTkk2ThaiToArabicDigits()

### Community 68 - "Community 68"
Cohesion: 0.53
Nodes (4): mo_tkk6_calc_calendar_days(), mo_tkk6_calc_effective_days(), mo_tkk6_calc_working_days(), mo_tkk6_is_no_holiday_deduct()

### Community 73 - "Community 73"
Cohesion: 0.60
Nodes (3): moRecipAll(), moRecipCount(), moRecipGroup()

### Community 74 - "Community 74"
Cohesion: 0.70
Nodes (4): formatClientThaiDateTime(), loadStampImage(), moStampPdfFile(), renderStampPngBytes()

### Community 75 - "Community 75"
Cohesion: 0.70
Nodes (4): mo_xlsx_build_file(), mo_xlsx_clean_text(), mo_xlsx_col_letter(), mo_xlsx_download()

### Community 94 - "Community 94"
Cohesion: 0.60
Nodes (3): doLookup(), esc(), showErr()

### Community 102 - "Community 102"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdState()

### Community 103 - "Community 103"
Cohesion: 0.70
Nodes (4): checkregis(), moGetDetailText(), moPickCommand(), moSyncOdRestState()

### Community 113 - "Community 113"
Cohesion: 0.83
Nodes (3): moGcalAddRow(), moGcalReindex(), moGcalRemoveRow()

## Knowledge Gaps
- **610 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `mysql_query()` connect `Community 2` to `Community 0`, `Community 1`, `Community 4`, `Community 37`, `Community 5`, `Community 47`, `Community 20`, `Community 31`?**
  _High betweenness centrality (0.022) - this node is a cross-community bridge._
- **Are the 79 inferred relationships involving `mysql_query()` (e.g. with `mo_approval_backfill_snapshots()` and `mo_approval_backfill_user_snapshots()`) actually correct?**
  _`mysql_query()` has 79 INFERRED edges - model-reasoned connections that need verification._
- **Should `Community 0` be split into smaller, more focused modules?**
  _Cohesion score 0.05098910398815191 - nodes in this community are weakly interconnected._
- **Why does `Security` connect `Community 17` to `Community 0`, `Community 36`, `Community 40`, `Community 73`, `Community 49`, `Community 50`, `Community 24`, `Community 217`, `Community 218`, `Community 219`?**
  _High betweenness centrality (0.017) - this node is a cross-community bridge._
- **Are the 47 inferred relationships involving `mysql_fetch_assoc()` (e.g. with `mo_approval_backfill_snapshots()` and `mo_approval_backfill_user_snapshots()`) actually correct?**
  _`mysql_fetch_assoc()` has 47 INFERRED edges - model-reasoned connections that need verification._
- **Should `Community 1` be split into smaller, more focused modules?**
  _Cohesion score 0.06661991584852735 - nodes in this community are weakly interconnected._
- **Why does `mysql_real_escape_string()` connect `Community 5` to `Community 0`, `Community 1`, `Community 2`, `Community 4`, `Community 37`, `Community 12`, `Community 47`, `Community 20`, `Community 31`?**
  _High betweenness centrality (0.012) - this node is a cross-community bridge._