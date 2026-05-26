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

$get_vn = $_GET['get_vn'];
$get_status_money = $_GET['get_status_money'];

?>

<?php
if (strlen($get_vn) > 9)
{ 
	$sql = "
select 
o1.vn
,o1.hn
,o1.vstdate
,concat(p1.pname,p1.fname,' ',p1.lname)as ptname
,concat('เลขที่ ',p1.addrpart,' หมู่ ',p1.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p1.po_code) as address
,p2.name as pttype_name
,if(LENGTH(o1.vn) > 9, 'OPD', 'IPD') AS type_patient

from ovst o1
left outer join patient p1 on p1.hn = o1.hn
left outer join pttype p2 on p2.pttype = o1.pttype
left outer join thaiaddress t1 on t1.addressid=concat(p1.chwpart,p1.amppart,p1.tmbpart)
left outer join thaiaddress t2 on t2.addressid=concat(p1.chwpart,p1.amppart,'00')
left outer join thaiaddress t3 on t3.addressid=concat(p1.chwpart,'0000')

WHERE o1.vn = $get_vn



";
$result = mysqli_query($condb, $sql) or die ("Error in query: $sql" . mysqli_error());
$row = mysqli_fetch_array($result);
extract($row);	  
}
else if (strlen($get_vn) == 9)
{ 
	$sql = "
select 
o1.vn
,o1.hn
,o1.dchdate as vstdate
,concat(p1.pname,p1.fname,' ',p1.lname)as ptname
,concat('เลขที่ ',p1.addrpart,' หมู่ ',p1.moopart,' ต.',t1.name,' อ.',t2.name,' จ.',t3.name,' ',p1.po_code) as address
,p2.name as pttype_name
,if(LENGTH(o1.an) > 9, 'OPD', 'IPD') AS type_patient

from ipt o1
left outer join patient p1 on p1.hn = o1.hn
left outer join pttype p2 on p2.pttype = o1.pttype
left outer join thaiaddress t1 on t1.addressid=concat(p1.chwpart,p1.amppart,p1.tmbpart)
left outer join thaiaddress t2 on t2.addressid=concat(p1.chwpart,p1.amppart,'00')
left outer join thaiaddress t3 on t3.addressid=concat(p1.chwpart,'0000')

WHERE o1.an = $get_vn



";
}
$result = mysqli_query($condb, $sql) or die ("Error in query: $sql" . mysqli_error());
$row = mysqli_fetch_array($result);
extract($row);	
  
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
/* ซ่อนลายน้ำในหน้าจอปกติ */
.print-watermark {
    display: none;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

</style>
<style>
@media print {
	@page {
        size: A5 portrait;   /* <<< จุดสำคัญ */
        margin: 10mm;
    }
	   html {
        zoom: 0.80;   /* <<< จุดสำคัญ */
    }

    body {
        background: #fff !important;
        font-size: 13px;
    }

    body * {
        visibility: hidden;
    }

    #print-area, #print-area * {
        visibility: visible;
    }

    body {
        position: relative;
        z-index: 2;
    }
	
    .print-watermark {
        display: block;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        opacity: 0.08;
        z-index: 1;
        pointer-events: none;
    }

    .print-watermark img {
        width: 500px;
        height: auto;
    }

    .print-watermark,
    .print-watermark * {
        visibility: visible !important;
    }
	
    #print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 10mm;
    }

    .report-card {
        box-shadow: none !important;
        border-radius: 0 !important;
        border: 1px solid #000;
        margin-bottom: 10px;
    }

    /* ตาราง */
    table {
        border-collapse: collapse !important;
    }

    th {
        background: #f2f2f2 !important;
        color: #000 !important;
        font-weight: 600;
        font-size: 13px;
        border: 1px solid #000 !important;
        padding: 6px;
    }

    td {
        border: 1px solid #000 !important;
        padding: 6px;
        vertical-align: top;
    }

    /* หมวดรายการ */
    .group-row td {
        background: #eeeeee !important;
        font-weight: bold;
        font-size: 13px;
    }

    /* แถวรวม */
    .total-row td {
        background: #e8e8e8 !important;
        font-weight: bold;
        font-size: 14px;
    }

    /* ซ่อนปุ่ม */
    button {
        display: none !important;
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
<?php
if (strlen($get_vn) > 9)
{ 
	$sql1 = "
select 
o1.vn
,o1.hn
,o1.vstdate
,concat(p1.pname,p1.fname,' ',p1.lname)as ptname
,sd.name as drugname
,if(du.shortlist is null,(select concat(name1,' ',name2,' ',name3)as sp from sp_use where sp_use = o.sp_use),du.shortlist) as usage_name 

,if(du.shortlist is null,(select concat(name1,' ',name2,' ',name3)as sp from sp_use where sp_use = o.sp_use),du.shortlist) as usage_name1
,o.qty
,o.unitprice
,o.sum_price

,if(o.paidst='01' or o.paidst='02',o.sum_price,null) as reim_amount /*เบิกได้*/
,if(o.paidst='03',o.sum_price,null) as not_reim_amount /*เบิกไม่ได้*/
,if(o.icode like '1%',
   if(o.paidst=03,_utf8mb4'เบิกไม่ได้' collate utf8mb4_general_ci,_utf8mb4'เบิกได้' collate utf8mb4_general_ci),
   concat(_utf8mb4'รหัส ' collate utf8mb4_general_ci, nd.billcode)
) as reim_status
,concat('( ',if(o.icode like '1%',
   if(o.paidst=03,_utf8mb4'เบิกไม่ได้' collate utf8mb4_general_ci,_utf8mb4'เบิกได้' collate utf8mb4_general_ci),
   concat(_utf8mb4'รหัส ' collate utf8mb4_general_ci, nd.billcode)
),' )') as reim_status2
,ifnull(ic.name,ifnull(ic2.name,ic.name)) income_name
,if(LENGTH(o1.vn) > 9, 'OPD', 'IPD') AS type_patient

from ovst o1
left outer join vn_stat v1 on v1.vn = o1.vn
left outer join patient p1 on p1.hn = o1.hn 
left outer join opdscreen s on s.vn=o1.vn
left outer join icd101 i1 on i1.code=v1.main_pdx
left outer join thaiaddress t on  t.addressid =v1.aid
left outer join spclty s1 on s1.spclty = o1.spclty
left outer join pttype p2 on p2.pttype = v1.pttype
left outer join opitemrece o on o.vn =o1.vn
left outer join nondrugitems nd on nd.icode=o.icode
left outer join income ic2 on ic2.income = nd.income
left outer join s_drugitems sd on sd.icode = o.icode
left outer join drugitems di on di.icode = o.icode
left outer join income ic on ic.income = di.income
left outer join drugusage du on du.drugusage =o.drugusage
left outer join ovst_presc_ned opn on opn.icode = o.icode and opn.vn = o.vn
left outer join doctor  doc on doc.code=o1.command_doctor
left outer join doctor  doc2 on doc2.code=o1.doctor

where o1.vn = $get_vn

GROUP BY o.hos_guid
order by sd.income,di.therapeuticgroup,sd.name
";
}
else if (strlen($get_vn) == 9)
{ 
	$sql1 = "
select 
o1.an as vn
,o1.hn
,o1.dchdate
,concat(p1.pname,p1.fname,' ',p1.lname)as ptname
,sd.name as drugname
,if(du.shortlist is null,(select concat(name1,' ',name2,' ',name3)as sp from sp_use where sp_use = o.sp_use),du.shortlist) as usage_name 

,if(du.shortlist is null,(select concat(name1,' ',name2,' ',name3)as sp from sp_use where sp_use = o.sp_use),du.shortlist) as usage_name1
,o.qty
,o.unitprice
,o.sum_price

,if(o.paidst='01' or o.paidst='02',o.sum_price,null) as reim_amount /*เบิกได้*/
,if(o.paidst='03',o.sum_price,null) as not_reim_amount /*เบิกไม่ได้*/
,if(o.icode like '1%',
   if(o.paidst=03,_utf8mb4'เบิกไม่ได้' collate utf8mb4_general_ci,_utf8mb4'เบิกได้' collate utf8mb4_general_ci),
   concat(_utf8mb4'รหัส ' collate utf8mb4_general_ci, nd.billcode)
) as reim_status
,concat('( ',if(o.icode like '1%',
   if(o.paidst=03,_utf8mb4'เบิกไม่ได้' collate utf8mb4_general_ci,_utf8mb4'เบิกได้' collate utf8mb4_general_ci),
   concat(_utf8mb4'รหัส ' collate utf8mb4_general_ci, nd.billcode)
),' )') as reim_status2
,ifnull(ic.name,ifnull(ic2.name,ic.name)) income_name
,if(LENGTH(o1.an) > 9, 'OPD', 'IPD') AS type_patient

from ipt o1
left outer join an_stat v1 on v1.vn = o1.vn
left outer join patient p1 on p1.hn = o1.hn 
left outer join opdscreen s on s.vn=o1.vn
left outer join icd101 i1 on i1.code=v1.pdx
left outer join thaiaddress t on  t.addressid =v1.aid
left outer join spclty s1 on s1.spclty = o1.spclty
left outer join pttype p2 on p2.pttype = v1.pttype
left outer join opitemrece o on o.an =o1.an
left outer join nondrugitems nd on nd.icode=o.icode
left outer join income ic2 on ic2.income = nd.income
left outer join s_drugitems sd on sd.icode = o.icode
left outer join drugitems di on di.icode = o.icode
left outer join income ic on ic.income = di.income
left outer join drugusage du on du.drugusage =o.drugusage
left outer join ovst_presc_ned opn on opn.icode = o.icode and opn.vn = o.vn
left outer join doctor  doc on doc.code=o1.admdoctor
left outer join doctor  doc2 on doc2.code=o1.admdoctor

where o1.an = $get_vn

GROUP BY o.hos_guid
order by sd.income,di.therapeuticgroup,sd.name
";

}

$result1 = $condb->query($sql1) or die(mysqli_error($condb));
?> 
<div id="print-area">
<div class="print-watermark">
    <img src="image/logo_hospital.png">
</div>

<div class="report-card mb-3">
    <div class="report-title">
        <img src="image/logo_hospital.png" width="70" height="70"> ใบสั่งยาผู้ป่วยนอก โรงพยาบาลบ้านแพง
        </div>
</div>
<div class="report-card filter-bar">

    <div class="filter-row">
        <div class="filter-item" style="width:80px">
            <label class="filter-label"><font color='#000000' style="font-size:14px;">HN</font></label> <font color='#000000' style="font-size:14px;"><?php echo "$row[hn]"; ?></font>
        </div>

        <div class="filter-item" style="width:170px">
            <label class="filter-label"><font color='#000000' style="font-size:14px;">ชื่อ - สกุล</font></label> <font color='#000000' style="font-size:14px;"><?php echo "$row[ptname]"; ?></font>
        </div>
<?php
function thai_date($date){
    if(!$date) return '';

    $thai_month = [
        1 => 'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
        'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'
    ];

    $time = strtotime($date);
    $day   = date('j', $time);
    $month = $thai_month[(int)date('n', $time)];
    $year  = date('Y', $time) + 543;

    return "$day $month $year";
}
?>
        
        
        <div class="filter-item" style="width:140px">
            <label class="filter-label"><font color='#000000' style="font-size:14px;">วันที่</font></label> <font color='#000000' style="font-size:14px;"><?php echo thai_date($row['vstdate']); ?></font>
        </div>
        
      <div class="filter-item" style="width:190px">
            <label class="filter-label"><font color='#000000' style="font-size:14px;">สถานะการชำระเงิน</font></label> <?php 
if($get_status_money == 'N')
{ 
	echo "<span style='color:red;font-weight:bold;font-size:13px;'>ยังไม่ชำระค่าใช้จ่าย <img src='image/f2.png' width='20'></span>";
}
else if($get_status_money != 'N')
{ 
	echo "<span style='color:green;font-weight:bold;font-size:13px;'>ชำระค่าใช้จ่ายแล้ว <img src='image/t1.png' width='20'></span>";
}
?>
        </div>
           <div class="filter-item" style="width:120px">
            <label class="filter-label"><font color='#000000' style="font-size:14px;">ประเภท</font></label> 
        <span style="color:<?= $row['type_patient']=='IPD'?'#c00000':'#008000' ?>;font-weight:bold"><?= $row['type_patient'] ?></span>
        </div>
        <div align="center">
<?php
if ($get_status_money == 'N') {
    echo '<button class="btn btn-primary" onclick="window.print();">
            🖨 พิมพ์เอกสาร
          </button>';
}
?>&nbsp;&nbsp;&nbsp;
<button class="btn btn-danger" onclick="window.close();">
    ❌ ปิด
</button>
</div>
    </div>
 <br>
   
    <div class="filter-row">
        <div class="filter-item" style="width:400px">
            <label class="filter-label"><font color='#000000' style="font-size:13px;">ที่อยู่</font></label> <font color='#000000' style="font-size:13px;"><?php echo $row['address'] ; ?></font>
        </div>
        <div class="filter-item">
            
        </div>
        <div class="filter-item">
            <label class="filter-label"><font color='#000000' style="font-size:13px;">สิทธิ์</font></label> <font color='#000000' style="font-size:13px;"><?php echo $row['pttype_name'] ; ?></font>
        </div>
        </div>       
</div>
<div class="report-card">
<table class="table table-bordered" id="tableData" width="100%">
<thead>
<tr>
    <th style="width:5%">ลำดับ</th>
    <th style="width:35%">รายการ</th>
    <th style="width:10%">จำนวน</th>
    <th style="width:10%">ราคาต่อหน่วย</th>
    <th style="width:13%">เบิกได้</th>
    <th style="width:13%">เบิกไม่ได้</th>
    <th style="width:13%">สุทธิ</th>
</tr>
</thead>
<tbody>
	  
<?php
$sum_reim_amount = 0;
$sum_not_reim_amount = 0;
$sum_sum_price = 0;	

$i = 0;	
$bg = "#FFFFFF";
$last_income = '';
  
if ($result1->num_rows > 0) {
$i=0;	
while($row1 = $result1->fetch_assoc()) 

		  {
	  if($bg == "#FFFFFF") { //ส่วนของการ สลับสี
	  $bg = "#D2FFD2";
      } else {
	  $bg = "#FFFFFF";
	  }
	  {
	  	$i++;

		$sum_reim_amount = $sum_reim_amount + $row1["reim_amount"];
		$sum_not_reim_amount = $sum_not_reim_amount + $row1["not_reim_amount"];
		$sum_sum_price = $sum_sum_price + $row1["sum_price"];

if ($last_income != $row1['income_name']) {
?>
<tr class="group-row">
    <td colspan="7">
        <font color='#000000' style="font-size:12px;"><b>- <?php echo $row1['income_name']; ?></b></font>
    </td>
</tr>
<?php
    $last_income = $row1['income_name'];
}
	
?> 
 
	<tr bgcolor="#FFFFFF" style="background-color: <?=$bg?>; cursor:pointer;" onMouseOver="this.style.backgroundColor='#E2E2E2';" onMouseOut="this.style.backgroundColor='<?=$bg?>';">
          <td align="center"><font color='#000000' style="font-size:13px;"><?php echo $i ;?></font></td>
          <td>
    <div style="font-size:13px;font-weight:100;">
        <?php echo $row1["drugname"]; ?>
        <span style="font-size:11px;">
            <?php echo $row1["reim_status2"]; ?>
        </span>
    </div>

    <div style="font-size:11px;color:#555;margin-top:3px;padding-left:12px;">
        <?php echo $row1["usage_name1"]; ?>
    </div>
</td>
          <td align="center"><font color='#000000' style="font-size:12px;"><?php echo $row1["qty"];?></font></td>
          <td align="center"><font color='#000000' style="font-size:12px;"><?php echo number_format($row1["unitprice"],2);?></font></td>
          <td align="right"><font color="#006600" style="font-size:12px;"><b><?php $val = $row1['reim_amount'] ?? ''; echo ($val === '' || $val === null || $val == 0) ? '-' : number_format($val, 2); ?></b></font></td>
          <td align="right"><font color="#D70000" style="font-size:12px;"><b><?php $val = $row1['not_reim_amount'] ?? ''; echo ($val === '' || $val === null || $val == 0) ? '-' : number_format($val, 2); ?></b></font></td>
          <td align="right"><font color='#000000' style="font-size:12px;"><b><?php echo number_format($row1["sum_price"],2);?></b></font></td>    
<?php
}
}
?>
	</tr>
	<tr class="total-row">
    <td rowspan="2" colspan="4" style="text-align:center; vertical-align:middle;" align="center" bgcolor="#F0F0F0"><font color='#000000' style="font-size:14px;"><b>รวมทั้งสิ้น</b></font></td>
    <td align="right" bgcolor="#F0F0F0"><font color='#000000' style="font-size:12px;"><b><?php echo number_format($sum_reim_amount,2); ?></b></font></td>
    <td align="right" bgcolor="#F0F0F0"><font color='#000000' style="font-size:12px;"><b><?php echo number_format($sum_not_reim_amount,2); ?></b></font></td>
    <td align="right" bgcolor="#F0F0F0"><font color='#000000' style="font-size:12px;"><b><?php echo number_format($sum_sum_price,2); ?></b></font></td>
</tr>
<?php
function BahtText($amount_number) {
    $amount_number = number_format($amount_number, 2, ".", "");
    $pt = explode(".", $amount_number);
    $number = $pt[0];
    $point = $pt[1];

    $txtnum1 = array('ศูนย์','หนึ่ง','สอง','สาม','สี่','ห้า','หก','เจ็ด','แปด','เก้า','สิบ');
    $txtnum2 = array('','สิบ','ร้อย','พัน','หมื่น','แสน','ล้าน');

    $number = str_replace(",", "", $number);
    $number = str_replace(" ", "", $number);
    $number = str_replace("บาท", "", $number);
    $strlen = strlen($number);
    $convert = '';
    for($i=0;$i<$strlen;$i++){
        $n = substr($number,$i,1);
        if($n!=0){
            if($i==($strlen-1) && $n==1){ $convert .= 'เอ็ด'; }
            elseif($i==($strlen-2) && $n==2){ $convert .= 'ยี่'; }
            elseif($i==($strlen-2) && $n==1){ $convert .= ''; }
            else{ $convert .= $txtnum1[$n]; }
            $convert .= $txtnum2[$strlen-$i-1];
        }
    }
    $convert .= 'บาท';
    if($point=='00'){ 
        $convert .= 'ถ้วน';
    } else {
        $strlen = strlen($point);
        for($i=0;$i<$strlen;$i++){
            $n = substr($point,$i,1);
            if($n!=0){
                if($i==($strlen-1) && $n==1){ $convert .= 'เอ็ด'; }
                elseif($i==($strlen-2) && $n==2){ $convert .= 'ยี่'; }
                elseif($i==($strlen-2) && $n==1){ $convert .= ''; }
                else{ $convert .= $txtnum1[$n]; }
                $convert .= $txtnum2[$strlen-$i-1];
            }
        }
        $convert .= 'สตางค์';
    }
    return $convert;
}

// ตัวอย่างใช้งาน
$sum_sum_price_text = $sum_sum_price ;
?>

	<tr class="total-row">
    <td colspan="3" align="center" bgcolor="#F0F0F0"><font color='#000000' style="font-size:14px;"><b>(<?php echo BahtText($sum_sum_price_text); ?>)</b></font></td>
</tr>
    </table>
  </tr>				
</table>
</div>
</div>
<br>
<div align="center">
<?php
if ($get_status_money == 'N') {
    echo '<button class="btn btn-primary" onclick="window.print();">
            🖨 พิมพ์เอกสาร
          </button>';
}
?>
</div>
<?php
}
$condb->close();
?> 

</body>
</html>