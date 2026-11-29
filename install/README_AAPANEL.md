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
เนื่องจาก Nginx ไม่อ่านไฟล์ `.htaccess` ให้เพิ่มกฎด้านล่างลงใน **Site Settings → Config** ของ aaPanel:

```nginx
# อนุญาตให้ Nginx อ่านไฟล์ผ่าน Symlink (กรณีแยก data25XX ไปดิสก์อื่น/NAS)
disable_symlinks off;

# บล็อกการเข้าถึงโฟลเดอร์ระบบและไฟล์สำคัญโดยตรง
location ~* ^/(app|audit_log|backups|install)/.*\.(sql|log|json|lock|php)$ {
    deny all;
    return 403;
}
location ~* ^/(app|audit_log|backups)/ {
    deny all;
    return 403;
}
location ~* ^/includes/(config\.local\.php|admin_pin\.in\.php|years_config\.json|installed\.lock|updater_config\.json|security_.*\.json) {
    deny all;
    return 403;
}

# ห้ามรันไฟล์ PHP ในโฟลเดอร์อัปโหลดทุกปี
location ~* ^/(data[0-9a-zA-Z_-]*|images/school_logo|adminicon|usericon|userschicon)/.*\.php$ {
    deny all;
    return 403;
}
```
