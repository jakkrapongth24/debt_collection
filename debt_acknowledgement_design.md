# แผนออกแบบระบบเอกสารยอมรับสภาพหนี้และผ่อนชำระ

วันที่จัดทำ: 2026-05-25

## 1. เป้าหมายของงาน

ฝ่ายการเงินต้องการระบบสำหรับเก็บข้อมูลเอกสารยอมรับสภาพหนี้ของคนไข้ โดยต้องรองรับข้อมูลหลักดังนี้

- เอกสารการยอมรับสภาพหนี้
- วันที่ยอมรับสภาพหนี้
- จำนวนเงินที่ยอมรับสภาพหนี้
- วันที่จ่ายเงินและจำนวนเงินที่จ่าย
- คนไข้สามารถทยอยจ่ายได้หลายครั้งจนกว่าจะครบยอด

ระบบนี้ควรเป็นส่วนเสริมของระบบติดตามทวงหนี้เดิม โดยไม่แก้ข้อมูลต้นทางใน HOSxP โดยตรง แต่เก็บข้อมูลยอมรับสภาพหนี้และประวัติการรับชำระไว้ในฐานข้อมูล local ของระบบเอง

## 2. ภาพรวมระบบเดิมที่พบ

จากการตรวจไฟล์ในโปรเจกต์ พบว่าโครงสร้างระบบปัจจุบันเป็น PHP แบบแยกไฟล์หน้าใช้งาน และมีฐานข้อมูล 2 ส่วนหลัก

- ฐาน `hos` ผ่านตัวแปร `$condb` ใน `condb.php`
- ฐาน `db_the_system` ผ่านตัวแปร `$condbx` ใน `condb.php`

หน้าที่เกี่ยวข้องกับข้อมูลหนี้/การเงินในระบบเดิม ได้แก่

- `over_bills_all.php` รายการค้างชำระทั้งหมด
- `over_bills_hn.php` รายการค้างชำระราย HN
- `pay_bills.php` รายการชำระเงิน
- `monthly_payment_breakdown.php` รายงานแยกรายเดือน
- `dashboard.php` ภาพรวมรายงาน

ตาราง HOSxP ที่ระบบเดิมดึงมาใช้บ่อย ได้แก่

- `rcpt_print` ใช้ดูใบเสร็จ/ยอดบิล/สถานะใบเสร็จ
- `rcpt_arrear` ใช้ดูรายการค้างชำระและรายการรับเงินค้างชำระ
- `vn_stat` ใช้ดูยอด `paid_money`, `rcpt_money`, `remain_money`
- `ovst` ใช้ข้อมูล visit OPD
- `ipt` ใช้ข้อมูล admit/IPD
- `patient` ใช้ข้อมูลคนไข้
- `pttype` ใช้ข้อมูลสิทธิ

ในฐาน local `db_the_system` พบ table เดิม `person_confirm` สำหรับเก็บข้อมูลยืนยันตัวบุคคล/รูปภาพ ซึ่งเป็นแนวทางว่าข้อมูลเสริมของระบบนี้ควรเก็บใน `db_the_system`

## 3. แนวคิดการออกแบบ

ให้เพิ่ม module ใหม่ชื่อประมาณ "ยอมรับสภาพหนี้" โดยแยกข้อมูลเป็น 3 ระดับ

1. ข้อมูลสัญญา/เอกสารยอมรับสภาพหนี้ 1 รายการ
2. รายการบิลหรือ visit ที่นำมารวมในสัญญานั้น
3. รายการจ่ายเงินแต่ละครั้ง เพราะคนไข้ทยอยจ่ายได้

เหตุผลที่ต้องแยกเป็น 3 ตาราง เพราะสัญญาหนึ่งอาจรวมหลายบิล และการจ่ายหนึ่งสัญญาอาจมีหลายงวด ถ้าเก็บรวมในตารางเดียวจะคำนวณยอดคงเหลือและตรวจสอบย้อนหลังยาก

## 4. โครงสร้างฐานข้อมูลที่เสนอ

### 4.1 ตาราง `debt_acknowledgements`

เก็บหัวเอกสารยอมรับสภาพหนี้ 1 ฉบับต่อ 1 record

```sql
CREATE TABLE debt_acknowledgements (
  id INT NOT NULL AUTO_INCREMENT,
  document_no VARCHAR(50) NOT NULL,
  hn VARCHAR(9) NOT NULL,
  patient_name VARCHAR(255) NULL,
  citizen_id VARCHAR(13) NULL,
  acknowledged_date DATE NOT NULL,
  acknowledged_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  status ENUM('ACTIVE','PAID','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
  note TEXT NULL,
  document_file_path VARCHAR(255) NULL,
  created_by VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by VARCHAR(100) NULL,
  updated_at DATETIME NULL,
  cancelled_by VARCHAR(100) NULL,
  cancelled_at DATETIME NULL,
  cancel_reason TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_debt_ack_document_no (document_no),
  KEY idx_debt_ack_hn (hn),
  KEY idx_debt_ack_date (acknowledged_date),
  KEY idx_debt_ack_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4.2 ตาราง `debt_acknowledgement_items`

เก็บรายการบิล/visit ที่ถูกผูกกับเอกสารยอมรับสภาพหนี้

```sql
CREATE TABLE debt_acknowledgement_items (
  id INT NOT NULL AUTO_INCREMENT,
  acknowledgement_id INT NOT NULL,
  finance_number VARCHAR(50) NULL,
  vn VARCHAR(20) NULL,
  an VARCHAR(20) NULL,
  hn VARCHAR(9) NOT NULL,
  patient_type ENUM('OPD','IPD') NULL,
  bill_date DATE NULL,
  original_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  accepted_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_debt_ack_item_ack (acknowledgement_id),
  KEY idx_debt_ack_item_hn (hn),
  KEY idx_debt_ack_item_vn (vn),
  KEY idx_debt_ack_item_finance (finance_number),
  CONSTRAINT fk_debt_ack_item_ack
    FOREIGN KEY (acknowledgement_id)
    REFERENCES debt_acknowledgements(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 4.3 ตาราง `debt_acknowledgement_payments`

เก็บรายการรับชำระแต่ละครั้ง

```sql
CREATE TABLE debt_acknowledgement_payments (
  id INT NOT NULL AUTO_INCREMENT,
  acknowledgement_id INT NOT NULL,
  payment_date DATE NOT NULL,
  payment_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  receipt_no VARCHAR(100) NULL,
  payment_method VARCHAR(50) NULL,
  note TEXT NULL,
  created_by VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cancelled_by VARCHAR(100) NULL,
  cancelled_at DATETIME NULL,
  cancel_reason TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_debt_ack_payment_ack (acknowledgement_id),
  KEY idx_debt_ack_payment_date (payment_date),
  CONSTRAINT fk_debt_ack_payment_ack
    FOREIGN KEY (acknowledgement_id)
    REFERENCES debt_acknowledgements(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## 5. กฎการคำนวณยอด

ยอดที่ต้องแสดงในระบบควรคำนวณจากข้อมูลจริงทุกครั้ง ไม่ควรกรอกมือซ้ำ

```text
ยอดยอมรับสภาพหนี้ = debt_acknowledgements.acknowledged_amount
ยอดจ่ายแล้ว = SUM(debt_acknowledgement_payments.payment_amount เฉพาะรายการที่ยังไม่ถูกยกเลิก)
ยอดคงเหลือ = ยอดยอมรับสภาพหนี้ - ยอดจ่ายแล้ว
```

สถานะเอกสาร

- `ACTIVE` ยังมียอดคงเหลือ หรือยังอยู่ระหว่างทยอยจ่าย
- `PAID` จ่ายครบแล้ว
- `CANCELLED` ยกเลิกเอกสาร

เมื่อบันทึกรายการจ่ายเงินใหม่ ให้ตรวจสอบว่า

- จำนวนเงินต้องมากกว่า 0
- วันที่จ่ายเงินต้องไม่ว่าง
- ยอดรวมจ่ายแล้วต้องไม่เกินยอดยอมรับสภาพหนี้
- ถ้าจ่ายครบ ให้เปลี่ยนสถานะเอกสารเป็น `PAID`
- ถ้ายังไม่ครบ ให้สถานะเป็น `ACTIVE`

## 6. หน้าจอที่ควรเพิ่ม

### 6.1 `debt_acknowledgement_list.php`

หน้ารายการเอกสารยอมรับสภาพหนี้

ควรมีข้อมูลแสดง

- เลขที่เอกสาร
- HN
- ชื่อคนไข้
- วันที่ยอมรับสภาพหนี้
- ยอดยอมรับ
- ยอดจ่ายแล้ว
- ยอดคงเหลือ
- สถานะ
- ปุ่มดูรายละเอียด/รับชำระ/พิมพ์เอกสาร

ตัวกรองที่ควรมี

- วันที่ยอมรับสภาพหนี้
- HN
- สถานะ `ACTIVE`, `PAID`, `CANCELLED`
- เลขที่เอกสาร

### 6.2 `debt_acknowledgement_form.php`

หน้าสร้าง/แก้ไขเอกสารยอมรับสภาพหนี้

ควรทำงานได้ 2 วิธี

- เปิดจากหน้าค้างชำระ แล้วส่งค่า `hn`, `vn`, `finance_number` มาเริ่มต้น
- ค้นหา HN แล้วเลือกบิลค้างชำระที่ต้องการรวมในเอกสาร

ข้อมูลที่ต้องกรอก

- HN
- ชื่อคนไข้
- วันที่ยอมรับสภาพหนี้
- จำนวนเงินที่ยอมรับ
- รายการบิลที่ผูกกับเอกสาร
- หมายเหตุ
- แนบไฟล์เอกสารสแกนหรือไฟล์ PDF ถ้าต้องการเก็บเอกสารจริงในระบบ

### 6.3 `debt_acknowledgement_view.php`

หน้ารายละเอียดเอกสาร

ควรแสดง

- ข้อมูลหัวเอกสาร
- รายการบิลที่อยู่ในเอกสาร
- ตารางประวัติการจ่ายเงิน
- สรุปยอดจ่ายแล้วและยอดคงเหลือ
- ปุ่มเพิ่มรายการจ่ายเงิน
- ปุ่มยกเลิกรายการจ่ายเงิน
- ปุ่มยกเลิกเอกสาร

### 6.4 `debt_acknowledgement_payment.php`

หน้าเพิ่มรายการจ่ายเงิน

ข้อมูลที่ต้องกรอก

- วันที่จ่ายเงิน
- จำนวนเงินที่จ่าย
- เลขที่ใบเสร็จ ถ้ามี
- วิธีชำระเงิน
- หมายเหตุ

ควร validate ก่อนบันทึกว่าเงินที่รับเพิ่มไม่ทำให้ยอดจ่ายรวมเกินยอดยอมรับสภาพหนี้

### 6.5 `debt_acknowledgement_report.php`

รายงานสำหรับการเงิน

รายงานที่ควรมี

- เอกสารที่ยังค้างชำระ
- เอกสารที่จ่ายครบแล้ว
- รายการรับชำระตามช่วงวันที่
- สรุปยอดยอมรับสภาพหนี้/ยอดรับชำระ/ยอดคงเหลือ
- export Excel หรือ CSV ถ้าฝ่ายการเงินต้องนำไปใช้ต่อ

## 7. จุดที่ควรเชื่อมกับระบบเดิม

### 7.1 หน้า `over_bills_all.php`

เพิ่มปุ่มในแต่ละแถว เช่น "ทำเอกสารยอมรับหนี้" เพื่อส่งข้อมูลไปหน้า `debt_acknowledgement_form.php`

ค่าที่ควรส่ง

- `hn`
- `vn` หรือ `an`
- `finance_number`
- `money`
- `money_date`
- `type_patient`

### 7.2 หน้า `over_bills_hn.php`

เหมาะสำหรับกรณีการเงินค้นหา HN แล้วเลือกหลายบิลของคนไข้คนเดียว เพื่อรวมเป็นเอกสารยอมรับสภาพหนี้ฉบับเดียว

### 7.3 หน้า `pay_bills.php`

สามารถเพิ่ม link ไปดูว่า payment นี้เกี่ยวกับเอกสารยอมรับสภาพหนี้ใดหรือไม่ แต่ไม่ควรเอาข้อมูลจาก `pay_bills.php` ไปตัดยอดอัตโนมัติทันทีจนกว่าจะตกลง business rule กับฝ่ายการเงิน เพราะการรับชำระใน HOSxP กับการบันทึกผ่อนชำระใน module นี้อาจมี timing และเงื่อนไขต่างกัน

### 7.4 เมนู `sidebar.php`

เพิ่มเมนูใหม่ภายใต้หมวดค้างชำระหรือหมวดเอกสาร

ตัวอย่างเมนู

- ยอมรับสภาพหนี้
- รับชำระหนี้ตามเอกสาร
- รายงานยอมรับสภาพหนี้

## 8. Business rule ที่ควรถามฝ่ายการเงินเพิ่ม

ก่อนเริ่มเขียนระบบจริง ควรถามและสรุปให้ชัดเจนเรื่องต่อไปนี้

- เลขที่เอกสารให้ระบบสร้างเองหรือเจ้าหน้าที่กรอกเอง
- เอกสารหนึ่งฉบับรวมหลาย visit ได้หรือไม่
- เอกสารหนึ่งฉบับรวมทั้ง OPD และ IPD ได้หรือไม่
- จำนวนเงินที่ยอมรับสภาพหนี้ต้องเท่ากับยอดค้างจริงเสมอหรือแก้ไขได้
- ต้องแนบไฟล์สแกนเอกสารจริงหรือไม่
- ต้องพิมพ์แบบฟอร์มยอมรับสภาพหนี้จากระบบหรือเก็บเฉพาะข้อมูล
- ถ้าคนไข้จ่ายที่ HOSxP แล้ว ต้องให้ระบบนี้ดึงมาตัดยอดอัตโนมัติหรือให้เจ้าหน้าที่บันทึกเอง
- กรณีจ่ายเกิน จ่ายผิด ยกเลิกใบเสร็จ ต้องจัดการอย่างไร
- ต้องมีสิทธิ์ผู้ใช้แยกสำหรับสร้าง/รับชำระ/ยกเลิกหรือไม่

## 9. ลำดับงานที่แนะนำ

### Phase 1: โครงสร้างข้อมูลและหน้าหลัก

- สร้างตาราง `debt_acknowledgements`
- สร้างตาราง `debt_acknowledgement_items`
- สร้างตาราง `debt_acknowledgement_payments`
- เพิ่มหน้า list เอกสาร
- เพิ่มหน้าสร้างเอกสาร
- เพิ่มหน้ารายละเอียดเอกสาร
- เพิ่มหน้าเพิ่ม payment
- เพิ่มเมนูใน `sidebar.php`

### Phase 2: เชื่อมกับรายการค้างชำระเดิม

- เพิ่มปุ่มสร้างเอกสารจาก `over_bills_all.php`
- เพิ่มปุ่มสร้างเอกสารจาก `over_bills_hn.php`
- รองรับการเลือกหลายบิลของ HN เดียวกัน
- บันทึกความสัมพันธ์ระหว่างเอกสารกับบิลใน `debt_acknowledgement_items`

### Phase 3: รายงานและเอกสาร

- ทำรายงานเอกสารค้างชำระ
- ทำรายงานรับชำระตามช่วงวันที่
- เพิ่ม export Excel/CSV
- เพิ่มพิมพ์ PDF เอกสารยอมรับสภาพหนี้ ถ้าฝ่ายการเงินต้องการ
- เพิ่มแนบไฟล์เอกสารสแกน ถ้าต้องเก็บเอกสารจริง

### Phase 4: ตรวจสอบความถูกต้องและสิทธิ์

- เพิ่ม validation ยอดจ่ายไม่เกินยอดยอมรับ
- เพิ่ม audit log หรืออย่างน้อยเก็บ `created_by`, `updated_by`, `cancelled_by`
- จำกัดสิทธิ์การยกเลิกเอกสารและยกเลิก payment
- ทดสอบกรณีจ่ายบางส่วน จ่ายครบ ยกเลิก payment และยกเลิกเอกสาร

## 10. Checklist งาน

### ทำแล้ว

- ตรวจโครงสร้างโปรเจกต์ปัจจุบัน
- ตรวจไฟล์ `condb.php` เพื่อดูฐานข้อมูลที่ระบบเชื่อมต่อ
- ตรวจไฟล์ `over_bills_all.php` ซึ่งเป็นหน้ารายการค้างชำระหลัก
- ตรวจไฟล์ `pay_bills.php` ซึ่งเป็นหน้ารายการรับชำระ
- ตรวจไฟล์ `monthly_payment_breakdown.php` และ `dashboard.php` เพื่อดู query รายงาน
- ตรวจไฟล์ `sidebar.php` เพื่อดูตำแหน่งที่ควรเพิ่มเมนู
- ตรวจไฟล์ `db/person_confirm.sql` เพื่อดูรูปแบบ table ในฐาน local
- ออกแบบโครงสร้าง table ใหม่ 3 ตาราง
- ออกแบบ flow หน้าจอและรายงานที่ควรเพิ่ม
- จัดทำเอกสารแผนงานไฟล์นี้

### ยังต้องทำ

- ยืนยัน business rule กับฝ่ายการเงิน
- สร้างไฟล์ SQL migration สำหรับตารางใหม่
- สร้างหน้า `debt_acknowledgement_list.php`
- สร้างหน้า `debt_acknowledgement_form.php`
- สร้างหน้า `debt_acknowledgement_view.php`
- สร้างหน้า `debt_acknowledgement_payment.php`
- สร้างหน้า `debt_acknowledgement_report.php`
- เพิ่มเมนูใน `sidebar.php`
- เพิ่มปุ่มสร้างเอกสารจาก `over_bills_all.php`
- เพิ่มปุ่มสร้างเอกสารจาก `over_bills_hn.php`
- เพิ่ม validation การรับชำระ
- เพิ่มระบบยกเลิกเอกสารและยกเลิกรายการจ่าย
- ทดสอบกับข้อมูล OPD/IPD จริง
- ทดสอบการคำนวณยอดคงเหลือทุกกรณี

## 11. หมายเหตุด้านเทคนิค

- ควรใช้ฐาน `db_the_system` สำหรับข้อมูล module ใหม่นี้ เพราะเป็นข้อมูลเฉพาะระบบติดตามทวงหนี้ ไม่ใช่ข้อมูลต้นทางของ HOSxP
- ควรผูกข้อมูลกลับไป HOSxP ด้วย `hn`, `vn/an`, `finance_number` แทนการ copy ข้อมูล HOSxP จำนวนมาก
- ควรใช้ `DECIMAL(12,2)` สำหรับจำนวนเงิน หลีกเลี่ยง `FLOAT`
- ควรใช้ transaction ตอนบันทึกเอกสารพร้อมรายการบิล เพื่อป้องกันข้อมูลหัวเอกสารกับรายการย่อยไม่ตรงกัน
- ในอนาคตควรแยกไฟล์ helper สำหรับคำนวณยอดจ่ายแล้ว/ยอดคงเหลือ เพื่อให้ list, view และ report ใช้ logic เดียวกัน

## 12. สถานะการดำเนินงานล่าสุด

อัปเดตวันที่: 2026-05-25

### ทำเพิ่มแล้ว

- สร้างไฟล์ SQL migration: `db/debt_acknowledgements.sql`
- สร้างตารางจริงในฐาน `db_the_system` แล้ว ได้แก่
  - `debt_acknowledgements`
  - `debt_acknowledgement_items`
  - `debt_acknowledgement_payments`
- สร้าง helper กลาง: `debt_acknowledgement_lib.php`
- สร้างหน้ารายการเอกสาร: `debt_acknowledgement_list.php`
- สร้างหน้าสร้างเอกสาร: `debt_acknowledgement_form.php`
- สร้างหน้ารายละเอียดเอกสาร: `debt_acknowledgement_view.php`
- สร้างหน้ารับชำระเงิน: `debt_acknowledgement_payment.php`
- สร้างหน้ารายงาน: `debt_acknowledgement_report.php`
- เพิ่มเมนู "ยอมรับสภาพหนี้" ใน `sidebar.php`
- เพิ่มปุ่ม `ACK` ใน `over_bills_all.php` เพื่อส่ง HN/VN/ยอดเงินไปสร้างเอกสาร
- เพิ่มปุ่ม `ACK` ใน `over_bills_hn.php` เพื่อส่ง HN/VN/ยอดเงินไปสร้างเอกสาร
- เพิ่มการอัปโหลดเอกสารที่คนไข้เซ็นรับทราบ รองรับ PDF, JPG, JPEG, PNG ขนาดไม่เกิน 10 MB
- เพิ่มการแสดงไฟล์หลักฐานในหน้ารายการและหน้ารายละเอียดเอกสาร
- เพิ่มการอัปโหลด/เปลี่ยนไฟล์หลักฐานภายหลังในหน้ารายละเอียดเอกสาร
- ปรับ UX/UI ของ module ยอมรับสภาพหนี้ให้ดูง่ายขึ้น โดยเพิ่ม stylesheet `css/debt_acknowledgement.css`
- ปรับหน้าสร้างเอกสารให้แบ่งส่วนชัดเจน: ค้นหา HN, ข้อมูลเอกสาร, แนบไฟล์หลักฐาน, รายการค้างชำระ และสรุปยอดที่เลือก
- ปรับหน้ารายการ/รายละเอียด/รับชำระ/รายงาน ให้ใช้โทน UI เดียวกันกับหน้าใหม่
- ปรับหน้า `debt_acknowledgement_view.php` เพิ่มเติมให้ layout ไม่ไหลชนกัน โดยจัดหัวเอกสาร, สรุปยอด, ข้อมูลเอกสาร, หลักฐาน, ตาราง และส่วนยกเลิกเป็น panel แยกชัดเจน
- ปรับหน้า `debt_acknowledgement_list.php` ให้ใช้งานง่ายขึ้น โดยเพิ่ม summary cards, filter grid, badge หลักฐาน, link เลขที่เอกสาร และปรับ DataTables เป็นภาษาไทย/อ่านง่าย
- ปรับหน้า `debt_acknowledgement_payment.php` ให้เป็นหน้ารับชำระที่ใช้งานง่ายขึ้น โดยเพิ่ม summary cards, ปุ่มเติมยอดคงเหลือ, form layout ใหม่ และกล่องช่วยตรวจสอบก่อนบันทึก
- ตรวจ syntax ด้วย `php -l` แล้วผ่านสำหรับไฟล์ใหม่และไฟล์ที่แก้ไข

### ยังควรทำต่อ

- ทดสอบ flow กับข้อมูลจริงโดยเจ้าหน้าที่การเงิน
- ยืนยันว่าเลขที่เอกสารรูปแบบ `ACKYYYYMMDD-###` ใช้ได้จริงหรือฝ่ายการเงินต้องการรูปแบบอื่น
- ยืนยันว่าต้องบังคับแนบไฟล์เอกสารทุกครั้งตอนสร้างเอกสารหรืออนุญาตให้อัปโหลดภายหลังได้
- ยืนยันว่าต้องพิมพ์ PDF แบบฟอร์มจากระบบเพิ่มเติมหรือไม่
- เพิ่มสิทธิ์ผู้ใช้แบบละเอียด ถ้าต้องแยกคนสร้างเอกสาร คนรับชำระ และคนยกเลิก
- เพิ่ม export Excel/CSV ในหน้ารายงาน ถ้าฝ่ายการเงินต้องการนำข้อมูลออก
