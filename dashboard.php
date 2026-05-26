<?php
// ปิดการแสดง error
error_reporting(0);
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

function build_dashboard_filter($condb, $pttype_search_values, $pttype_group, $self_pay_pttypes, $patient_type) {
    $conditions = array();

    if (count($pttype_search_values) > 0) {
        $escaped_pttypes = array();
        foreach ($pttype_search_values as $pttype) {
            $escaped_pttypes[] = "'" . $condb->real_escape_string($pttype) . "'";
        }
        $conditions[] = "pttype IN (" . implode(",", $escaped_pttypes) . ")";
    }

    if ($pttype_group == "self_pay") {
        $conditions[] = "pttype IN ('" . implode("','", $self_pay_pttypes) . "')";
    }

    if ($patient_type == "OPD") {
        $conditions[] = "LENGTH(vn) > 9";
    } elseif ($patient_type == "IPD") {
        $conditions[] = "LENGTH(vn) <= 9";
    }

    return count($conditions) > 0 ? " AND " . implode(" AND ", $conditions) : "";
}

$dashboard_filter_sql = build_dashboard_filter($condb, $pttype_search_values, $pttype_group, $self_pay_pttypes, $patient_type);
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
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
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
    <div class="report-title">กราฟแสดงผู้ป่วยค้างชำระค่าใช้จ่าย ที่มาชำระค่าใช้จ่าย
    </div>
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
$sql1 = "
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
		,DATE_FORMAT(DATE_ADD(date_over_money, INTERVAL 543 YEAR),'%d-%m-%Y') as date_over_money
		,money_cashier
		,if(LENGTH(vn) > 9, 'OPD', 'IPD') AS type_patient
		,rcpno

		from (
		select  r.finance_number,
        o.vn,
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
        o.vn,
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

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        o.vn,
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

 union

		select
        r.finance_number,
        o.vn,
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
		and t.pttype in	(select p.pttype
						 FROM pttype p  
                   		 left outer join pcode c on c.code = p.pcode  
                   		 left outer join paidst s on s.paidst = p.paidst  
                   		 left outer join pttype_spp e on e.pttype_spp_id = p.pttype_spp_id  
                   		 order by p.pttype)
		and (v.paid_money>0 and v.rcpt_money>0 and v.remain_money=0)  
		and DATE(r.bill_date_time) > o.vstdate
		and time(r.bill_date_time) > '06:00:00'

		) as cc
		WHERE 1=1
				
";
if ($hn_search != "") {
    $sql1 .= " AND cc.hn = '$hn_search' ";
}
$sql1 .= $dashboard_filter_sql;

$sql1 .= " GROUP BY vn ORDER BY money_date, hn ";

$result1 = $condb->query($sql1) or die(mysqli_error($condb));
?> 
<?php
$sql2 = "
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
        o.vn,
        p.hn,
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
    	LEFT JOIN ovst o on o.vn = r.vn
    	LEFT JOIN pttype t on t.pttype = o.pttype
		left join opduser d on d.loginname=r.user
    	INNER JOIN (select vn, MAX(finance_number) as last_fin 
                	from rcpt_print 
                	GROUP BY vn 
                	HAVING COUNT(DISTINCT finance_number) > 1) x on r.vn = x.vn and r.finance_number = x.last_fin
                
    	where  (r.status is null or r.status <> 'ABORT')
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
        o.vn,
        p.hn,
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

		where  (v.paid_money>0 and v.rcpt_money=0 and v.remain_money=0)  
    	and r.rcpno is null
    
		) as cc
    
    where date_over_money between '$date1' and '$date2'
		$dashboard_filter_sql
		ORDER BY date_over_money
";

$result2 = $condb->query($sql2) or die(mysqli_error($condb));
?> 



<?php
$sql_month = "
SELECT 
    DATE_FORMAT(money_date,'%Y-%m') AS ym,
    SUM(money) AS total_money
FROM (
    $sql1
) AS t
GROUP BY ym
ORDER BY ym
";

$result_month = $condb->query($sql_month);

$months = [];
$totals = [];

while($m = $result_month->fetch_assoc()){
    $months[] = $m['ym'];
    $totals[] = (float)$m['total_money'];
}
?>

<?php
$sql_pttype_name = "
SELECT 
    pttype_name,
    count(pttype_name) AS total_amount
FROM (
    $sql1
) AS t
GROUP BY pttype_name
ORDER BY total_amount DESC limit 10
";

$result_pttype = $condb->query($sql_pttype_name);

$pttype_names = [];
$pttype_totals = [];

while ($row = $result_pttype->fetch_assoc()) {
    $pttype_names[]  = $row['pttype_name'];
    $pttype_totals[] = (float)$row['total_amount'];
}
?>
<?php
$sql_daily = "
SELECT 
    money_date,
    SUM(money) AS total_money
FROM (
    $sql1
) AS t
GROUP BY money_date
ORDER BY money_date
";

$result_daily = $condb->query($sql_daily);

$days = [];
$dailyTotals = [];

while ($d = $result_daily->fetch_assoc()) {
    $days[] = $d['money_date'];          // YYYY-MM-DD
    $dailyTotals[] = (float)$d['total_money'];
}
?>
<?php
$sql_daily_count = "
SELECT 
    date_over_money,
    SUM(money) AS total_case
FROM (
    $sql2
) AS t
GROUP BY date_over_money
ORDER BY date_over_money
";

$result_daily_count = $condb->query($sql_daily_count);

$days2 = [];
$dailyCounts = [];

while ($row = $result_daily_count->fetch_assoc()) {
    $days2[] = $row['date_over_money'];        // YYYY-MM-DD
    $dailyCounts[] = (int)$row['total_case'];
}
?>

<?php
$dailyMapMoney = array_combine($days, $dailyTotals);
$dailyMapCount = array_combine($days2, $dailyCounts);

$allDays = array_unique(array_merge($days, $days2));
sort($allDays);

$chartMoney = [];
$chartCount = [];

foreach ($allDays as $d) {
    $chartMoney[] = $dailyMapMoney[$d] ?? 0;
    $chartCount[] = $dailyMapCount[$d] ?? 0;
}
?>



<?php
// ฟังก์ชันแปลงเดือนเป็นภาษาไทย + พ.ศ.
function thai_month($date){
    $thai_month_arr = ["ม.ค.","ก.พ.","มี.ค.","เม.ย.","พ.ค.","มิ.ย.","ก.ค.","ส.ค.","ก.ย.","ต.ค.","พ.ย.","ธ.ค."];
    $month = (int)date('m', strtotime($date));
    $year = date('Y', strtotime($date)) + 543;
    return $thai_month_arr[$month-1] . ' ' . $year;
}

// วันที่ปัจจุบัน
$month_start_1 = date('Y-m-1');    
$month_en_1    = date('Y-m-d'); 
$month_start_1_view = date('1'); 
$month_en_1_view    = date('d'); 
   
$month_start_2 = date('Y-m-1', strtotime('-1 month')); 
$month_en_2    = date('Y-m-d', strtotime('-1 month')); 
$month_start_2_view = date('1', strtotime('-1 month')); 
$month_en_2_view    = date('d', strtotime('-1 month')); 

$month_start_3 = date('Y-m-1', strtotime('-2 month'));
$month_en_3    = date('Y-m-d', strtotime('-2 month'));
$month_start_3_view = date('1', strtotime('-2 month')); 
$month_en_3_view    = date('d', strtotime('-2 month'));


// ฟังก์ชันดึงยอดเงินจาก SQL ของคุณตรง ๆ
function get_money($condb, $sql){
    $res = $condb->query($sql);
    $row = $res->fetch_assoc();
    return $row['money_month'] ?? 0;
}

// SQL เดือนปัจจุบัน
$sql_month_1 = "
select sum(money) as money_month
FROM (select 
	        money

		from (
		select  r.finance_number,
        o.vn,
        r.hn,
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
                
    	where date(r.bill_date_time) between '$month_start_1' and '$month_en_1'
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
                
    	where date(r.bill_date_time) between '$month_start_1' and '$month_en_1'
		and (r.status is null or r.status <> 'ABORT')

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        o.vn,
        r.hn,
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
		
		where r.receive_money_date between '$month_start_1' and '$month_en_1'

 union

		select
        r.finance_number,
        o.vn,
        r.hn,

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

		where DATE(r.bill_date_time) between '$month_start_1' and '$month_en_1'
		and t.pttype in	(select p.pttype
						 FROM pttype p  
                   		 left outer join pcode c on c.code = p.pcode  
                   		 left outer join paidst s on s.paidst = p.paidst  
                   		 left outer join pttype_spp e on e.pttype_spp_id = p.pttype_spp_id  
                   		 order by p.pttype)
		and (v.paid_money>0 and v.rcpt_money>0 and v.remain_money=0)  
		and DATE(r.bill_date_time) > o.vstdate
		and time(r.bill_date_time) > '06:00:00'

		) as cc
     GROUP BY vn
    ) as xx
    

    ";

// SQL เดือนก่อนหน้า 2
$sql_month_2 = "
select sum(money) as money_month
FROM (select 
	        money

		from (
		select  r.finance_number,
        o.vn,
        r.hn,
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
                
    	where date(r.bill_date_time) between '$month_start_2' and '$month_en_2'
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
                
    	where date(r.bill_date_time) between '$month_start_2' and '$month_en_2'
		and (r.status is null or r.status <> 'ABORT')

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        o.vn,
        r.hn,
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
		
		where r.receive_money_date between '$month_start_2' and '$month_en_2'

 union

		select
        r.finance_number,
        o.vn,
        r.hn,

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

		where DATE(r.bill_date_time) between '$month_start_2' and '$month_en_2'
		and t.pttype in	(select p.pttype
						 FROM pttype p  
                   		 left outer join pcode c on c.code = p.pcode  
                   		 left outer join paidst s on s.paidst = p.paidst  
                   		 left outer join pttype_spp e on e.pttype_spp_id = p.pttype_spp_id  
                   		 order by p.pttype)
		and (v.paid_money>0 and v.rcpt_money>0 and v.remain_money=0)  
		and DATE(r.bill_date_time) > o.vstdate
		and time(r.bill_date_time) > '06:00:00'

		) as cc
     GROUP BY vn
    ) as xx
    

    ";

// SQL เดือนก่อนหน้า 2
$sql_month_3 = "
select sum(money) as money_month
FROM (select 
	        money

		from (
		select  r.finance_number,
        o.vn,
        r.hn,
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
                
    	where date(r.bill_date_time) between '$month_start_3' and '$month_en_3'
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
                
    	where date(r.bill_date_time) between '$month_start_3' and '$month_en_3'
		and (r.status is null or r.status <> 'ABORT')

#-------------------------------------------------------------------	
union

    	select 
        r.finance_number,
        o.vn,
        r.hn,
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
		
		where r.receive_money_date between '$month_start_3' and '$month_en_3'

 union

		select
        r.finance_number,
        o.vn,
        r.hn,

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

		where DATE(r.bill_date_time) between '$month_start_3' and '$month_en_3'
		and t.pttype in	(select p.pttype
						 FROM pttype p  
                   		 left outer join pcode c on c.code = p.pcode  
                   		 left outer join paidst s on s.paidst = p.paidst  
                   		 left outer join pttype_spp e on e.pttype_spp_id = p.pttype_spp_id  
                   		 order by p.pttype)
		and (v.paid_money>0 and v.rcpt_money>0 and v.remain_money=0)  
		and DATE(r.bill_date_time) > o.vstdate
		and time(r.bill_date_time) > '06:00:00'

		) as cc
     GROUP BY vn
    ) as xx
    

    ";

// ดึงยอดเงินแต่ละเดือน
$money = [
    get_money($condb, $sql_month_1),
    get_money($condb, $sql_month_2),
    get_money($condb, $sql_month_3)
];

// แกน X เป็นชื่อเดือนภาษาไทย + พ.ศ.
$labels = [
    thai_month($month_start_1),
    thai_month($month_start_2),
    thai_month($month_start_3)
];

// แปลงตัวเลขเป็นทศนิยม 2 จุด
$money_formatted = array_map(function($m){
    return number_format($m, 2, '.', '');
}, $money);
?>
<div align="center"><font color='#000000' style="font-size:18px;"><b>ข้อมูลรายเดือน</b></font></div>
<div class="row">
    <div class="col-md-7">
      <div class="report-card chart-box">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <div class="col-md-5">
      <div class="report-card chart-box">
            <canvas id="comparePieChart"></canvas>
        </div>
    </div>
</div>

<p>&nbsp;</p>
<div align="center"><font color='#000000' style="font-size:18px;"><b>เทียบย้อนหลัง 2 เดือนกับช่วงเวลากับปัจจุบัน</b></font></div>
<div class="report-card chart-box mb-3">
<canvas id="moneyChart"></canvas>
</div>

<p>&nbsp;</p>
<div align="center"><font color='#000000' style="font-size:18px;"><b>ข้อมูลการชำระเงินเทียบกับยังไม่ชำระแยกรายวัน</b></font></div>
<div class="report-card chart-box mb-3">
    <canvas id="dailyCompareChart"></canvas>
</div>

<p>&nbsp;</p>
<div align="center"><font color='#000000' style="font-size:18px;"><b>กราฟแยกตามสิทธิ์การรักษา</b></font></div>
<div class="report-card chart-box mb-3">
    <canvas id="pttypeChart"></canvas>
</div>

<script>
const bgLightBluePlugin = {
    id: 'bgLightBlue',
    beforeDraw(chart) {
        const { ctx, width, height } = chart;
        ctx.save();
        ctx.fillStyle = '#F5FBFE'; // ฟ้าอ่อน
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    }
};
</script>
<!-- กราฟแท่ง -->
<script>
function formatThaiMonth(ym) {
    const [year, month] = ym.split('-').map(Number);

    const thaiMonths = [
        'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
    ];

    return thaiMonths[month - 1] + ' ' + (year + 543);
}
</script>

<script>
const rawLabels = <?= json_encode($months) ?>;
const thaiLabels = rawLabels.map(formatThaiMonth);

const blueColors = ['#E3F2FD','#BBDEFB','#90CAF9','#64B5F6','#42A5F5','#2196F3'];
const monthlyBarColors = thaiLabels.map((_, i) => blueColors[i % blueColors.length]);

new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: thaiLabels,
        datasets: [{
            label: 'ยอดเงิน (บาท)',
            data: <?= json_encode($totals) ?>,
            backgroundColor: monthlyBarColors,
            borderColor: '#1E88E5',
			borderRadius: 3,
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            datalabels: {
                anchor: 'end',
                align: 'top',
                formatter: v => v.toLocaleString()
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => v.toLocaleString()
                },
                grid: {
                    color: 'rgba(180,180,180,0.5)' // เทาอ่อน
                }
            },
            x: {
                grid: { display: false }
            }
        }
    },
    plugins: [bgLightBluePlugin, ChartDataLabels]
});
</script>





<!-- กราฟวงกลม -->
<script>
// แปลง YYYY-MM → เดือนภาษาไทย พ.ศ.
function thaiMonth(ym){
    const [y, m] = ym.split('-');
    const th = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
                'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return th[parseInt(m)] + ' ' + (parseInt(y) + 543);
}

// รับค่าจาก PHP
const months = <?= json_encode($months) ?>;   // เช่น ['2025-01','2025-02']
const totals = <?= json_encode($totals) ?>;   // เช่น [120000,150000]

// -------------------------
// เตรียมข้อมูล Pie
// -------------------------
const m = months.map(thaiMonth);
const t = totals;

const pieLabels = [];
const pieValues = [];
const pieText   = [];

// กรณีมีอย่างน้อย 1 เดือน
if (t.length > 0) {

    // เดือนแรก = ยอดเงินตรง ๆ
    pieLabels.push(`${m[0]} (${t[0].toLocaleString()} บาท)`);
    pieValues.push(t[0]);
    pieText.push(`${m[0]} : ${t[0].toLocaleString()} บาท`);

    // เดือนถัดไป = เทียบเดือนก่อนหน้า
    for (let i = 1; i < t.length; i++) {
        const diffBaht = t[i] - t[i - 1];
        const percent = t[i - 1] > 0
            ? ((diffBaht / t[i - 1]) * 100).toFixed(2)
            : 0;

        pieLabels.push(`${m[i]} เทียบ ${m[i - 1]}`);
        pieValues.push(Math.abs(diffBaht));

        pieText.push(
            `${m[i]} vs ${m[i - 1]} : ` +
            `${diffBaht >= 0 ? '+' : '-'}${Math.abs(diffBaht).toLocaleString()} บาท ` +
            `(${diffBaht >= 0 ? '+' : ''}${percent}%)`
        );
    }
}

// -------------------------
// สร้างกราฟ
// -------------------------
new Chart(document.getElementById('comparePieChart'), {
    type: 'pie',
    data: {
        labels: pieLabels,
        datasets: [{
            data: pieValues,
            backgroundColor: [
                '#42A5F5','#FF7043','#FFA726',
                '#66BB6A','#AB47BC','#26C6DA',
                '#EC407A','#8D6E63'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: 20 },
        plugins: {
            legend: { position: 'right' },
            datalabels: {
                formatter: (_, ctx) => pieText[ctx.dataIndex],
                anchor: 'end',
                align: 'start',
                offset: -20,
                clamp: true,
                color: '#333',
                font: {
                    size: 12,
                    weight: 'bold'
                }
            }
        }
    },
    plugins: [bgLightBluePlugin, ChartDataLabels]
});
</script>



<!-- ข้อมูลการชำระเงินเทียบกับยังไม่ชำระแยกรายวัน -->
<script>
function formatThaiDate(ymd){
    const [y,m,d] = ymd.split('-').map(Number);
    const thMonths = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.',
                      'ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

    const thaiYearShort = (y + 543).toString().slice(-2); // ⭐ พ.ศ. 2 ตัวท้าย

    return d + ' ' + thMonths[m] + ' ' + thaiYearShort;


}
</script>

<script>
const labels = <?= json_encode($allDays) ?>.map(formatThaiDate);

const bgPlugin = {
    id: 'customBackground',
    beforeDraw: (chart) => {
        const { ctx, width, height } = chart;
        ctx.save();
        ctx.fillStyle = '#F4FFF8';
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    }
};

new Chart(document.getElementById('dailyCompareChart'), {
    type: 'line',
    data: {
        labels,
        datasets: [
            {
                label: 'ชำระแล้ว',
                data: <?= json_encode($chartMoney) ?>,
                borderColor: '#4FC3F7',
                borderWidth: 2,	// 🔽 เส้นเล็กลง
                tension: 0.4,
                pointRadius: 6,	// 🔽 จุดเล็กลง
                pointBackgroundColor: '#4FC3F7',	
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            },
            {
                label: 'ยังไม่ชำระ',
                data: <?= json_encode($chartCount) ?>,
                borderColor: '#FFD54F',
                borderWidth: 2,	// 🔽 เส้นเล็กลง
                tension: 0.4,
                pointRadius: 6,
                pointBackgroundColor: '#FFD54F',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            datalabels: {
                display: true,
                formatter: v => v.toLocaleString(),
                anchor: 'end',
                align: 'top',
                offset: 6,
                font: {
                    size: 11,
                    weight: 'bold'
                },
                color: (ctx) => ctx.dataset.borderColor,
                backgroundColor: 'rgba(255,255,255,0.8)',
                borderRadius: 4,
                padding: { top: 2, bottom: 2, left: 4, right: 4 },
                clamp: true
            }
        },
        scales: {
            x: {
                grid: {
                    color: 'rgba(180,180,180,0.5)'
                },
                ticks: { color: '#2E3C2F' },
                border: { color: '#2E3C2F', width: 4 }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(180,180,180,0.5)'
                },
                ticks: {
                    callback: v => v.toLocaleString(),
                    color: '#2E3C2F'
                },
                border: { color: '#2E3C2F', width: 4 }
            }
        }
    },
    plugins: [bgPlugin, ChartDataLabels]
});
</script>


<!-- กราฟยแกตามสิทธิ์การรักษา -->
<script>
const values = <?= json_encode($pttype_totals) ?>;
const maxValue = Math.max(...values);
const dataCount = values.length;

const orangeColors = [
    '#FFE0B2','#FFCC80','#FFB74D','#FFA726',
    '#FF9800','#FB8C00','#F57C00'
];

const barColors = Array.from({ length: dataCount }, (_, i) =>
    orangeColors[i % orangeColors.length]
);

// 🔶 plugin พื้นหลังสีส้มอ่อน
const bgOrangePlugin = {
    id: 'bgOrange',
    beforeDraw: (chart) => {
        const { ctx, width, height } = chart;
        ctx.save();
        ctx.fillStyle = '#FFFBF2'; // ส้มอ่อนจาง
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    }
};

new Chart(document.getElementById('pttypeChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($pttype_names) ?>,
        datasets: [{
            label: 'ยอดแยกตามสิทธิ (ราย)',
            data: values,
            backgroundColor: barColors,
            borderColor: '#EF6C00',
            borderWidth: 1,
			borderRadius: 3,
            maxBarThickness: 40
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,

        datasets: {
            bar: {
                categoryPercentage: 0.9,
                barPercentage: 0.9
            }
        },

        plugins: {
            datalabels: {
                anchor: 'end',
                align: 'end',
                offset: -20,
                formatter: v => v.toLocaleString(),
                font: { weight: 'bold', size: 12 },
                color: '#5D4037',
                clamp: true
            },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.raw.toLocaleString() + ' ราย'
                }
            }
        },

        scales: {
            x: {
                beginAtZero: true,
                max: maxValue + 1,
                ticks: {
                    stepSize: 1,
                    callback: v => v.toLocaleString()
                },
                grid: {
                    color: 'rgba(255,183,77,0.4)' // เส้นตารางโทนส้มอ่อน
                }
            },
            y: {
                grid: {
                    display: false
                }
            }
        }
    },
    plugins: [bgOrangePlugin, ChartDataLabels]
});
</script>



<?php
// เดือนที่ 1 (เดือนปัจจุบัน)
$month_start_1_view = 1;
$month_en_1_view    = date('j');

// เดือนที่ 2 (ย้อนหลัง 1 เดือน)
$month_start_2_view = date('1', strtotime('-1 month')); 
$month_en_2_view    = date('j', strtotime('-1 month'));

// เดือนที่ 3 (ย้อนหลัง 2 เดือน)
$month_start_3_view = date('1', strtotime('-2 month')); 
$month_en_3_view    = date('j', strtotime('-2 month'));

// เดือนที่ 1
//$month_start_1_view = date('1'); 
//$month_en_1_view    = date('d');

// เดือนที่ 2
//$month_start_2_view = date('1', strtotime('-1 month')); 
//$month_en_2_view    = date('d', strtotime('-1 month')); 

// เดือนที่ 3
//$month_start_3_view = date('1', strtotime('-2 month')); 
//$month_en_3_view    = date('d', strtotime('-2 month'));

// labels เดิม (เดือน+ปี ถูกอยู่แล้ว)
$labels = [
    $month_start_1_view.' - '.$month_en_1_view.' '.$labels[0],
    $month_start_2_view.' - '.$month_en_2_view.' '.$labels[1],
    $month_start_3_view.' - '.$month_en_3_view.' '.$labels[2],
];

?>

<!-- กราฟเทียบย้อนหลัง 3 เดือนช่วงเวลาเดียวกัน -->
<script>
const canvas = document.getElementById('moneyChart');
const ctx = canvas.getContext('2d');

/* ===============================
   Plugin แบ็คกราวสีเหลืองอ่อน
================================ */
const chartBackgroundPlugin = {
    id: 'customBackground',
    beforeDraw: (chart) => {
        const { ctx, width, height } = chart;
        ctx.save();
        ctx.fillStyle = '#FFFDF0'; // เหลืองอ่อน
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    }
};

// สร้าง gradient สำหรับแต่ละแท่ง
function createGradient(ctx, color) {
    const gradient = ctx.createLinearGradient(0, 0, 0, canvas.height);
    if (color === 'red') {
        gradient.addColorStop(0, 'rgba(255,99,132,0.85)');
        gradient.addColorStop(1, 'rgba(255,99,132,0.35)');
    } else if (color === 'blue') {
        gradient.addColorStop(0, 'rgba(54,162,235,0.85)');
        gradient.addColorStop(1, 'rgba(54,162,235,0.35)');
    } else if (color === 'green') {
        gradient.addColorStop(0, 'rgba(75,192,192,0.85)');
        gradient.addColorStop(1, 'rgba(75,192,192,0.35)');
    }
    return gradient;
}

// สีแท่ง: แดง / น้ำเงิน / เขียว
const backgroundColors = ['red', 'blue', 'green'].map(c => createGradient(ctx, c));

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'ยอดเงิน (บาท)',
            data: <?= json_encode($money_formatted) ?>,
            backgroundColor: backgroundColors,
            borderColor: [
                'rgba(255,99,132,1)',
                'rgba(54,162,235,1)',
                'rgba(75,192,192,1)'
            ],
            borderWidth: 1,
            borderRadius: 4,
            barPercentage: 0.7,
            categoryPercentage: 0.9
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: { display: false },

            tooltip: {
                backgroundColor: 'rgba(0,0,0,0.75)',
                padding: 10,
                callbacks: {
                    label: (ctx) =>
                        'ยอดเงิน: ' +
                        Number(ctx.raw).toLocaleString('th-TH', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }) + ' บาท'
                }
            },

            /* ===============================
               ตัวเลขอยู่ในแท่งกราฟ
            ================================ */
            datalabels: {
                color: '#000000',
                anchor: 'center',
                align: 'center',
                formatter: (value) =>
                    Number(value).toLocaleString('th-TH', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }),
                font: {
                    weight: 'bold',
                    size: 13
                },
                textShadowColor: 'rgba(0,0,0,0.5)',
                textShadowBlur: 4,
                clamp: true
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#555',
                    font: { size: 12, weight: '600' },
                    callback: (v) =>
                        v.toLocaleString('th-TH', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        })
                },
                grid: {
                    color: 'rgba(0,0,0,0.05)',
                    borderDash: [3, 3]
                }
            },
            x: {
                grid: { display: false },
                ticks: {
                    color: '#333',
                    font: { size: 14, weight: '600' }
                }
            }
        }
    },
    plugins: [ChartDataLabels, chartBackgroundPlugin]
});
</script>
<?php

$condb->close();
?> 
</body>
</html>
