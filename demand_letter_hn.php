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

// --------------------
$hn = $_POST['hn'] ?? '';
$hn = preg_replace('/\D/', '', $hn);
$hn = str_pad($hn, 7, '0', STR_PAD_LEFT);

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
.hn-wrap .clear-hn {
    position: absolute;
    right: 20px;
    top: 30px;
    cursor: pointer;
    color: #999;
    font-size: 16px;
    display: none;
}

/* มีค่า + เอาเมาส์ไปชี้ */
.hn-wrap:hover .hn-input:not(:placeholder-shown) + .clear-hn {
    display: block;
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
    width: 60px;
    height: 60px;
    border: 6px solid #e0e0e0;
    border-top: 6px solid #b30000;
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
<div class="report-card mb-3">
    <div class="report-title"><img src="image/doc.png" width="25" height="25"> พิมพ์ใบทวงหนี้</div>
</div>
<form action="demand_lette_order.php" name="formregister" id="formregister" class="form-inline" method="POST" onSubmit="return fncSubmit();">

<div class="report-card filter-bar">
    <div class="filter-row">

        <!-- HN -->
<div class="filter-item hn-wrap" style="width:160px; position:relative;">
    <label class="filter-label">HN</label>

    <input value="<?= $_POST['hn'] ?? '' ?>" 
           name="hn" id="hn" type="text"
           class="form-control text-center hn-input"
           placeholder=" "
           style="width:150px;height:35px;font-size:16px;padding-right:30px;"
           required>

    <span class="clear-hn"
          onclick="document.getElementById('hn').value=''; document.getElementById('hn').focus();">
        ✕
    </span>
</div>

<div class="filter-item hn-wrap" style="width:160px; position:relative;">
    <label class="filter-label">จำนวนเงิน</label>

    <input value="<?= $_POST['money'] ?? '' ?>" 
           name="money" id="money" type="text"
           class="form-control text-center hn-input"
           placeholder=" "
           style="width:150px;height:35px;font-size:16px;padding-right:30px;"
           required>

    <span class="clear-hn"
          onclick="document.getElementById('hn').value=''; document.getElementById('hn').focus();">
        ✕
    </span>
</div>

<div class="filter-item hn-wrap" style="width:190px; position:relative;">
    <label class="filter-label">วันที่ไม่ชำระเงิน</label>

    <input value="<?= $_POST['date_noney'] ?? '' ?>" 
           name="date_noney" id="date_noney" type="date"
           class="form-control text-center hn-input"
           style="height:35px;font-size:16px;padding-right:30px;width:100%;"
           required>
</div>

        <!-- ปุ่มค้นหา -->
<div class="filter-item" style="width:120px">
    <label style="visibility:hidden;">ค้นหา</label>
    <button class="btn btn-danger w-100" style="height:35px;">
        ค้นหา
    </button>
</div>

    </div>
</div>
</form>

<div class="report-card">
  </tr>				
</table>
</div>

</body>
</html>