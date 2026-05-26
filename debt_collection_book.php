<link rel="shortcut icon" type="image/x-icon" href="icon/t.png" />
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<?php
require __DIR__ . '/vendor/autoload.php';
include('condb.php');




// ตั้งค่า mPDF ให้ใช้ฟอนต์ไทย TH Sarabun
$defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
$fontDirs = $defaultConfig['fontDir'];

$defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
$fontData = $defaultFontConfig['fontdata'];

$mpdf = new \Mpdf\Mpdf([
    'format' => 'A4',
    'margin_left' => 15,
    'margin_right' => 15,
    'margin_top' => 15,
    'margin_bottom' => 15,
    'fontDir' => array_merge($fontDirs, [__DIR__ . '/fonts']),
    'fontdata' => $fontData + [
        'thsarabun' => [
            'R' => 'THSarabun.ttf'
        ]
    ],
    'default_font' => 'thsarabun'
]);
$krut_path = __DIR__ . '/image/krut.png';  // เพิ่ม '/' ระหว่างโฟลเดอร์
$base64 = base64_encode(file_get_contents($krut_path));
// HTML เค้าโครงเดิมทั้งหมด
$html = '
<style>
.dotted-line500 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 520px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line400 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 400px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line350 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 350px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line300 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 300px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line200 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 200px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line250 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 250px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line150 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 150px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line100 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 100px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line90 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 90px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line80 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 80px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line70 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 70px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line60 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 60px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line50 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 50px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line40 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 40px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line30 {
  display: inline-block;        /* ให้อยู่บรรทัดเดียวกัน */
  width: 30px;                  /* กำหนดความยาวจุด */
  border-bottom: 1px dotted #000; /* เส้นจุด */
  text-align: center;
  vertical-align: middle;
  margin: 0 3px;                /* เว้นระยะระหว่างช่อง */
}
.dotted-line span {
  position: relative;
  top: -0.4em;       /* ขยับข้อความขึ้นให้อยู่บนเส้น */
  background: #fff;  /* ทำพื้นหลังสีขาวทับเส้น */
  padding: 0 3px;
}
</style>
<table align="center" width="90%" border="0">
  <tr>
    <td width="29%">&nbsp;</td>
    <td width="43%" rowspan="3" align="center"><img src="image/krut.png" style="height:113px; width:auto;"></td>
    <td width="28%">&nbsp;</td>
  </tr>
  <tr>
    <td height="70">&nbsp;</td>

    <td>&nbsp;</td>
  </tr>
  <tr>
    <td width="300px" style="padding-left:50px"><font style="font-size:20px;" color="#000000">ที่ นพ ๐๐๓๓.๓๐๑/ว๔๕๗๘</font></td>
    <td><font style="font-size:20px;" color="#000000">โรงพยาบาลศรีสงคราม</font></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td><font style="font-size:20px;" color="#000000">ถ.ศรีสงคราม - ท่าดอกแก้ว</font></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td><font style="font-size:20px;" color="#000000">อ.ศรีสงคราม จ.นครพนม ๔๘๑๕๐</font></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td style="padding-left:250px" colspan="2"><font style="font-size:20px;" color="#000000">ธันวาคม ๒๕๖๘</font></td>
  </tr>
  <tr>
    <td colspan="2" style="padding-left:50px"><font style="font-size:20px;" color="#000000">เรื่อง ขอแจ้งยอดเงินค้างชำระค่ารักษาพยาบาล</font></td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td colspan="2" style="padding-left:50px"><font style="font-size:20px;" color="#000000">เรียน คุณเจริม คำชนะ</font></td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td colspan="2" style="padding-left:50px"><font style="font-size:20px;" color="#000000">สิ่งที่ส่งมาด้วย ใบสั่งยา จำนวน ๑ ฉบับ</font></td>
    <td>&nbsp;</td>
  </tr>
  <tr>

    <td colspan="3" style="padding-left:50px;padding-right:20px;text-align: justify;/* จัดเต็มบรรทัดให้เท่ากันซ้าย-ขวา */    line-height:1.5;/* ระยะบรรทัดสบายตา */word-wrap: break-word;/* ตัดคำยาวเกินบรรทัด */">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<font style="font-size:23px;" color="#000000">ตามที่ท่านได้เข้ารับบริการการรักษาพยาบาล ที่โรงพยาบาลศรีสงคราม วันที่ ๑ พฤศจิการยน พ.ศ. ๒๕๖๘ ซึ่งมีค่ารักษาพยาบาล รวมเป็นจำนวนเงิน ๕๐๐ บาท รายละเอียดตามใขสั่งยาที่แนบมาพร้อมนี้ ทางโรงพยาบาลศรีสงครามได้ตรวจสอบแล้วพบว่า ท่านยังเป็นหนี้ค้างชำระค่ารักษาพยาบาลในระบบบัญชีของโรงพยาบาล
	ศรีสงคราม โปรดตรวจรายการที่ได้แนบมาด้วยนี้ และขอความกรุณาท่านไปติดต่อจ่ายเงิน ค่ารักษาพยาบาลดังกล่าว ที่ห้องชำนะเงินของโรงพยาบาลศรีสงคราม ในวัน เวลาราชการ และให้นำหนังสือฉบับนี้ พร้อมใบสั่งยาแนบไปด้วย หากท่านชำระเงินแล้วทางโรงพยาบาลศรีสงคราม ต้องขออภัยท่านมา ณ โอกาศนี้ด้วย</font></td>
  </tr>
  <tr>
    <td colspan="3">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<font style="font-size:20px;" color="#000000">จึงเรียนมาเพื่อโปรดพิจารณาดำเนินการและโปรดชำระเงินภายใน ๑๕ วัน จักขอบคุณยิ่ง</font></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td colspan="2" height="100" style="padding-left:200px" align="center"><font style="font-size:20px;" color="#000000">ขอแสดงความนับถือ</font></td>
  </tr>
  <tr>
    <td height="20">&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td colspan="2" style="padding-left:200px" align="center"><font style="font-size:20px;" color="#000000">(นายวรกาล ธิปกะ)</font><br>
      <font style="font-size:25px;" color="#000000">ผู้อำนวยการโรงพยาบาลศรีสงคราม</font></td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  
    <tr>
    <td><font style="font-size:20px;" color="#000000">กลุ่มงานสุขภาพดิจิทัล</font><br>
      <font style="font-size:20px;" color="#000000">โทร. ๐-๔๒๕๙-๙๒๓๐ ต่อ ๑๐๙</font><br>
      <font style="font-size:20px;" color="#000000">โทรสาร ๐-๔๒๕๙-๙๒๓๐ ต่อ ๑๒๓</font></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
    <tr>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>

';

// เขียน HTML ลง PDF
$mpdf->WriteHTML($html);

// ส่งออก PDF
$mpdf->Output('leave_'.$leave_id.'.pdf','I');
