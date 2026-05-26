<?php
// ปิดการแสดง error
//error_reporting(0);
?>
<?php session_start();?>
<?php 
if (empty($_SESSION["loginname"])){  //check session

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title><?php echo $title ; ?></title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="shortcut icon" type="image/x-icon" href="image/money.png" />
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
    <div class="report-title">
  💰 ผู้ป่วยค้างชำระค่าใช้จ่าย</div>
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

        <div class="filter-item" style="width:130px">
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
        
                <!-- ปุ่ม Excel -->
        <div class="filter-item" style="width:60px">
            <label class="filter-label">&nbsp;</label>
            <button type="button"
                    id="DLtoExcel"
                    class="btn btn-success w-100">
                Excel
            </button>
            <script type="text/javascript">
            var $btnDLtoExcel = $('#DLtoExcel');
            $btnDLtoExcel.on('click', function () {
              $("#tableData").excelexportjs({
                  containerid: "tableData"
                  ,datatype: 'table'
              });
            });
          </script></span>
        </div>
        
    </div>
</div>
</form>
<?php
$filter_conditions = array("date_over_money between '$date1' and '$date2'");

if (count($pttype_search_values) > 0) {
    $escaped_pttypes = array();
    foreach ($pttype_search_values as $pttype) {
        $escaped_pttypes[] = "'" . $condb->real_escape_string($pttype) . "'";
    }
    $filter_conditions[] = "pttype IN (" . implode(",", $escaped_pttypes) . ")";
}

if ($pttype_group == "self_pay") {
    $self_pay_list = "'" . implode("','", $self_pay_pttypes) . "'";
    $filter_conditions[] = "pttype IN ($self_pay_list)";
}

if ($patient_type == "OPD") {
    $filter_conditions[] = "LENGTH(vn) > 9";
} elseif ($patient_type == "IPD") {
    $filter_conditions[] = "LENGTH(vn) <= 9";
}

$where_filter = implode("\n\t\tand ", $filter_conditions);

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
		,date_over_money
		,DATE_FORMAT(DATE_ADD(date_over_money, INTERVAL 543 YEAR),'%d-%m-%Y') as date_over_money_th
		,money_cashier
		,if(LENGTH(vn) > 9, 'OPD', 'IPD') AS type_patient
    	,rcpno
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
        o.pttype,
        r.bill_amount as money,
        date(r.bill_date_time) as money_date,
		time(r.bill_date_time) as money_time,
		o.vstdate as date_over_money
		,d.name as money_cashier
		,r.rcpno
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
                
    	where  (r.status is null or r.status <> 'ABORT')
		and r.rcpno is null

union
 
 #ผู้ป่วยใน IPD---------------------------------------------------------------------------------------
		select  
		r.finance_number,
        o.an as vn,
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
		,'3' as typecode
		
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

		where (v.paid_money>0 and v.rcpt_money=0 and v.remain_money=0)  
		and r.rcpno is null

		) as cc
    
    	where $where_filter
	
		ORDER BY date_over_money
";

$result1 = $condb->query($sql1) or die(mysqli_error($condb));
?> 
<div class="report-card">
<table class="table table-bordered" id="tableData" width="100%">
<thead>
<tr>
    	  <th><font color="#000000">#</font></th>
          <th><font color='#000000' style="font-size:13px;">วันที่ค้างชำระ</font></th>          
          <th><font color='#000000' style="font-size:13px;">HN</font></th>
          <th><font color='#000000' style="font-size:13px;">VN</font></th>
          <th><font color='#000000' style="font-size:13px;">ชื่อ-สกุล</font></th>
          <th><font color='#000000' style="font-size:13px;">สิทธิ์</font></th>
          <th><font color='#000000' style="font-size:13px;">ที่อยู่</font></th> 
          <th><font color='#000000' style="font-size:13px;">ประเภท</font></th>        
          <th><font color='#000000' style="font-size:13px;">ยอดเงิน</font></th>
          <th><font color='#000000' style="font-size:13px;">เลือก</font></th>
          <th><font color='#000000' style="font-size:13px;">Code</font></th>
</tr>
</thead>
<tbody>
	  
<?php
$bg = 'FFFFFF';          // สีแถว
$sum_money = 0;    // ยอดรวม

if ($result1->num_rows > 0) {
$i=0;	
while($row1 = $result1->fetch_assoc()) 
		  {
	  if($bg == "#D2FFD2") { //ส่วนของการ สลับสี
	  $bg = "#FFFFFF";
      } else {
	  $bg = "#D2FFD2";
	  }
	  {
	  	$i++;
		
		$sum_money = $sum_money + $row1["money"];
?> 
 
	<tr bgcolor="#FFFFFF" style="background-color: <?=$bg?>; cursor:pointer;" onMouseOver="this.style.backgroundColor='#E2E2E2';" onMouseOut="this.style.backgroundColor='<?=$bg?>';">
          <td align="center"><font color='#000000' style="font-size:13px;"><?php echo $i ;?></font></td>
          <td><font color="#000000" style="font-size:13px;"><span style="color:<?= $row1['date_over_money_th'] == 'ยังไม่จำหน่าย' ? '#D70000' : '#000000' ?>;font-weight:<?= $row1['date_over_money_th'] == 'ยังไม่จำหน่าย' ? 'bold' : 'normal' ?>;"><?= $row1['date_over_money_th'] ?></span></font></td>
          <td><font color='#000000' style="font-size:13px;"><?php echo $row1["hn"];?></font></td>
          <td><font color='#000000' style="font-size:13px;"><?php echo $row1["vn"];?></font></td>
          <td><font color='#000000' style="font-size:13px;"><?php echo $row1["ptname"];?></font></td>          
          <td><font color='#000000' style="font-size:13px;"><?php echo $row1["pttype_name"];?></font></td>
          <td><font color='#000000' style="font-size:13px;"><?php echo $row1["address"];?></font></td>
          <td align="center"><span style="color:<?= $row1['type_patient']=='IPD'?'#c00000':'#008000' ?>;font-weight:bold"><?= $row1['type_patient'] ?></span></td>
          <td align="right"><font color='#000000' style="font-size:13px;"><?php echo number_format($row1["money"],2);?></font></td>
          <td align="center"><a href="rx_order.php?get_vn=<?php echo $row1['vn']; ?>&get_status_money=N" target="_blank" title="ใบสั่งยา"><img src="image/gg.png" width="15" height="16"></a>&nbsp;&nbsp;<a href="demand_letter.php?get_vn=<?php echo $row1['vn']; ?>&get_status_money=N" target="_blank" title="หนังสือทวงหนี้"><img src="image/doc.png" width="15" height="16"></a>&nbsp;&nbsp;<a href="envelope.php?get_vn=<?php echo $row1['vn']; ?>&get_status_money=N" target="_blank" title="ซองจดหมาย"><img src="image/envelope3.png" width="15" height="16"></a>&nbsp;&nbsp;<a href="debt_acknowledgement_form.php?hn=<?php echo urlencode((string)($row1['hn'] ?? '')); ?>&vn=<?php echo urlencode((string)($row1['vn'] ?? '')); ?>&finance_number=<?php echo urlencode((string)($row1['finance_number'] ?? '')); ?>&money=<?php echo urlencode((string)($row1['money'] ?? '')); ?>" title="ยอมรับสภาพหนี้" style="font-size:13px;font-weight:bold;color:#b30000;text-decoration:none;">ACK</a></td>
          <td align="center"><font color='#000000' style="font-size:11px;"><?php echo $row1["typecode"];?></font></td>
          
<?php
}
}
?>
	</tr>
<?php
function baht_text($number) {
    $number = str_replace(',', '', $number);
    $number = number_format($number, 2, '.', '');
    list($baht, $satang) = explode('.', $number);

    $txtnum1 = array('', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า');
    $txtnum2 = array('', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน');

    $convert = '';

    // แปลงจำนวนเต็ม (บาท)
    $len = strlen($baht);
    for ($i = 0; $i < $len; $i++) {
        $n = substr($baht, $i, 1);
        if ($n != 0) {
            if ($i == $len - 1 && $n == 1 && $len > 1) {
                $convert .= "เอ็ด";
            } elseif ($i == $len - 2 && $n == 2) {
                $convert .= "ยี่";
            } elseif ($i == $len - 2 && $n == 1) {
                $convert .= "";
            } else {
                $convert .= $txtnum1[$n];
            }
            $convert .= $txtnum2[$len - $i - 1];
        }
    }
    $convert .= "บาท";

    // แปลงสตางค์
    if ($satang == "00") {
        $convert .= "ถ้วน";
    } else {
        $len = strlen($satang);
        for ($i = 0; $i < $len; $i++) {
            $n = substr($satang, $i, 1);
            if ($n != 0) {
                if ($i == $len - 1 && $n == 1 && $len > 1) {
                    $convert .= "เอ็ด";
                } elseif ($i == $len - 2 && $n == 2) {
                    $convert .= "ยี่";
                } elseif ($i == $len - 2 && $n == 1) {
                    $convert .= "";
                } else {
                    $convert .= $txtnum1[$n];
                }
                $convert .= $txtnum2[$len - $i - 1];
            }
        }
        $convert .= "สตางค์";
    }

    return $convert;
}
?>
	<tr>
          <td colspan="12" align="center"><font color='#000000' style="font-size:14px;"><b>รวมเงินทั้งหมด : <?php echo number_format($sum_money,2);?> บาท  (<?php echo baht_text($sum_money); ?>)</b></font></td>
      </tr>
    </table>
</div>
<?php
}
$condb->close();
?> 
</body>
</html>
