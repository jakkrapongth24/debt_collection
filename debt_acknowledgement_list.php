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
$hn_search = !empty($_GET['hn']) ? debt_normalize_hn($_GET['hn']) : '';
$status = !empty($_GET['status']) ? $_GET['status'] : '';
$document_no = !empty($_GET['document_no']) ? trim($_GET['document_no']) : '';

$where = array("a.acknowledged_date BETWEEN '" . $condbx->real_escape_string($date1) . "' AND '" . $condbx->real_escape_string($date2) . "'");
if ($hn_search !== '') {
    $where[] = "a.hn = '" . $condbx->real_escape_string($hn_search) . "'";
}
if (in_array($status, array('ACTIVE', 'PAID', 'CANCELLED'))) {
    $where[] = "a.status = '" . $condbx->real_escape_string($status) . "'";
}
if ($document_no !== '') {
    $where[] = "a.document_no LIKE '%" . $condbx->real_escape_string($document_no) . "%'";
}

$sql = "
    SELECT a.*,
           COALESCE(p.total_paid,0) AS total_paid,
           (a.acknowledged_amount - COALESCE(p.total_paid,0)) AS balance_amount
    FROM debt_acknowledgements a
    LEFT JOIN (
        SELECT acknowledgement_id, SUM(payment_amount) AS total_paid
        FROM debt_acknowledgement_payments
        WHERE cancelled_at IS NULL
        GROUP BY acknowledgement_id
    ) p ON p.acknowledgement_id = a.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.acknowledged_date DESC, a.id DESC
";
$result = $condbx->query($sql) or die(mysqli_error($condbx));
$rows = array();
$summary_doc_count = 0;
$summary_accepted = 0;
$summary_paid = 0;
$summary_balance = 0;
$summary_missing_files = 0;
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    $summary_doc_count++;
    if ($row['status'] !== 'CANCELLED') {
        $summary_accepted += (float)$row['acknowledged_amount'];
        $summary_paid += (float)$row['total_paid'];
        $summary_balance += (float)$row['balance_amount'];
    }
    if (empty($row['document_file_path'])) {
        $summary_missing_files++;
    }
}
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
.filter-row { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; }
.filter-item { display:flex; flex-direction:column; }
.filter-item .form-control,.filter-item .btn { height:38px; }
.table thead th { background:#f0f2f5; font-size:13px; text-align:center; vertical-align:middle; }
.table tbody td { font-size:13px; vertical-align:middle; }
</style>
<link rel="stylesheet" href="css/debt_acknowledgement.css">
<script src="js/jquery.min.js"></script>
<script src="js/jquery.dataTables.js"></script>
<script>
$(function(){
    $('#tableData').dataTable({
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, 'ทั้งหมด']],
        language: {
            search: 'ค้นหาในตาราง:',
            lengthMenu: 'แสดง _MENU_ รายการ',
            info: 'แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ',
            infoEmpty: 'ไม่มีรายการ',
            zeroRecords: 'ไม่พบข้อมูลที่ค้นหา',
            paginate: { previous: 'ก่อนหน้า', next: 'ถัดไป' }
        }
    });
});
</script>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content debt-page">
    <div class="debt-header">
        <div class="debt-title-actions">
            <div>
                <h1 class="debt-header-title">เอกสารยอมรับสภาพหนี้</h1>
                <div class="debt-header-subtitle">ติดตามยอดยอมรับ ยอดชำระ และเอกสารหลักฐาน</div>
            </div>
            <a class="btn btn-debt-primary" href="debt_acknowledgement_form.php">+ สร้างเอกสาร</a>
        </div>
    </div>

    <div class="debt-summary-row">
        <div class="debt-stat">
            <div class="debt-stat-label">จำนวนเอกสาร</div>
            <div class="debt-stat-value"><?php echo number_format($summary_doc_count); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดยอมรับรวม</div>
            <div class="debt-stat-value amount-strong"><?php echo debt_money($summary_accepted); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดคงเหลือรวม</div>
            <div class="debt-stat-value"><?php echo debt_money($summary_balance); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยังไม่มีหลักฐาน</div>
            <div class="debt-stat-value <?php echo $summary_missing_files > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo number_format($summary_missing_files); ?></div>
        </div>
    </div>

    <form method="get" class="debt-panel">
        <div class="debt-panel-title">ตัวกรองข้อมูล</div>
        <div class="debt-filter-grid">
            <div class="debt-field">
                <label>วันที่เริ่ม</label>
                <input type="date" name="date1" value="<?php echo debt_h($date1); ?>" class="form-control">
            </div>
            <div class="debt-field">
                <label>ถึงวันที่</label>
                <input type="date" name="date2" value="<?php echo debt_h($date2); ?>" class="form-control">
            </div>
            <div class="debt-field">
                <label>HN</label>
                <input type="text" name="hn" value="<?php echo debt_h($hn_search); ?>" class="form-control" placeholder="เช่น 0104729">
            </div>
            <div class="debt-field">
                <label>เลขที่เอกสาร</label>
                <input type="text" name="document_no" value="<?php echo debt_h($document_no); ?>" class="form-control" placeholder="ACK...">
            </div>
            <div class="debt-field">
                <label>สถานะ</label>
                <select name="status" class="form-control">
                    <option value="">ทั้งหมด</option>
                    <option value="ACTIVE" <?php echo $status === 'ACTIVE' ? 'selected' : ''; ?>>กำลังผ่อนชำระ</option>
                    <option value="PAID" <?php echo $status === 'PAID' ? 'selected' : ''; ?>>จ่ายครบแล้ว</option>
                    <option value="CANCELLED" <?php echo $status === 'CANCELLED' ? 'selected' : ''; ?>>ยกเลิก</option>
                </select>
            </div>
            <div class="debt-field debt-filter-actions">
                <label>&nbsp;</label>
                <button class="btn btn-debt-primary" type="submit">ค้นหา</button>
            </div>
        </div>
    </form>

    <div class="debt-panel">
        <div class="debt-panel-title">รายการเอกสาร</div>
        <div class="debt-table-wrap">
        <table class="table table-bordered table-hover debt-table" id="tableData" width="100%">
            <thead>
                <tr>
                    <th>#</th>
                    <th>เลขที่เอกสาร</th>
                    <th>วันที่ยอมรับ</th>
                    <th>HN</th>
                    <th>ชื่อคนไข้</th>
                    <th>ยอดยอมรับ</th>
                    <th>จ่ายแล้ว</th>
                    <th>คงเหลือ</th>
                    <th>หลักฐาน</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; foreach ($rows as $row): ?>
                <tr>
                    <td align="center"><?php echo $i++; ?></td>
                    <td><a class="debt-doc-link" href="debt_acknowledgement_view.php?id=<?php echo (int)$row['id']; ?>"><?php echo debt_h($row['document_no']); ?></a></td>
                    <td align="center"><?php echo debt_h($row['acknowledged_date']); ?></td>
                    <td align="center"><?php echo debt_h($row['hn']); ?></td>
                    <td><?php echo debt_h($row['patient_name']); ?></td>
                    <td align="right"><?php echo debt_money($row['acknowledged_amount']); ?></td>
                    <td align="right"><?php echo debt_money($row['total_paid']); ?></td>
                    <td align="right"><b><?php echo debt_money($row['balance_amount']); ?></b></td>
                    <td align="center">
                        <?php if (!empty($row['document_file_path'])): ?>
                            <a href="<?php echo debt_h($row['document_file_path']); ?>" target="_blank" class="debt-pill debt-pill-success">มีไฟล์</a>
                        <?php else: ?>
                            <span class="debt-pill debt-pill-danger">ยังไม่มี</span>
                        <?php endif; ?>
                    </td>
                    <td align="center"><span class="badge badge-<?php echo debt_status_class($row['status']); ?>"><?php echo debt_status_label($row['status']); ?></span></td>
                    <td align="center">
                        <a class="btn btn-sm btn-outline-primary" href="debt_acknowledgement_view.php?id=<?php echo (int)$row['id']; ?>">รายละเอียด</a>
                        <?php if ($row['status'] !== 'CANCELLED' && $row['status'] !== 'PAID'): ?>
                            <a class="btn btn-sm btn-outline-success" href="debt_acknowledgement_payment.php?id=<?php echo (int)$row['id']; ?>">รับชำระ</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body>
</html>
