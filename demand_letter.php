<?php
ob_start(); // ★ สำคัญมาก

require_once('condb.php');
require_once('tcpdf/tcpdf.php');

$get_vn = $_GET['get_vn'] ?? '';

$sql = "
		select 
		finance_number
		,vn
		,hn
		,ptname
		,concat(DATE_FORMAT(DATE_ADD(money_date, INTERVAL 543 YEAR),'%d-%m-%Y'),' / ',TIME_FORMAT(money_time,'%H:%i')) as money_date_time_th
		,DATE_FORMAT(DATE_ADD(money_date, INTERVAL 543 YEAR),'%d-%m-%Y') as money_date_th
		,TIME_FORMAT(money_time,'%H:%i') as money_time_th 
		,money_time
		,vsttime
		,pttype_name
		,money
		,money_date
		,address
		,if(hometel is null or hometel = '',informtel,hometel) as pt_tel
		,hometel
		,informtel
		,date_over_money
		,DATE_FORMAT(DATE_ADD(date_over_money, INTERVAL 543 YEAR),'%d-%m-%Y') as date_over_money_th
		,money_cashier
		,if(LENGTH(vn) > 9, 'OPD', 'IPD') AS type_patient
		,typecode

		from (
		select  r.finance_number,
        o.vn,
        p.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,'1' as typecode
		
    	from rcpt_print r
    	LEFT JOIN patient p on p.hn = r.hn
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')  
    	INNER JOIN ovst o on o.vn = r.vn
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.user
    	INNER JOIN (select vn, MAX(finance_number) as last_fin 
                	from rcpt_print 
                	GROUP BY vn 
                	HAVING COUNT(DISTINCT finance_number) > 1) x on r.vn = x.vn and r.finance_number = x.last_fin
                
    	where o.vn = $get_vn
		and (r.status is null or r.status <> 'ABORT')


union
 #ผู้ป่วยใน IPD---------------------------------------------------------------------------------------
		select  
		r.finance_number,
        o.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.dchdate,
        o.dchtime,
        t.name as pttype_name,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.dchdate as date_over_money
		,d.name as money_cashier
		,'2' as typecode

    	from rcpt_print r
    	LEFT JOIN patient p on p.hn = r.hn
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')  
      	INNER JOIN ipt o on o.an=r.vn 
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.user
    	INNER JOIN (select vn, MAX(finance_number) as last_fin 
                	from rcpt_print 
                	GROUP BY vn 
                	HAVING COUNT(DISTINCT finance_number) > 1) x on r.vn = x.vn and r.finance_number = x.last_fin
                
    	where o.an = $get_vn
		#and r.rcpno is null		
		
#-------------------------------------------------------------------	
union 
 
    	select 
        r.finance_number,
        o.vn,
        p.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        r.amount as money,
        r.receive_money_date as money_date,		
		r.arrear_time as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,'3' as typecode
		
    	from rcpt_arrear r
    	LEFT JOIN ovst o on o.vn = r.vn
    	LEFT JOIN patient p on p.hn = r.hn
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000') 
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.staff
		
		where o.vn = $get_vn

 union

		select
        r.finance_number,
        o.vn,
        p.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        v.paid_money as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,'4' as typecode

		from vn_stat v  
		left join ovst o on o.vn=v.vn  
		left join patient p on p.hn=v.hn  
		left join pttype t on t.pttype=v.pttype  
		left join thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		left join thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		left join thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')
		left join rcpt_print r on r.vn=v.vn
		left join opduser d on d.loginname=r.user

		where o.vn = $get_vn
		and (v.paid_money>0 and v.rcpt_money=0 and v.remain_money=0)  


		) as cc

		ORDER BY date_over_money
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
$pdf->MultiCell(70, 6, "ที่ นพ ๐๐๓๓.๑๐๔/", 0, 'L');

$pdf->SetXY(130, 35);
$pdf->MultiCell(65, 6,
"โรงพยาบาลบ้านแพง
๓๓๙ หมู่ ๒ ต.บ้านแพง
อ.บ้านแพง จ.นครพนม ๔๘๑๔๐", 0, 'L');

/* =====================
   วันที่
===================== */
$pdf->SetXY(60, 60);
$pdf->Cell(0, 6, " " . $thai_today, 0, 1, 'C');


/* =====================
   เรื่อง / เรียน / สิ่งที่ส่งมาด้วย
===================== */
$pdf->Ln(3);
$pdf->MultiCell(0, 6, "เรื่อง  ติดตามเรียกเก็บค่ารักษาพยาบาลที่ค้างชำระ", 0, 'L');
$pdf->MultiCell(0, 6, "เรียน  " . $row['ptname'], 0, 'L');
$pdf->MultiCell(0, 6, "สิ่งที่ส่งมาด้วย  รายการค่าใช้จ่ายใบสั่งยาผู้ป่วยนอกค้างชำระ", 0, 'L');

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
เนื่องด้วยท่านได้เข้ารับบริการการรักษาพยาบาลที่โรงพยาบาลบ้านแพง วันที่ <b>$day_month_th $year_th</b> ซึ่งมีค่าบริการการรักษาพยาบาลรวมเป็นเงินจำนวน <b>{$money_th}</b> บาท <b>($money_text)</b> โรงพยาบาลบ้านแพงตรวจสอบข้อมูลแล้วพบว่า ท่านยังเป็นหนี้ค้างชำระค่ารักษาพยาบาลในระบบบัญชีของ
โรงพยาบาลบ้านแพง 
<br />
ดังนั้น จึงขอความกรุณาท่านโปรดตรวจสอบข้อมูลรายการใบสั่งยาที่แนบมาและติดต่อชำระค่ารักษาพยาบาลตามจำนวนที่ค้างชำระที่ <b><u>“ห้องชำระเงิน” ตึกผู้ป่วยนอกและอุบัติเหตุ-ฉุกเฉิน</u></b> โรงพยาบาล
บ้านแพงในวันและเวลาราชการ โดยให้ท่านนำหนังสือฉบับนี้ยื่นต่อเจ้าหน้าที่ห้องชำระเงินด้วย กรณีที่ท่านไม่
ไม่สามารถมาชำระเงินได้ด้วยตัวเอง สามารถติดต่อสอบถามเจ้าหน้าที่ห้องชำระเงิน ได้ที่เบอร์  ๐๔๒-๕๙๑๒๒๕ ต่อ ๑๕๐ ในวันและเวลาราชการ หากท่านได้ชำระค่ารักษาพยาบาลเรียบร้อยแล้วโรงพยาบาลบ้านแพงขอ
ขอบคุณและต้องขออภัยท่านมา ณ โอกาสนี้ด้วย
</p>
HTML;

/* =====================
   พิมพ์ HTML
===================== */
$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Ln(3);
$pdf->Cell(128, 6, "จึงเรียนมาเพื่อโปรดพิจารณาดำเนินการชำระค่ารักษาพยาบาลภายใน ๗ วัน", 0, 1, 'R');


$pdf->Ln(5);
$pdf->Cell(100, 6, "ขอแสดงความนับถือ", 0, 1, 'R');

$pdf->Ln(10);
$pdf->Image('image/pa.jpg', 98, 200, 40);

$pdf->Ln(9);
$pdf->Cell(100, 6, "(นายวิทยา บุตรสาร)", 0, 1, 'R');
$pdf->Cell(125, 6, "นายแพทย์เชี่ยวชาญ (ด้านเวชกรรม สาขาเวชกรรมทั่วไป)", 0, 1, 'R');
$pdf->Cell(123, 6, "รักษาการในตำแหน่งผู้อำนวยการโรงพยาบาลบ้านแพง", 0, 1, 'R');

/* =====================
   ข้อมูลติดต่อ
===================== */
$pdf->SetY(-40);
$pdf->MultiCell(0, 6,
"กลุ่มงานบริหารทั่วไป งานการเงิน
โทร. ๐๔๒-๕๙๑๒๒๕ ต่อ ๑๕๐
ติดต่อในวันเวลาราชการ วันจันทร์ - วันศุกร์ เวลา ๐๘.๓๐ - ๑๖.๓๐ น.",
0, 'L');

ob_end_clean(); // ★ สำคัญมาก
$pdf->Output('official_letter.pdf', 'I');
?>