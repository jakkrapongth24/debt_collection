<?php
require_once __DIR__ . '/tcpdf/tcpdf.php';

// เพิ่มฟอนต์ปกติ
TCPDF_FONTS::addTTFfont(
    __DIR__ . '/fonts/THSarabunNew.ttf',
    'TrueTypeUnicode',
    '',
    96
);

// ตัวหนา
TCPDF_FONTS::addTTFfont(
    __DIR__ . '/fonts/THSarabunNew Bold.ttf',
    'TrueTypeUnicode',
    '',
    96
);

// ตัวเอียง
TCPDF_FONTS::addTTFfont(
    __DIR__ . '/fonts/THSarabunNew Italic.ttf',
    'TrueTypeUnicode',
    '',
    96
);

// หนาเอียง
TCPDF_FONTS::addTTFfont(
    __DIR__ . '/fonts/THSarabunNew BoldItalic.ttf',
    'TrueTypeUnicode',
    '',
    96
);
var_dump(is_writable(__DIR__ . '/tcpdf/fonts'));
exit;

echo "Add TH Sarabun สำเร็จแล้ว";
