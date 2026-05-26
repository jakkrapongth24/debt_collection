<?php
//hosxp
$ip = "192.168.0.111" ;
$user = "sa";
$pass = "sa";
$conndbhosxp = "hos" ; //เชื่อมต่อฐาน hosxp
$conndbeclaimdb = "eclaimdb" ; //เชื่อมต่อฐาน eclaim
$condbrep = 'rcmdb' ; //เชื่อมต่อฐาน rep

$condb = mysqli_connect($ip,$user,$pass,$conndbhosxp) or die("Error: " . mysqli_error($condb));
mysqli_query($condb, "SET NAMES 'utf8' ");
error_reporting( error_reporting() & ~E_NOTICE );
date_default_timezone_set('Asia/Bangkok');
?>

<?php
$serverName = "10.10.10.48";
$userName = "root";
$userPassword = "";
$dbName = "db_the_system";

$condbx = mysqli_connect($serverName,$userName,$userPassword,$dbName) or die("Error: " . mysqli_error($condbx));
mysqli_query($condbx, "SET NAMES 'utf8' ");
error_reporting( error_reporting() & ~E_NOTICE );
date_default_timezone_set('Asia/Bangkok');
?>

<?php
$title = 'ระบบรายงานการเงิน เรียกเก็บลูกหนี้จากการทวงหนี้'?>
