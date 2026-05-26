<?php
ob_start(); // ★ สำคัญมาก

require_once('condb.php');
require_once('tcpdf/tcpdf.php');

$post_hn = $_POST['hn'] ?? '';
$post_money = $_POST['money'] ?? '';
$post_date_noney = $_POST['date_noney'] ?? '';

$sql = "
		select  
        p.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart) as address,
		concat('ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address2,
		p.hometel,
		p.informtel
		
    	from patient p 
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')  
                
    	where p.hn = $post_hn
";
$result = mysqli_query($condb, $sql) or die ("Error in query: $sql" . mysqli_error());
$row = mysqli_fetch_array($result);
extract($row);	 

function bahtText($number)
{
    $number = str_replace(",", "", $number);
    $number = explode(".", $number);

    $txtnum1 = [
        "ศูนย์", "หนึ่ง", "สอง", "สาม", "สี่",
        "ห้า", "หก", "เจ็ด", "แปด", "เก้า"
    ];
    $txtnum2 = [
        "", "สิบ", "ร้อย", "พัน", "หมื่น", "แสน", "ล้าน"
    ];

    $result = "";
    $len = strlen($number[0]);

    for ($i = 0; $i < $len; $i++) {
        $n = $number[0][$i];
        if ($n != 0) {
            if ($i == ($len - 1) && $n == 1) {
                $result .= "เอ็ด";
            } elseif ($i == ($len - 2) && $n == 2) {
                $result .= "ยี่";
            } elseif ($i == ($len - 2) && $n == 1) {
                $result .= "";
            } else {
                $result .= $txtnum1[$n];
            }
            $result .= $txtnum2[$len - $i - 1];
        }
    }

    $result .= "บาท";

    // สตางค์
    if (isset($number[1]) && $number[1] != "00") {
        $satang = substr($number[1], 0, 2);
        $len = strlen($satang);
        for ($i = 0; $i < $len; $i++) {
            $n = $satang[$i];
            if ($n != 0) {
                if ($i == ($len - 1) && $n == 1) {
                    $result .= "เอ็ด";
                } elseif ($i == ($len - 2) && $n == 2) {
                    $result .= "ยี่";
                } elseif ($i == ($len - 2) && $n == 1) {
                    $result .= "";
                } else {
                    $result .= $txtnum1[$n];
                }
                $result .= $txtnum2[$len - $i - 1];
            }
        }
        $result .= "สตางค์";
    } else {
        $result .= "ถ้วน";
    }

    return $result;
}


function thaiNumber($number)
{
    $arabic = ['0','1','2','3','4','5','6','7','8','9'];
    $thai   = ['๐','๑','๒','๓','๔','๕','๖','๗','๘','๙'];

    return str_replace($arabic, $thai, $number);
}
function thaiDateFull($date)
{
    $months = [
        "", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน",
        "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม",
        "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"
    ];

    $d = thaiNumber(date('j', strtotime($date)));
    $m = $months[date('n', strtotime($date))];
    $y = thaiNumber(date('Y', strtotime($date)) + 543);

    return $d . " " . $m . " " . $y;
}

//วันที่ + เดือน (ไม่เอาปี)
function thaiDayMonth($date)
{
    $months = [
        "", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน",
        "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม",
        "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"
    ];

    $day   = thaiNumber(date('j', strtotime($date)));
    $month = $months[date('n', strtotime($date))];

    return $day . " " . $month;
}
//ฟังก์ชัน ปี พ.ศ. (เอาเฉพาะเลขปี)
function thaiYear($date)
{
    return thaiNumber(date('Y', strtotime($date)) + 543);
}

$today = date('Y-m-d');
$thai_today = thaiDateFull($today);        // ๒๕ ธันวาคม ๒๕๖๘

$date_over = $row['date_over_money'];

$thai_date_over = thaiDateFull($post_date_noney); // วัน เดือน ปี
$day_month_th   = thaiDayMonth($post_date_noney); // วันที่ + เดือน
$year_th        = thaiYear($post_date_noney);     // ปี พ.ศ. (เลขไทย)

$money = number_format($post_money, 2);   // 803.00
$money_th = thaiNumber($money);             // ๘๐๓.๐๐
$money_text   = bahtText($post_money);

/* =====================*/
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

/* =====================
   ระยะขอบราชการ
===================== */
$pdf->SetMargins(30, 30, 20);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();

/* =====================
   ฟอนต์
===================== */
$pdf->SetFont('thsarabunnew', '', 16);

/* =====================
   ตราครุฑ
===================== */
$pdf->Image('image/krut.png', 95, 12, 27, 30);

/* =====================
   เลขที่ / หน่วยงาน
===================== */

$pdf->SetXY(30, 35);
$pdf->MultiCell(70, 6, "ที่ นพ ๐๐๓๓.๓๐๑/", 0, 'L');

$pdf->SetXY(130, 35);
$pdf->MultiCell(65, 6,
"โรงพยาบาลศรีสงคราม
ถ.ศรีสงคราม – ท่าดอกแก้ว
อ.ศรีสงคราม จ.นครพนม ๔๘๑๕๐", 0, 'L');

/* =====================
   วันที่
===================== */
$pdf->SetXY(60, 60);
$pdf->Cell(0, 6, " " . $thai_today, 0, 1, 'C');


/* =====================
   เรื่อง / เรียน / สิ่งที่ส่งมาด้วย
===================== */
$pdf->Ln(3);
$pdf->MultiCell(0, 6, "เรื่อง  ขอแจ้งยอดเงินค้างชำระค่ารักษาพยาบาล", 0, 'L');
$pdf->MultiCell(0, 6, "เรียน  " . $row['ptname'], 0, 'L');
$pdf->MultiCell(0, 6, "สิ่งที่ส่งมาด้วย  รายการใบสั่งยา จำนวน ๑ ฉบับ", 0, 'L');

/* =====================
   HTML เนื้อหนังสือ
===================== */
$pdf->Ln(3);
$html = <<<HTML
<style>
p {
    text-align: justify;
    line-height: 1.4;
}
.indent {
    text-indent: 40px;
}
</style>

<p class="indent">
ตามที่ท่านได้เข้ารับบริการการรักษาพยาบาล ที่โรงพยาบาลศรีสงคราม วันที่ $day_month_th $year_th ซึ่งมีค่าบริการการรักษาพยาบาลรวมเป็นเงินจำนวน {$money_th} บาท ($money_text) โรงพยาบาลศรีสงครามตรวจสอบข้อมูลแล้วพบว่า ท่านยังเป็นหนี้ค้างชำระค่ารักษาพยาบาลในระบบบัญชีของ
โรงพยาบาลศรีสงคราม 
<br />
ดังนั้น จึงขอความกรุณาท่านโปรดตรวจสอบข้อมูลรายการใบสั่งยาที่แนบมาและติดต่อชำระค่ารักษาพยาบาลตามจำนวนที่ค้างชำระ ที่ “ห้องชำระเงิน” ชั้น ๑ ตึกผู้ป่วยนอกและอุบัติเหตุ-ฉุกเฉิน โรงพยาบาล
ศรีสงครามในวันและเวลาราชการ โดยให้ท่านนำหนังสือฉบับนี้ยื่นต่อเจ้าหน้าที่ห้องชำระเงินด้วย กรณีที่ท่านไม่
ไม่สามารถมาชำระเงินได้ด้วยตัวเอง สามารถติดต่อสอบถามเจ้าหน้าที่ห้องชำระเงิน ได้ที่เบอร์  ๐๔๒-๕๙๙๒๓๐ ต่อ ๑๗๓ ในวันและเวลาราชการ หากท่านได้ชำระค่ารักษาพยาบาลเรียบร้อยแล้วโรงพยาบาลศรีสงครามขอ
ขอบคุณและต้องขออภัยท่านมา ณ โอกาสนี้ด้วย
</p>
HTML;

/* =====================
   พิมพ์ HTML
===================== */
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Ln(3);
$pdf->Cell(128, 6, "จึงเรียนมาเพื่อโปรดพิจารณาดำเนินการชำระค่ารักษาพยาบาลภายใน ๑๕ วัน", 0, 1, 'R');


$pdf->Ln(5);
$pdf->Cell(100, 6, "ขอแสดงความนับถือ", 0, 1, 'R');

$pdf->Ln(10);
$pdf->Image('image/pa.png', 98, 200, 40);

$pdf->Ln(9);
$pdf->Cell(100, 6, "(นายวรกาล ธิปกะ)", 0, 1, 'R');
$pdf->Cell(112, 6, "ผู้อำนวยการโรงพยาบาลศรีสงคราม", 0, 1, 'R');

/* =====================
   ข้อมูลติดต่อ
===================== */
$pdf->SetY(-40);
$pdf->MultiCell(0, 6,
"กลุ่มงานสุขภาพดิจิทัล
โทร. ๐-๔๒๕๙-๙๒๓๐ ต่อ ๑๐๙
โทรสาร ๐-๔๒๕๙-๙๒๓๐ ต่อ ๑๒๓",
0, 'L');

ob_end_clean(); // ★ สำคัญมาก
$pdf->Output('official_letter.pdf', 'I');
?>