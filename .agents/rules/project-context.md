---
trigger: always_on
---

# E-Offices Project Context & Rules (Auto-loaded on any machine)

## 1. Project Identity & Production Environment
- **Project:** E-Offices (ระบบสำนักงานอิเล็กทรอนิกส์ — Modernized PHP MVC + Legacy Hybrid)
- **GitHub Private Repo:** `Pasit-KTR/e-offices` (`https://github.com/Pasit-KTR/e-offices.git`, branch `main`)
- **Production Server:** Ubuntu 26.04.1 LTS x86_64 with **aaPanel** (Nginx + PHP 8.x + MariaDB/MySQL)
- **Development Workflow (Cloud / Anywhere):** พัฒนาและแก้ไขโค้ดผ่าน GitHub (`Pasit-KTR/e-offices`, branch `main`) ได้จากทุกเครื่อง (Antigravity Cloud / เครื่องใดก็ได้) โดยไม่ต้องรันเซิร์ฟเวอร์จำลองในเครื่อง ตรวจ syntax ด้วย `php -l` แล้ว deploy ขึ้น Production aaPanel (`e-office.sesaok.go.th`) ผ่าน 1-Click GitHub Updater (มี Local Rollback 5 รุ่นล่าสุด)
- **Versioning:** Stored in `VERSION` (read current value from `VERSION`). Releases are tagged (`v1.0`, `v1.0.1`, ...). Production updates/downgrades via 1-Click GitHub Updater (`?name=admin&file=system_update`).

## 2. Database Architecture (Core DB vs Yearly Saraban DBs)
- **Core System DB (`CORE_DB_NAME` / `AUTH_DB_NAME` in `includes/config.local.php`):**
  - Ultra-minimal **9 tables** created by WordPress-style `install.php` (`install/schema.sql` + `install/seed_essential.sql`):
    - Auth/Admin: `web_admin`, `web_groups`, `web_role_permissions`, `web_useronline`, `web_user`, `web_usersch`
    - Telegram: `web_telegram_config`, `web_telegram_tokens`, `web_user_telegram`
  - `mo_admin_auth_db()` → returns Core DB (`web_admin`, `web_groups`, `web_role_permissions`).
- **Yearly Saraban DBs (`includes/years_config.json` managed via `?name=admin&file=manage_years`):**
  - Each Buddhist year (`2565`–`2569`...) has its own DB (`db`, `db_user`, `db_pass`, `data_dir`, `external_path`, `readonly`, `color`).
  - `mo_user_auth_db()` → returns the **latest year DB (`MO_LATEST_YEAR`)** for staff (`web_user`) and school (`web_usersch`) authentication & `CheckUser`/`CheckUsersch`/`CheckLevelUser`/`CheckLevelUsersch`.
  - Both `includes/class.mysql.php` (mysqli) and `app/Core/Database.php` (PDO) MUST call `mo_year_creds_for_db($db)` so per-year aaPanel DB users/passwords work automatically.
- **Dual-use Compatibility with Legacy `myoffices`:**
  - `includes/schema_upgrader.in.php` + `install/upgrade_tables.sql` upgrade old `myoffices` DBs strictly **additive-only** (never drop/rename columns or tables) so old `myoffices` and new `e-offices` can share the exact same yearly DBs and `data` folders (via Linux Symlinks).
  - `includes/sql_importer.in.php` streams `.sql` / `.sql.gz` dumps with automatic `#1062 Duplicate entry` deduplication on `ALTER TABLE ... ADD PRIMARY KEY`.

## 3. Key Features & Conventions
- **WordPress-style Installer (`install.php`):** Auto-redirects from `index.php` if `includes/installed.lock` or `includes/config.local.php` is missing. Creates 9-table Core DB, first Super Admin (bcrypt), and **both Admin PIN tiers** (`includes/admin_pin.in.php`: Tier 1 `ADMIN_PIN_HASH`, Tier 2 `ADMIN_PIN_HASH_DB`).
- **1-Click GitHub Updater / Downgrader (`modules/admin/system_update.php`):** Pure PHP (`cURL` + `ZipArchive`, zero `exec()`). Supports updating from `main`, upgrading/downgrading to any GitHub Tag, and 1-click Local Rollback (`backups/update_backups/`, keeps 5 latest). Strictly preserves server-local files (`config.local.php`, `admin_pin.in.php`, `years_config.json`, `installed.lock`, `updater_config.json`, `audit_log/`, `backups/`, `data25*/`, user/school icons).
- **Monthly Universal Audit Log (`audit_log/YYMM.log`):** SIEM-ready JSON Lines with automatic `[REDACTED]` masking of passwords/PINs/tokens; downloadable by Admin via `download_audit_log.php` and viewable in `security_center.php`.
- **Automatic PDF Received Stamp:** `assets/vendor/pdf-lib/pdf-lib.min.js` + `assets/js/pdf-stamp.js` + `modules/tkk2/stamp_info.php` using `laysen/Received stamp.png` (offline/intranet-ready).
- **Dynamic Executive Google Calendars:** `includes/google_calendar.in.php` + `modules/admin/google_calendar.php` (`director`, `deputy`, `other`).
- **Zero-Image Priority/Status Badges:** `includes/years.in.php` output buffer automatically converts legacy `<img src="myoffice/(1|2|3|4|100).png">` into lightweight CSS badges (`ปกติ`, `ด่วน`, `ด่วนมาก`, `ด่วนที่สุด`, `✓ เสร็จสิ้น`).
- **Shared Graphify Knowledge Graph (`graphify-out/`):** `graphify-out/GRAPH_REPORT.md`, `graphify-out/graph.json`, `.graphifyignore`, และ `.agents/skills/graphify/` ถูกเก็บไว้ใน private repo เพื่อให้ AI บนทุกเครื่องใช้บริบทโครงสร้างโค้ดร่วมกันได้ทันที (และถูกข้ามอัตโนมัติใน `modules/admin/system_update.php` ไม่หลุดขึ้น Production):
  - เมื่อต้องสำรวจสถาปัตยกรรมหรือไล่ความสัมพันธ์ข้ามไฟล์ ให้อ่าน `graphify-out/GRAPH_REPORT.md` หรือคิวรี `graphify-out/graph.json` ผ่าน CLI (`graphify query`, `path`, `explain`, `def`, `callers`, `callees`, `outline`; ติดตั้งเร็วด้วย `uv tool install "graphifyy[sql]"`)
  - เมื่อแก้โครงสร้างไฟล์/ฟังก์ชันสำคัญก่อน release ให้อัปเดตกราฟแบบไม่ใช้ LLM ด้วย `GRAPHIFY_BACKEND=none graphify update . && GRAPHIFY_BACKEND=none graphify cluster-only . --no-viz --no-label` และห้าม commit `graphify-out/graph.html`, `.graphify_root`, `manifest.json` หรือไฟล์แคชใน `graphify-out/` (ถูกกันไว้ใน `.gitignore` แล้ว)

## 4. Coding & Security Rules (MUST FOLLOW)
- **Language:** Respond concisely in **Thai** unless asked otherwise.
- **Minimal Images / No Bootstrap Icons CSS:** Do NOT use `<i class="bi ...">` (Bootstrap Icons font is not installed). Use `mo_bi(...)` inline SVG helpers, emoji, or lightweight CSS badges. Keep image usage minimal.
- **Never commit secrets/local state:** `.gitignore` protects `includes/config.local.php`, `includes/admin_pin.in.php`, `includes/years_config.json`, `includes/installed.lock`, `includes/updater_config.json`, `audit_log/*.log`, `backups/`, `data25*/`.
- **PHP 8.x Compatibility:** Always check modified PHP files with `php -l` (or `-n -l`), use strict input escaping, and enforce `CheckAdmin` + `mo_require_admin_pin(1|2)` + CSRF tokens on Admin actions.
- **Release Workflow:** **ห้าม** bump `VERSION`, `git commit`, `git tag`, หรือ `git push` โดยอัตโนมัติหลังแก้โค้ด — ให้เก็บการแก้ไขไว้ใน working tree และทำ release/push **เฉพาะเมื่อผู้ใช้สั่ง ("อัพ" / "push" / "release") เท่านั้น** เมื่อผู้ใช้สั่งอัพแล้วให้ bump `VERSION`, commit, create annotated tag `vX.Y.Z`, and `git push origin main && git push origin vX.Y.Z` so the user can 1-click update on aaPanel. ใช้เลข 3 ตำแหน่งแบบหลักเดียวต่อตำแหน่ง (`X.Y.Z` โดย `Y, Z ∈ 0–9` เช่น `1.2.0` → `1.2.9` → `1.3.0`, ห้ามใช้เลข 2 หลักเช่น `1.1.10`).
