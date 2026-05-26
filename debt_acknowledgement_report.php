<?php
session_start();
if (empty($_SESSION["loginname"])) {
    Header("Location: form_login.php");
    exit;
}
include('condb.php');
include('debt_acknowledgement_lib.php');

$date1 = !empty($_GET['date1']) ? $_GET['date1'] : date('Y-m-01');
$date2 = !empty($_GET['date2']) ? $_GET['date2'] : date('Y-m-d');

$summary_sql = "
    SELECT COUNT(*) AS doc_count,
           COALESCE(SUM(a.acknowledged_amount),0) AS accepted_total,
           COALESCE(SUM(COALESCE(p.total_paid,0)),0) AS paid_total,
           COALESCE(SUM(a.acknowledged_amount - COALESCE(p.total_paid,0)),0) AS balance_total
    FROM debt_acknowledgements a
    LEFT JOIN (
        SELECT acknowledgement_id, SUM(payment_amount) AS total_paid
        FROM debt_acknowledgement_payments
        WHERE cancelled_at IS NULL
        GROUP BY acknowledgement_id
    ) p ON p.acknowledgement_id = a.id
    WHERE a.acknowledged_date BETWEEN '" . $condbx->real_escape_string($date1) . "' AND '" . $condbx->real_escape_string($date2) . "'
      AND a.status <> 'CANCELLED'
";
$summary = $condbx->query($summary_sql)->fetch_assoc();

$payments_sql = "
    SELECT p.*, a.document_no, a.hn, a.patient_name
    FROM debt_acknowledgement_payments p
    INNER JOIN debt_acknowledgements a ON a.id = p.acknowledgement_id
    WHERE p.payment_date BETWEEN '" . $condbx->real_escape_string($date1) . "' AND '" . $condbx->real_escape_string($date2) . "'
    ORDER BY p.payment_date DESC, p.id DESC
";
$payments = $condbx->query($payments_sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<title><?php echo $title; ?></title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" type="text/css" href="css/jquery.dataTables.css">
<style>
body { background:#f5f6fa; font-family:"Sarabun", sans-serif; }
.report-card { background:#fff; border-radius:8px; padding:18px; box-shadow:0 2px 10px rgba(0,0,0,.06); margin-bottom:14px; }
.report-title { font-size:18px; font-weight:600; color:#b30000; }
.summary-box { background:#f8f9fa; border:1px solid #e0e0e0; border-radius:8px; padding:14px; }
.summary-label { font-size:13px; color:#666; }
.summary-value { font-size:20px; font-weight:700; }
.table thead th { background:#f0f2f5; font-size:13px; text-align:center; }
.table td { font-size:13px; vertical-align:middle; }
</style>
<link rel="stylesheet" href="css/debt_acknowledgement.css">
<script src="js/jquery.min.js"></script>
<script src="js/jquery.dataTables.js"></script>
<script>$(function(){ $('#tableData').dataTable(); });</script>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content debt-page">
    <div class="debt-header"><h1 class="debt-header-title">รายงานยอมรับสภาพหนี้</h1></div>
    <form method="get" class="debt-panel form-inline">
        <label class="mr-2">วันที่เริ่ม</label>
        <input type="date" name="date1" value="<?php echo debt_h($date1); ?>" class="form-control mr-2">
        <label class="mr-2">ถึงวันที่</label>
        <input type="date" name="date2" value="<?php echo debt_h($date2); ?>" class="form-control mr-2">
        <button class="btn btn-debt-primary" type="submit">ค้นหา</button>
    </form>

    <div class="row mb-3">
        <div class="col-md-3"><div class="summary-box"><div class="summary-label">จำนวนเอกสาร</div><div class="summary-value"><?php echo number_format((int)$summary['doc_count']); ?></div></div></div>
        <div class="col-md-3"><div class="summary-box"><div class="summary-label">ยอดยอมรับ</div><div class="summary-value text-danger"><?php echo debt_money($summary['accepted_total']); ?></div></div></div>
        <div class="col-md-3"><div class="summary-box"><div class="summary-label">ยอดรับชำระ</div><div class="summary-value text-success"><?php echo debt_money($summary['paid_total']); ?></div></div></div>
        <div class="col-md-3"><div class="summary-box"><div class="summary-label">ยอดคงเหลือ</div><div class="summary-value"><?php echo debt_money($summary['balance_total']); ?></div></div></div>
    </div>

    <div class="debt-panel">
        <div class="debt-panel-title">รายการรับชำระตามช่วงวันที่</div>
        <div class="debt-table-wrap">
        <table class="table table-bordered debt-table" id="tableData">
            <thead>
                <tr>
                    <th>#</th>
                    <th>วันที่จ่าย</th>
                    <th>เลขที่เอกสาร</th>
                    <th>HN</th>
                    <th>ชื่อคนไข้</th>
                    <th>จำนวนเงิน</th>
                    <th>เลขที่ใบเสร็จ</th>
                    <th>สถานะ</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($row = $payments->fetch_assoc()): ?>
                <tr>
                    <td align="center"><?php echo $i++; ?></td>
                    <td align="center"><?php echo debt_h($row['payment_date']); ?></td>
                    <td><a href="debt_acknowledgement_view.php?id=<?php echo (int)$row['acknowledgement_id']; ?>"><?php echo debt_h($row['document_no']); ?></a></td>
                    <td align="center"><?php echo debt_h($row['hn']); ?></td>
                    <td><?php echo debt_h($row['patient_name']); ?></td>
                    <td align="right"><?php echo debt_money($row['payment_amount']); ?></td>
                    <td align="center"><?php echo debt_h($row['receipt_no']); ?></td>
                    <td align="center"><?php echo $row['cancelled_at'] ? 'ยกเลิก' : 'ปกติ'; ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body>
</html>
