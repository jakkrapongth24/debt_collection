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
include('condb.php'); //include_once('condb.php');
include('select.php');
include('style.php');
//include('button.php');
include('head.php');
include('datepicker.php');
include('f_thaidate.php');
?>
<html>
<head>
<title><?php echo $title ; ?></title>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link rel="shortcut icon" type="image/x-icon" href="image/money.png" />
<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
<link href="bootstrap/css/v.4.1.1/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
<script src="bootstrap/js/v.4.1.1/bootstrap.min.js"></script>
<script src='excelexportjs.js'></script>
<style>
    .highlight {
        background-color: #FFFF88;
    }
a:link {
	color: #0000FF;
	text-decoration: none;
}
a:visited {
	text-decoration: none;
	color: #00F;
}
a:hover {
	text-decoration: underline;
	color: #0000FF;
}
a:active {
	text-decoration: none;
	color: #00F;
}
body {
	background-color: #A4E1FF;
}
</style>
<style type="text/css">
.rounded_corner {
-moz-border-radius: 50px;
-webkit-border-radius: 15px;
}
body {
	background-color: #FFFFFF;
}
.opt1 {padding-left: 0;
    padding-right: 0;
    width: 85%;
	border-radius: 4px;
    background-color: #FFFFFF; 
    color: black; 
    border: 1px solid #000000;
}
</style>
<style>
        @keyframes blink {
            0% { opacity: 1; }
            5% { opacity: 0; }
            100% { opacity: 1; }
        }

        .blinking-text {
            animation: blink 1s infinite;
            color: #FFFFFF; /* สีของตัวอักษร */
            border: 0px solid #BB0000; /* สีและความหนาของเส้นขอบ */
            padding: 3px; /* ระยะห่างระหว่างข้อความกับขอบ */
            display: inline-block; /* ให้ข้อความอยู่ในบรรทัดเดียวกับขอบ */
			min-width: 70px;
			background-color: #BB0000;
			text-align: center; /* จัดตำแหน่งตรงกลาง */
			border-radius: 20px; /* กำหนดขอบโค้ง */
        }
</style>
</head>
<body>
<table width="99%" border="0">
  <tr>
    <td align="center"><font style="font-size:20px;" color="#D7000"><b>ข้อมูลการเข้าใช้งาน</b></font></td>
  </tr>
  <tr>
    <td height="10"></td>
  </tr>
</table>
<?php 
	$date_now = date("m"); 
	$date_now2 = $date_now-1
?>
<form name="register" id="register" class="form-inline" method="POST" onSubmit="JavaScript:return fncSubmit();">
<table width="100%" height="0" border="0" align="center">
	<tr>
		<td width="425" height="31" align="center"><font size="3" color="#000000">วันที่</font>&nbsp;&nbsp;&nbsp;<input placeholder="วันที่เริ่ม" value="<?php echo $_POST["date1"]; ?>" autocomplete="off" onKeyDown="return false;" name="date1" id="date1" type="date" style="width:150px;height:35px;text-align:center;font-size:16px;" class="form-control"/>&nbsp;&nbsp;&nbsp;<font size="3" color="#000000">ถึง</font>&nbsp;&nbsp;&nbsp;<input placeholder="วันที่สิ้นสุด" value="<?php echo $_POST["date2"]; ?>"autocomplete="off" onKeyDown="return false;" name="date2" id="date2" type="date" style="width:150px;height:35px;text-align:center;font-size:16px;" class="form-control"/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<font size="3"><button type="submit" style="width:80px;height:34px" class="button button1"><font style="font-size:14px;"><b>ค้นหา</b></font></button><div style="text-align: center; margin-top: 10px;"></div></td>
	</tr>
</table>
</form>
<?php
$per_page = 50; // จำนวนรายการต่อหน้า
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // หน้าปัจจุบัน
$start = ($page - 1) * $per_page; // คำนวณตำแหน่งเริ่มต้น


// ตรวจสอบค่าจาก $_POST ก่อน
$date1 = isset($_POST["date1"]) ? mysqli_real_escape_string($condbx, $_POST["date1"]) : "";
$date2 = isset($_POST["date2"]) ? mysqli_real_escape_string($condbx, $_POST["date2"]) : "";

if ($date1 == "" && $date2 == "") {
    $strSQL = "		   
			   SELECT loginname
			   ,name
			   ,ip
			   ,hostname
			   ,datetime_login
			    
			   FROM `report_hosxp_online_log_login` 
			   
			   WHERE loginname <> 'imax'
			   
			   and name like '%Graph%'
			 
			   order by datetime_login desc
			   
			   LIMIT $start, $per_page
			   ";
    $objQuery = mysqli_query($condbx, $strSQL) or die(mysqli_error($condbx));
} 
else if ($date1 != "" && $date2 != "") {
    $strSQL = "
				SELECT loginname
			   ,name
			   ,ip
			   ,hostname
			   ,datetime_login
			    
			   FROM `report_hosxp_online_log_login` 
			   
			   WHERE date(datetime_login) BETWEEN ? AND ? 
			   
			   and loginname <> 'imax'
			   
			   and name like '%Graph%'
			   
			   order by datetime_login
			   
			   LIMIT $start, $per_page
			   ";
    $stmt = mysqli_prepare($condbx, $strSQL);
    mysqli_stmt_bind_param($stmt, 'ss', $date1, $date2);
    mysqli_stmt_execute($stmt);
    $objQuery = mysqli_stmt_get_result($stmt);
} 

$total_query = "SELECT COUNT(*) AS total FROM `report_hosxp_online_log_login` where name like '%Graph%'";
$total_result = mysqli_query($condbx, $total_query);
$total_row = mysqli_fetch_assoc($total_result);
$total_pages = ceil($total_row['total'] / $per_page);

// คำนวณหน้า ก่อนหน้า และ ถัดไป
$previous_page = ($page > 1) ? $page - 1 : 1;
$next_page = ($page < $total_pages) ? $page + 1 : $total_pages;

// คำนวณช่วงหน้าที่จะแสดง (10 หน้า)
$start_page = floor(($page - 1) / 10) * 10 + 1;
$end_page = min($start_page + 9, $total_pages);
?>
<div style="text-align: center; margin-top: -5px;">
    <a href="?page=1" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none;"><font style="font-size:12px;"><<</font></a>
    <a href="?page=<?php echo $previous_page; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none;"><font style="font-size:12px;">ก่อนหน้า</font></a>

    <?php
    // แสดงเลขหน้าจาก $start_page ถึง $end_page
    for ($i = $start_page; $i <= $end_page; $i++) {
        echo "<a href='?page=$i' style='padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none; margin-right: 10px;'><font style='font-size:12px;'>" . $i . "</font></a>";
    }
    ?>

    <a href="?page=<?php echo $next_page; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none;"><font style="font-size:12px;">ถัดไป</font></a>
    <a href="?page=<?php echo $total_pages; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none;"><font style="font-size:12px;">>></font></a>
</div>
<div style="text-align: center; margin-top: 8px;">
<table align="center" width="99%" border="0" class="rounded_corner" bgcolor="#FFFFFF">
  <tr>
    <td height="99"><table align="center" id="tableData" style="width:69%" border="1" bordercolor="#999999">
<tr>
  <td height="40" width="80" align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <b><font style="font-size:12px;" color="#FFFFFF">ลำดับ</font></b>
  </td>
  <td align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <font style="font-size:12px;" color="#FFFFFF"><b>User Login</b></font>
  </td>
  <td align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <font style="font-size:12px;" color="#FFFFFF"><b>ชื่อ</b></font>
  </td>
  <td align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <font style="font-size:12px;" color="#FFFFFF"><b>IP Address</b></font>
  </td>
  <td align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <font style="font-size:12px;" color="#FFFFFF"><b>HostName</b></font>
  </td>
  <td align="center" bgcolor="#297CA5" style="text-align: center; vertical-align: middle;">
    <font style="font-size:12px;" color="#FFFFFF"><b>เวลาเข้าระบบ</b></font>
  </td>
</tr>

      <?php
$i = $start + 1; // ให้เริ่มต้นที่ตำแหน่งเริ่มของหน้าปัจจุบัน + 1
while($row = mysqli_fetch_array($objQuery))
{
    if($bg == "#FFFFFF") { //ส่วนของการ สลับสี
        $bg = "#E8F3F9";
    } else {
        $bg = "#FFFFFF";
    }
    {
?>
      <tr bgcolor="<?=$bg?>" style="background-color:" onMouseOver="this.style.backgroundColor='#FFECEC';" onMouseOut="this.style.backgroundColor='';">
        <td style="padding-left:5px;padding-right:5px" height="40" align="center">
            <font style="font-size:12px;" color="#000066"><?php echo $i++; ?></font> <!-- นับเพิ่มขึ้น -->
        </td>
        <td style="padding-left:5px;padding-right:5px"><font color='#000000' style="font-size:12px;"><?php echo $row["loginname"];?></font></td>
        <td style="padding-left:5px;padding-right:5px"><font color='#000000' style="font-size:12px;"><?php echo $row["name"];?></font></td>
        <td style="padding-left:5px;padding-right:5px"><font color='#000000' style="font-size:12px;"><?php echo $row["ip"];?></font></td>
        <td style="padding-left:5px;padding-right:5px"><font color='#000000' style="font-size:12px;"><?php echo $row["hostname"];?></font></td>
        <td style="padding-left:5px;padding-right:5px"><font color='#000000' style="font-size:12px;"><?php echo $row["datetime_login"];?></font></td>
      </tr>
      <?php }}?>
  </table></td>
  </tr>
</table>
    <div style="text-align: center; margin-top: 20px;">
        <a href="?page=1" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none; margin-right: 10px;"><font style="font-size:12px;"><<</font></a>
        <a href="?page=<?php echo $previous_page; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none; margin-right: 10px;"><font style="font-size:12px;">ก่อนหน้า</font></a>

        <?php
        // แสดงเลขหน้าจาก $start_page ถึง $end_page
        for ($i = $start_page; $i <= $end_page; $i++) {
            echo "<a href='?page=$i' style='padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none; margin-right: 10px;'><font style='font-size:12px;'>" . $i . "</font></a>";
        }
        ?>

        <a href="?page=<?php echo $next_page; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none; margin-right: 10px;"><font style="font-size:12px;">ถัดไป</font></a>
        <a href="?page=<?php echo $total_pages; ?>" style="padding: 3px 10px; background-color: #297CA5; color: white; border-radius: 5px; text-decoration: none;"><font style="font-size:12px;">>></font></a>
</div>
</div>
<!-- เพิ่มระยะห่างระหว่างตารางกับ footer -->
<div style="margin-bottom: 10px;"></div>
<?php include('foot.php'); ?>
</body>
</html>