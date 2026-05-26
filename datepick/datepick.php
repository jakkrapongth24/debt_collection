<?php
// ปิดการแสดง error
error_reporting(0);
?>
<title><?php echo $hos_name;?></title>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

<!-- เรียกใช้ bootstrap และ jquery ในการตกแต่งโปรแกรม-->
<link rel="stylesheet" href="../css/buttons.css">
<script type="text/javascript" src="js/buttons.js"></script>
<!--<script src="http://code.jquery.com/jquery-1.10.1.min.js"></script> -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<link href="../css/bootstrap.min.css" rel="stylesheet"> 
<link rel="stylesheet" href="../css/bootstrap.min.css"/>
<link rel="stylesheet" href="../css/custom.css"/>

<script src="../js/bootstrap.min.js"></script> 
<style type="text/css">
body {
	background-color: #E8F4FD;
}
</style>

<!--ใช้ jquery แสดง datetimepicker -->
<link rel="stylesheet" href="../js/jquery.datetimepicker.css">
    
<script src="../ajax.googleapis.com/ajax/libs/jquery/1.8.3/jquery.min.js"></script>  
<script src="../js/jquery.datetimepicker.full.js"></script>

<script type="text/javascript">   
$(function(){
     
    $.datetimepicker.setLocale('th'); // ต้องกำหนดเสมอถ้าใช้ภาษาไทย และ เป็นปี พ.ศ.
     
    // กรณีใช้แบบ inline
  /*  $("#testdate4").datetimepicker({
        timepicker:false,
        format:'d-m-Y',  // กำหนดรูปแบบวันที่ ที่ใช้ เป็น 00-00-0000            
        lang:'th',  // ต้องกำหนดเสมอถ้าใช้ภาษาไทย และ เป็นปี พ.ศ.
        inline:true  
    });    */   
     
     
    // กรณีใช้แบบ input
    $("#datepicker-th-1,#datepicker-th-2,#datepicker-th-3,#datepicker-th-4,#datepicker-th-5").datetimepicker({
        timepicker:false,
        format:'Y-m-d',  // กำหนดรูปแบบวันที่ ที่ใช้ เป็น 00-00-0000            
        lang:'th',  // ต้องกำหนดเสมอถ้าใช้ภาษาไทย และ เป็นปี พ.ศ.
        /*
        onSelectDate:function(dp,$input){
            var yearT=new Date(dp).getFullYear();  
            var yearTH=yearT+543;
            var fulldate=$input.val();
            var fulldateTH=fulldate.replace(yearT,yearTH);
            $input.val(fulldateTH);
        }, */
    });       /*
    // กรณีใช้กับ input ต้องกำหนดส่วนนี้ด้วยเสมอ เพื่อปรับปีให้เป็น ค.ศ. ก่อนแสดงปฏิทิน
    $("#dateInput1,dateInput2,dateInput3").on("mouseenter mouseleave",function(e){
        var dateValue=$(this).val();
        if(dateValue!=""){
                var arr_date=dateValue.split("-"); // ถ้าใช้ตัวแบ่งรูปแบบอื่น ให้เปลี่ยนเป็นตามรูปแบบนั้น
                // ในที่นี้อยู่ในรูปแบบ 00-00-0000 เป็น d-m-Y  แบ่งด่วย - ดังนั้น ตัวแปรที่เป็นปี จะอยู่ใน array
                //  ตัวที่สอง arr_date[2] โดยเริ่มนับจาก 0 
                if(e.type=="mouseenter"){
                    var yearT=arr_date[2]-543;
                }       
                if(e.type=="mouseleave"){
                    var yearT=parseInt(arr_date[2])+543;
                }   
                dateValue=dateValue.replace(arr_date[2],yearT);
                $(this).val(dateValue);                                                 
        }       
    });
    */ 
     
});
</script>
<p></p>
<table style="width:100%" border="0" align="center" bgcolor="#1584CB">
	<tr>
		<td height="35" align="center" bgcolor="#1584CB"><font style="font-size:22px;" color="#FFFFFF"><b><?php echo $hos_name;?></b></font></td>
	</tr>
</table>