# คู่มือติดตั้ง E-Offices บน Ubuntu 26.04 + aaPanel

## 1. ขั้นตอนติดตั้งระบบเริ่มต้น (แบบ WordPress)
1. สร้างเว็บไซต์ใน aaPanel (PHP 8.x + MariaDB/MySQL) และอัปโหลดโฟลเดอร์ `e-offices` ขึ้นไปที่ `/www/wwwroot/ชื่อเว็บ/`
2. สร้าง **ฐานข้อมูลเปล่า** 1 ฐานใน aaPanel (เช่น `e_offices_2569`) พร้อม Username / Password
3. เปิดเว็บผ่านเบราว์เซอร์ ระบบจะพาไปหน้า `install.php` อัตโนมัติ
4. กรอกข้อมูลฐานข้อมูล, ข้อมูลหน่วยงาน และสร้างบัญชีผู้ดูแลระบบคนแรก แล้วกด **เริ่มติดตั้งระบบอัตโนมัติ**
5. หลังติดตั้งเสร็จ ระบบจะสร้างไฟล์ล็อก `includes/installed.lock` เพื่อปิดหน้าติดตั้งโดยอัตโนมัติ

## 2. การเพิ่มฐานข้อมูลสารบรรณแต่ละปี (2566, 2567, 2568, 2569)
1. สร้างฐานข้อมูลและ Import ไฟล์ SQL ของแต่ละปีใน aaPanel
2. เข้าสู่ระบบผู้ดูแล (Admin) → เมนู **จัดการปี / ฐานข้อมูล** (`?name=admin&file=manage_years`)
3. เพิ่มปี พ.ศ., ชื่อฐานข้อมูล และชื่อโฟลเดอร์ `data25XX` ของแต่ละปีได้เลย

## 3. การแยกโฟลเดอร์ `data25XX` ไปไว้ดิสก์อื่นหรือ NAS (เพื่อให้แบ็คอัพเว็บเร็วมาก)
ย้ายโฟลเดอร์ `data25XX` ไปไว้ที่พาร์ติชันอื่นหรือ NAS ที่ Mount ไว้ (เช่น `/mnt/nas_myoffice/`) แล้วสร้าง Symlink:

```bash
# ตัวอย่างการเชื่อม Symlink รายปี
ln -s /mnt/nas_myoffice/data2566 /www/wwwroot/ชื่อเว็บ/data2566
ln -s /mnt/nas_myoffice/data2567 /www/wwwroot/ชื่อเว็บ/data2567
ln -s /srv/myoffice_data/data2569 /www/wwwroot/ชื่อเว็บ/data2569

# ตั้งสิทธิ์ให้ตรงกับ PHP-FPM ของ aaPanel
chown -h www:www /www/wwwroot/ชื่อเว็บ/data25*
```

> **หมายเหตุสำหรับ NAS:** แนะนำให้ Mount ผ่าน NFS ใน `/etc/fstab` โดยใส่ option `_netdev,nofail` เพื่อไม่ให้เซิร์ฟเวอร์บูตค้างหาก NAS ปิดอยู่

## 4. การตั้งค่าความปลอดภัยใน Nginx (aaPanel)
เนื่องจาก Nginx ไม่อ่านไฟล์ `.htaccess` ให้เพิ่มกฎด้านล่างลงใน **Site Settings → Config** ของ aaPanel (**วางไว้ก่อน** บล็อก `location ~ [^/]\.php(/|$)`):

```nginx
# อนุญาตให้ Nginx อ่านไฟล์ผ่าน Symlink (กรณีแยก data25XX ไปดิสก์อื่น/NAS)
disable_symlinks off;

# บล็อกการเข้าถึงโฟลเดอร์ระบบและไฟล์คอนฟิก/ความลับโดยตรง (ทั้งหมด)
location ^~ /includes/     { deny all; return 403; }
location ^~ /app/          { deny all; return 403; }
location ^~ /audit_log/    { deny all; return 403; }
location ^~ /backups/      { deny all; return 403; }
location ^~ /install/      { deny all; return 403; }
location ^~ /graphify-out/ { deny all; return 403; }
location ~* /\.(git|agents|env|htaccess|htpasswd) { deny all; return 403; }

# บล็อกไฟล์สำรอง ฐานข้อมูล และ Log ทุกตำแหน่ง
location ~* \.(sql|bak|gz|tgz|tar|log|lock|filepart)$ {
    deny all;
    return 403;
}

# ห้ามรันไฟล์ PHP/สคริปต์ ในโฟลเดอร์อัปโหลด ลายเซ็น และไอคอนทั้งหมด (ต้องวางก่อนกฎ rewrite ด้านล่าง)
location ~* ^/(data[0-9a-zA-Z_-]*|images|laysen|tkk1|tkk2|tkk6|car|approval|tkknola|adminicon|usericon|userschicon|tkk1icon|tkk2icon|tkk5icon|tkk6icon|approvalicon|caricon|tkknolaicon)/.*\.(php\d?|phtml|pht|phar)$ {
    deny all;
    return 403;
}

# ส่งไฟล์แนบทุกปีและลายเซ็นทั้งหมดผ่าน download.php เพื่อตรวจสอบสิทธิ์การเข้าถึง (เทียบเท่า Apache .htaccess SEC-044)
location ~* ^/(data|data25[0-9]{2}|tkk1|tkk2|tkk6|car|approval|tkknola|laysen)/ {
    rewrite ^/(.*)$ /download.php last;
}
```

### คำแนะนำเพิ่มเติมด้านเซิร์ฟเวอร์ (aaPanel)
- **ปิดฟังก์ชันอันตรายของ PHP:** ไปที่ **App Store → PHP 8.x → Disabled functions** และเพิ่ม `exec`, `shell_exec`, `system`, `passthru`, `proc_open`, `popen` (ระบบ 1-Click GitHub Updater เป็น Pure PHP ไม่ใช้ `exec()` จึงทำงานได้ตามปกติ)
- **ลบไฟล์ชั่วคราวหลังใช้งาน:** หากไม่ได้ใช้งานแล้ว แนะนำให้ลบ `fix_typo_law.php` ออกจากเซิร์ฟเวอร์จริง
- **Cloudflare / SSL:** แนะนำเปิด Full (Strict) SSL และตั้ง Rate Limiting สำหรับหน้า Login (`?name=user&file=login`, `?name=admin&file=login`, `telegram_auth.php`)

