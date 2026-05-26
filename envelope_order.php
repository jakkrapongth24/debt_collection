<?php
ob_start(); // ★ สำคัญมาก

require_once('condb.php');
require_once('tcpdf/tcpdf.php');

$post_hn = $_POST['hn'] ?? '';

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

$thai_date_over = thaiDateFull($date_over); // วัน เดือน ปี
$day_month_th   = thaiDayMonth($date_over); // วันที่ + เดือน
$year_th        = thaiYear($date_over);     // ปี พ.ศ. (เลขไทย)




$money = number_format($row['money'], 2);   // 803.00
$money_th = thaiNumber($money);             // ๘๐๓.๐๐
$money_text   = bahtText($row['money']);
/* =====================*/
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

/* =====================
   ระยะขอบราชการ
===================== */
$pdf->SetMargins(30, 30, 20);
$pdf->SetAutoPageBreak(true, 15);

/* ==================================================
   หน้า 2 : ซองขาวยาว DL (110 x 220 mm)
================================================== */

// เพิ่มหน้าใหม่ (แนวนอน + ขนาด DL)
$pdf->AddPage('L', [220, 110]);

$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(false);

/* ฟอนต์ */
$pdf->SetFont('thsarabunnew', '', 14);
/* =====================
   ผู้ส่ง (มุมซ้ายบน)
===================== */
$pdf->Image('image/krut.png', 10, 12, 15, 15);
$pdf->SetXY(28, 10);
$pdf->MultiCell(90, 6,
"โรงพยาบาลบ้านแพง
339 หมู่ 2 ค.บ้านแพง
อ.บ้านแพง จ.นครพนม ๔๘๑๔๐",
0, 'L');

/* =====================
   ผู้ส่ง (มุมขวาบน)
===================== */
$pdf->Image('image/pt.png', 160, 10, 40, 23);

/* =====================
   ผู้รับ (กลางซอง)
===================== */
$pdf->SetFont('thsarabunnew', '', 18);
$pdf->SetXY(80, 45);
$pdf->MultiCell(120, 8,
$row['ptname'] . "
" . $row['address']. "
" . $row['address2']."
" . $row['hometel'],
0, 'L');

ob_end_clean(); // ★ สำคัญมาก
$pdf->Output('official_letter.pdf', 'I');
?>