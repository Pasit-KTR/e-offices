-- อัปเดตคำว่า "กลุ่มกฏหมายและคดี" (ฎ ชฎาผิด เป็น ฏ ปฏัก) -> "กลุ่มกฎหมายและคดี" (ฎ ชฎา)
-- ใช้ได้กับทุกฐานข้อมูลรายปีของระบบ E-Offices (2564 - 2570+) โดยไม่กระทบข้อมูลอื่น
SET NAMES utf8mb4;

-- 1. ชื่อกลุ่มงานหลัก
UPDATE `web_working_category`
   SET `category_name` = REPLACE(`category_name`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `category_name` LIKE '%กลุ่มกฏหมายและคดี%';

-- 2. บันทึกข้อความ (tkk1, tkk1file, tkk1_comment)
UPDATE `web_tkk1`
   SET `kom`    = REPLACE(`kom`,    'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic`  = REPLACE(`topic`,  'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `num`    = REPLACE(`num`,    'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%' OR `num` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk1file`
   SET `name` = REPLACE(`name`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `name` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk1_comment`
   SET `detail`  = REPLACE(`detail`,  'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `comment` = REPLACE(`comment`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `detail` LIKE '%กลุ่มกฏหมายและคดี%' OR `comment` LIKE '%กลุ่มกฏหมายและคดี%';

-- 3. ทะเบียนรับ / หนังสือภายใน / ทะเบียนส่ง / หนังสือเวียน
UPDATE `web_tkk2`
   SET `topic`  = REPLACE(`topic`,  'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `school` = REPLACE(`school`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%' OR `school` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk3`
   SET `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk4`
   SET `topic`     = REPLACE(`topic`,     'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `group_ska` = REPLACE(`group_ska`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%' OR `group_ska` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk8`
   SET `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk9`
   SET `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%';

-- 4. คำสั่ง / เลขเกียรติบัตร / เลขเอกสาร / ประกาศ
UPDATE `web_kamsang`
   SET `kom`   = REPLACE(`kom`,   'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_number`
   SET `kom`   = REPLACE(`kom`,   'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_numbook`
   SET `kom`   = REPLACE(`kom`,   'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_publish`
   SET `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%';

-- 5. จองรถ / ใบลา / ไปราชการ / บุคลากร
UPDATE `web_car`
   SET `kom`   = REPLACE(`kom`,   'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_tkk6`
   SET `kom`   = REPLACE(`kom`,   'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี'),
       `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `kom` LIKE '%กลุ่มกฏหมายและคดี%' OR `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_approval`
   SET `topic` = REPLACE(`topic`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `topic` LIKE '%กลุ่มกฏหมายและคดี%';

UPDATE `web_user`
   SET `posit` = REPLACE(`posit`, 'กลุ่มกฏหมายและคดี', 'กลุ่มกฎหมายและคดี')
 WHERE `posit` LIKE '%กลุ่มกฏหมายและคดี%';
