<?php
// ปิดการแสดง error
//error_reporting(0);
?>
<?php session_start();?>
<?php 
if (!$_SESSION["loginname"]){  //check session

	  Header("Location: form_login.php"); //ไม่พบผู้ใช้กระโดดกลับไปหน้า login form 

}else{}
?>
<?php
include('condb.php');
include('head_in.php');

// กำหนดวันที่
// วันที่เริ่มต้นของเดือน
//$befor_date = date('Y-m-01', strtotime('-2 months'));
$befor_date = date('Y-m-01');
$today      = date('Y-m-d');

// ค่า default (ยังไม่ค้นหา)
$date1 = $befor_date;
$date2 = $today;

// ถ้ามีการค้นหาด้วยวันที่จากฟอร์ม
if (!empty($_POST['date1']) && !empty($_POST['date2'])) {
    $date1 = $_POST['date1'];
    $date2 = $_POST['date2'];
}

// --------------------
// 2) ค้นหา HN
// --------------------
$hn_search = "";

if (!empty($_POST["hn_search"])) {
    $hn_search = preg_replace('/\D/', '', $_POST["hn_search"]);
    $hn_search = str_pad($hn_search, 7, "0", STR_PAD_LEFT);
}

$pttype_search = "";
$pttype_group = "";
$patient_type = "";
$self_pay_pttypes = array('02', '10', '11', '20', '21', '36', '37', '65');
$pttype_search_values = array();

if (!empty($_POST["pttype_search"])) {
    $pttype_search = trim($_POST["pttype_search"]);
    $pttype_parts = preg_split('/[\s,]+/', $pttype_search);
    foreach ($pttype_parts as $pttype_part) {
        $pttype_part = preg_replace('/[^0-9A-Za-z]/', '', $pttype_part);
        if ($pttype_part !== "") {
            $pttype_search_values[] = $pttype_part;
        }
    }
    $pttype_search_values = array_values(array_unique($pttype_search_values));
}

if (!empty($_POST["pttype_group"]) && $_POST["pttype_group"] == "self_pay") {
    $pttype_group = "self_pay";
}

if (!empty($_POST["patient_type"]) && in_array($_POST["patient_type"], array("OPD", "IPD"))) {
    $patient_type = $_POST["patient_type"];
}

$monthly_filter_conditions = array();

if (count($pttype_search_values) > 0) {
    $escaped_pttypes = array();
    foreach ($pttype_search_values as $pttype) {
        $escaped_pttypes[] = "'" . $condb->real_escape_string($pttype) . "'";
    }
    $monthly_filter_conditions[] = "pttype IN (" . implode(",", $escaped_pttypes) . ")";
}

if ($pttype_group == "self_pay") {
    $monthly_filter_conditions[] = "pttype IN ('" . implode("','", $self_pay_pttypes) . "')";
}

if ($patient_type == "OPD") {
    $monthly_filter_conditions[] = "LENGTH(vn) > 9";
} elseif ($patient_type == "IPD") {
    $monthly_filter_conditions[] = "LENGTH(vn) <= 9";
}

$monthly_filter_sql = count($monthly_filter_conditions) > 0 ? " AND " . implode(" AND ", $monthly_filter_conditions) : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title><?php echo $title ; ?></title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="shortcut icon" type="image/x-icon" href="insurance/icon/report.png" />
<link rel="shortcut icon" type="image/x-icon" href="icon/report.png" />
<!-- นำเข้า  CSS จาก Bootstrap -->
<link rel="stylesheet" href="css/bootstrap.min.css">
<!-- นำเข้า  CSS จาก dataTables -->
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css">
<style type="text/css">
body {
    background-color: #f5f6fa;
    font-family: "Sarabun", sans-serif;
}

.report-card {
    background: #ffffff;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}

.report-title {
    font-size: 18px;
    font-weight: 600;
    color: #b30000;
}

.filter-bar {
    background: #fafafa;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 15px;
    border: 1px solid #e0e0e0;
}

.filter-bar input {
    height: 38px;
    font-size: 15px;
    text-align: center;
}

.table thead th {
    background-color: #f0f2f5;
    font-weight: 600;
    font-size: 13px;
    text-align: center;
    vertical-align: middle;
}

.table tbody td {
    font-size: 13px;
    vertical-align: middle;
}

.table tbody tr:hover {
    background-color: #f9fbff;
}

.badge-opd {
    background-color: #28a745;
    padding: 4px 10px;
    border-radius: 20px;
    color: #fff;
    font-size: 12px;
}

.badge-ipd {
    background-color: #dc3545;
    padding: 4px 10px;
    border-radius: 20px;
    color: #fff;
    font-size: 12px;
}

.total-box {
    background: #f8f9fa;
    border-top: 2px solid #dee2e6;
    padding: 15px;
    font-size: 16px;
    font-weight: 600;
    text-align: center;
}
.chart-box {
    height: 420px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chart-box canvas {
    width: 100% !important;
    height: 100% !important;
}

options: {
    responsive: true,
    maintainAspectRatio: false
}
.filter-row {
    display: flex;
    align-items: flex-end;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-item {
    display: flex;
    flex-direction: column;
}

.filter-item .form-control,
.filter-item .btn {
    height: 38px;   /* ความสูงเท่ากัน */
}
/* ---------- Loading Overlay ---------- */
#loadingOverlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.85);
    z-index: 9999;
    display: flex;   /* ⭐ แสดงตั้งแต่แรก */
    align-items: center;
    justify-content: center;
}
.loading-box {
    text-align: center;
}

.loading-text {
    margin-top: 15px;
    font-size: 16px;
    color: #b30000;
    font-weight: 600;
}

/* Spinner */
.spinner {
    width: 100px;
    height: 100px;
    border: 10px solid #e0e0e0;
    border-top: 10px solid #b30000;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin: auto;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<!-- นำเข้า  Javascript จาก  Jquery -->
<script type="text/javascript" src="js/jquery.min.js"></script>
<!-- นำเข้า  Javascript  จาก   dataTables -->
<script type="text/javascript" charset="utf8" src="js/jquery.dataTables.js"></script>
<script type="text/javascript">

//คำสั่ง Jquery เริ่มทำงาน เมื่อ โหลดหน้า Page เสร็จ 
$(function(){
//กำหนดให้  Plug-in dataTable ทำงาน ใน ตาราง Html ที่มี id เท่ากับ example
$('#example').dataTable();
});
</script>
<script src='excelexportjs.js'></script>
<script>
function fncSubmit() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    document.querySelector('button[type=submit]').disabled = true;
    return true;
}
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // หน่วงนิดนึงให้กราฟ Chart.js วาดเสร็จ
    setTimeout(function () {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }, 300); // ปรับเป็น 300–800 ได้
});
</script>
</head>
<body>
<div id="loadingOverlay">
    <div class="loading-box">
        <div class="spinner"></div>
        <div class="loading-text">กำลังค้นหาข้อมูล กรุณารอสักครู่…</div>
    </div>
</div>
<div class="report-card mb-3">
    <div class="report-title">📅 ข้อมูลจำแนกรายเดือน</div>
</div>
<form name="formregister" id="formregister" class="form-inline" method="POST" onSubmit="return fncSubmit();">
<div class="report-card filter-bar">

    <div class="filter-row">

        <div class="filter-item" style="width:180px">
            <label>วันที่เริ่ม</label>
            <input type="date" name="date1" id="date1"
                   value="<?= $date1 ?>" class="form-control">
        </div>

        <div class="filter-item" style="width:180px">
            <label>ถึงวันที่</label>
            <input type="date" name="date2" id="date2"
                   value="<?= $date2 ?>" class="form-control">
        </div>

        <div class="filter-item" style="width:190px">
            <label>เลขสิทธิ์</label>
            <input type="text" name="pttype_search" id="pttype_search"
                   value="<?= htmlspecialchars($pttype_search) ?>" class="form-control"
                   placeholder="เช่น 02,10,65">
        </div>

        <div class="filter-item" style="width:160px">
            <label>ชุดสิทธิ์</label>
            <select name="pttype_group" id="pttype_group" class="form-control">
                <option value="">ทั้งหมด</option>
                <option value="self_pay" <?= $pttype_group == "self_pay" ? "selected" : "" ?>>ชำระเงินเอง</option>
            </select>
        </div>

        <div class="filter-item" style="width:120px">
            <label>ประเภท</label>
            <select name="patient_type" id="patient_type" class="form-control">
                <option value="">ทั้งหมด</option>
                <option value="OPD" <?= $patient_type == "OPD" ? "selected" : "" ?>>OPD</option>
                <option value="IPD" <?= $patient_type == "IPD" ? "selected" : "" ?>>IPD</option>
            </select>
        </div>

        <div class="filter-item" style="width:120px">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-danger w-100">
                ค้นหา
            </button>
        </div>
    </div>
</div>
</form>
<?php


$sql_month_1 = "
SELECT
    YEAR(money_date) AS y,
    MONTH(money_date) AS m,
    COUNT(*) AS cnt_1,
    SUM(money) AS sum_1
FROM (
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
		,pttype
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
		,rcpno

		from (
		select  r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        o.pttype,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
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
                
    	where date(r.bill_date_time) between '$date1' and '$date2'
		and (r.status is null or r.status <> 'ABORT')
		
union

#ผู้ป่วยใน IPD---------------------------------------------------------------------------------------
		select  
		r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.dchdate,
        o.dchtime,
        t.name as pttype_name,
        o.pttype,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.dchdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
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
                
    	where date(r.bill_date_time) between '$date1' and '$date2'
		and (r.status is null or r.status <> 'ABORT')
		#and r.rcpno is null

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        o.pttype,
        r.amount as money,
        r.receive_money_date as money_date,		
		r.arrear_time as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,rp.rcpno
    	from rcpt_arrear r
		INNER JOIN rcpt_print rp on rp.vn=r.vn
    	LEFT JOIN ovst o on o.vn = r.vn
    	LEFT JOIN patient p on p.hn = r.hn
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000') 
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.staff
		
		where r.receive_money_date between '$date1' and '$date2'
		and r.paid = 'Y'

 union

		select
        r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        v.pttype,
        v.paid_money as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
		from vn_stat v  
		left join ovst o on o.vn=v.vn  
		left join patient p on p.hn=v.hn  
		left join pttype t on t.pttype=v.pttype  
		left join thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		left join thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		left join thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')
		left join rcpt_print r on r.vn=v.vn
		left join opduser d on d.loginname=r.user

		where DATE(r.bill_date_time) between '$date1' and '$date2'
		and (v.paid_money>0 and v.rcpt_money>0 and v.remain_money=0)  
		and DATE(r.bill_date_time) > o.vstdate
		and time(r.bill_date_time) > '06:00:00'

		) as cc
		where 1=1
		$monthly_filter_sql
		group by vn
) a
GROUP BY YEAR(money_date), MONTH(money_date)
";



$sql_month_2 = "
SELECT
    YEAR(date_over_money) AS y,
    MONTH(date_over_money) AS m,
    COUNT(*) AS cnt_2,
    SUM(money) AS sum_2
FROM (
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
		,pttype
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
		,rcpno

		from (
		select  r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        o.pttype,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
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
                
    	where (r.status is null or r.status <> 'ABORT')
		and r.rcpno is null
		
union

#ผู้ป่วยใน IPD---------------------------------------------------------------------------------------
		select  
		r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.dchdate,
        o.dchtime,
        t.name as pttype_name,
        o.pttype,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.dchdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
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
                
    	where (r.status is null or r.status <> 'ABORT')
		and r.rcpno is null

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        o.pttype,
        r.amount as money,
        r.receive_money_date as money_date,		
		r.arrear_time as money_time,
		r.arrear_date as date_over_money
		,d.name as money_cashier
		,r.rcpno
    	from rcpt_arrear r
    	LEFT JOIN ovst o on o.vn = r.vn
    	LEFT JOIN patient p on p.hn = r.hn
		LEFT JOIN thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		LEFT JOIN thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		LEFT JOIN thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000') 
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.staff
		
		where r.paid = 'N'

 union

		select
        r.finance_number,
        r.vn,
        r.hn,
        CONCAT(p.pname, p.fname, '  ', p.lname) as ptname,
		concat('เลขที่ ',p.addrpart,' หมู่ ',p.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p.po_code) as address,
		p.hometel,
		p.informtel,
        o.vstdate,
        o.vsttime,
        t.name as pttype_name,
        v.pttype,
        v.paid_money as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
		from vn_stat v  
		left join ovst o on o.vn=v.vn  
		left join patient p on p.hn=v.hn  
		left join pttype t on t.pttype=v.pttype  
		left join thaiaddress t1 on t1.addressid=concat(p.chwpart,p.amppart,p.tmbpart)
		left join thaiaddress t2 on t2.addressid=concat(p.chwpart,p.amppart,'00')
		left join thaiaddress t3 on t3.addressid=concat(p.chwpart,'0000')
		left join rcpt_print r on r.vn=v.vn
		left join opduser d on d.loginname=r.user

		where (v.paid_money>0 and v.rcpt_money=0 and v.remain_money=0) 
		and r.rcpno is null 


		) as cc

		where date_over_money between '$date1' and '$date2'
		$monthly_filter_sql
		
		
		
) b
GROUP BY YEAR(date_over_money), MONTH(date_over_money)
";
$sql_month_sum = "
SELECT
    a.y,
    a.m,
    a.cnt_1,
    a.sum_1,
    IFNULL(b.cnt_2,0) AS cnt_2,
    IFNULL(b.sum_2,0) AS sum_2
FROM (
    $sql_month_1
) a
LEFT JOIN (
    $sql_month_2
) b
ON a.y = b.y AND a.m = b.m
ORDER BY a.y, a.m
";
$result = $condb->query($sql_month_sum);


?>
<div class="report-card">
<table class="table table-bordered table-sm text-center">
<thead class="table-primary">
<tr>
    <th><font color="#000000" style="font-size:13px;">เดือน</font></th>
    <th><font color="#000000" style="font-size:13px;">ผู้ป่วยค้างชำระทั้งหมด</font></th>
    <th><font color="#000000" style="font-size:13px;">จำนวนเงินค้างชำระทั้งหมด</font></th>
    <th><font color="#000000" style="font-size:13px;">ชำระแล้ว (ราย)</font></th>
    <th><font color="#000000" style="font-size:13px;">จำนวนเงิน (ชำระแล้ว)</font></th>
    <th><font color="#000000" style="font-size:13px;">ค้างชำระ (ราย)</font></th>
    <th><font color="#000000" style="font-size:13px;">จำนวนเงิน (ค้างชำระ)</font></th>
</tr>
</thead>
<tbody>
<?php
$total_all_count = 0;
$total_all_sum = 0;
$total_paid_count = 0;
$total_paid_sum = 0;
$total_unpaid_count = 0;
$total_unpaid_sum = 0;

while($r = mysqli_fetch_assoc($result)){
    $all_count = $r['cnt_1'] + $r['cnt_2'];
    $all_sum = $r['sum_1'] + $r['sum_2'];

    $total_all_count += $all_count;
    $total_all_sum += $all_sum;
    $total_paid_count += $r['cnt_1'];
    $total_paid_sum += $r['sum_1'];
    $total_unpaid_count += $r['cnt_2'];
    $total_unpaid_sum += $r['sum_2'];
?>
<tr>
    <td>
        <?= sprintf('%02d/%02d', $r['m'], ($r['y']+543)%100); ?>
    </td>
    <td><?= number_format($all_count); ?></td>
    <td><?= number_format($all_sum); ?></td>
    <td><font color="#006600" style="font-size:13px;"><b><?= number_format($r['cnt_1']); ?></b></font></td>
    <td><font color="#006600" style="font-size:13px;"><b><?= number_format($r['sum_1'],2); ?></b></font></td>
    <td><font color='#D70000' style="font-size:13px;"><b><?= number_format($r['cnt_2']); ?></b></font></td>
    <td><font color='#D70000' style="font-size:13px;"><b><?= number_format($r['sum_2'],2); ?></b></font></td>
</tr>
<?php } ?>
</tbody>
<tfoot>
<tr style="background-color:#fff3cd;font-weight:bold;">
    <td>รวมรายการ</td>
    <td><?= number_format($total_all_count); ?></td>
    <td><?= number_format($total_all_sum); ?></td>
    <td><font color="#006600" style="font-size:13px;"><b><?= number_format($total_paid_count); ?></b></font></td>
    <td><font color="#006600" style="font-size:13px;"><b><?= number_format($total_paid_sum,2); ?></b></font></td>
    <td><font color="#D70000" style="font-size:13px;"><b><?= number_format($total_unpaid_count); ?></b></font></td>
    <td><font color="#D70000" style="font-size:13px;"><b><?= number_format($total_unpaid_sum,2); ?></b></font></td>
</tr>
</tfoot>
</table>
</div>





















<?php

$condb->close();
?> 
</body>
</html>
