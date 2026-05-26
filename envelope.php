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
		,address2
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
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart) as address,
		concat('ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address2,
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
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart) as address,
		concat('ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address2,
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
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart) as address,
		concat('ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address2,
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
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart) as address,
		concat('ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address2,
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
//$pdf->Image('image/krut.png', 10, 12, 15, 15);
$pdf->SetXY(28, 10);
$pdf->MultiCell(90, 6,
"โรงพยาบาลบ้านแพง
339 หมู่ 2 ค.บ้านแพง
อ.บ้านแพง จ.นครพนม 48140",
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