<?php
session_start();
if (empty($_SESSION["loginname"])) {
    Header("Location: form_login.php");
    exit;
}
include('condb.php');
include('debt_acknowledgement_lib.php');

$id = !empty($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $loginname = !empty($_SESSION['loginname']) ? $_SESSION['loginname'] : '';
    if (!empty($_POST['upload_document'])) {
        $upload_error = '';
        $document_file_path = debt_upload_document('document_file', $upload_error);
        if ($document_file_path === false || $document_file_path === '') {
            $redirect_error = urlencode($upload_error !== '' ? $upload_error : 'กรุณาเลือกไฟล์เอกสาร');
            Header("Location: debt_acknowledgement_view.php?id=$id&upload_error=$redirect_error");
            exit;
        }

        $current = debt_get_acknowledgement($condbx, $id);
        $stmt = $condbx->prepare("UPDATE debt_acknowledgements SET document_file_path = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param('ssi', $document_file_path, $loginname, $id);
        $stmt->execute();
        $stmt->close();

        if (!empty($current['document_file_path']) && is_file(__DIR__ . DIRECTORY_SEPARATOR . $current['document_file_path'])) {
            unlink(__DIR__ . DIRECTORY_SEPARATOR . $current['document_file_path']);
        }

        Header("Location: debt_acknowledgement_view.php?id=$id");
        exit;
    }
    if (!empty($_POST['cancel_payment_id'])) {
        $payment_id = (int)$_POST['cancel_payment_id'];
        $reason = $condbx->real_escape_string(trim($_POST['cancel_reason']));
        $condbx->query("UPDATE debt_acknowledgement_payments SET cancelled_by = '" . $condbx->real_escape_string($loginname) . "', cancelled_at = NOW(), cancel_reason = '$reason' WHERE id = $payment_id AND acknowledgement_id = $id");
        debt_update_status($condbx, $id);
        Header("Location: debt_acknowledgement_view.php?id=$id");
        exit;
    }
    if (!empty($_POST['cancel_ack'])) {
        $reason = $condbx->real_escape_string(trim($_POST['cancel_reason']));
        $condbx->query("UPDATE debt_acknowledgements SET status = 'CANCELLED', cancelled_by = '" . $condbx->real_escape_string($loginname) . "', cancelled_at = NOW(), cancel_reason = '$reason', updated_at = NOW() WHERE id = $id");
        Header("Location: debt_acknowledgement_view.php?id=$id");
        exit;
    }
}

$ack = debt_get_acknowledgement($condbx, $id);
if (!$ack) {
    die('ไม่พบเอกสาร');
}

$items = $condbx->query("SELECT * FROM debt_acknowledgement_items WHERE acknowledgement_id = $id ORDER BY bill_date, id");
$payments = $condbx->query("SELECT * FROM debt_acknowledgement_payments WHERE acknowledgement_id = $id ORDER BY payment_date, id");
?>
<!DOCTYPE html>
<html lang="th">
<head>
<title><?php echo $title; ?></title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="css/bootstrap.min.css">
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
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content debt-page">
    <div class="debt-header">
        <div class="debt-title-actions">
            <div>
                <h1 class="debt-header-title">รายละเอียดเอกสารยอมรับสภาพหนี้</h1>
                <div class="debt-header-subtitle">เลขที่เอกสาร: <b><?php echo debt_h($ack['document_no']); ?></b></div>
            </div>
            <div class="debt-actions">
                <a class="btn btn-debt-ghost" href="debt_acknowledgement_list.php">กลับรายการ</a>
                <?php if ($ack['status'] !== 'CANCELLED' && $ack['status'] !== 'PAID'): ?>
                    <a class="btn btn-success" href="debt_acknowledgement_payment.php?id=<?php echo $id; ?>">รับชำระ</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="debt-summary-row">
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดยอมรับ</div>
            <div class="debt-stat-value amount-strong"><?php echo debt_money($ack['acknowledged_amount']); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดจ่ายแล้ว</div>
            <div class="debt-stat-value text-success"><?php echo debt_money($ack['total_paid']); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดคงเหลือ</div>
            <div class="debt-stat-value"><?php echo debt_money($ack['balance_amount']); ?></div>
        </div>
    </div>

    <div class="debt-panel">
        <div class="debt-panel-title">ข้อมูลเอกสาร</div>
        <div class="debt-meta-grid">
            <div class="debt-meta-item">
                <div class="debt-meta-label">HN</div>
                <div class="debt-meta-value"><?php echo debt_h($ack['hn']); ?></div>
            </div>
            <div class="debt-meta-item">
                <div class="debt-meta-label">ชื่อคนไข้</div>
                <div class="debt-meta-value"><?php echo debt_h($ack['patient_name']); ?></div>
            </div>
            <div class="debt-meta-item">
                <div class="debt-meta-label">วันที่ยอมรับ</div>
                <div class="debt-meta-value"><?php echo debt_h($ack['acknowledged_date']); ?></div>
            </div>
            <div class="debt-meta-item">
                <div class="debt-meta-label">สถานะ</div>
                <div class="debt-meta-value"><span class="badge badge-<?php echo debt_status_class($ack['status']); ?>"><?php echo debt_status_label($ack['status']); ?></span></div>
            </div>
        </div>
        <?php if (!empty($ack['note'])): ?>
            <div class="mt-3"><b>หมายเหตุ:</b> <?php echo nl2br(debt_h($ack['note'])); ?></div>
        <?php endif; ?>
        <div class="debt-evidence <?php echo !empty($ack['document_file_path']) ? 'debt-evidence-ok' : ''; ?>">
            <div>
                <b>เอกสารเซ็นรับทราบ</b>
                <div class="debt-help">
                    <?php echo !empty($ack['document_file_path']) ? 'มีไฟล์หลักฐานแนบแล้ว' : 'ยังไม่ได้อัปโหลดไฟล์หลักฐาน'; ?>
                </div>
            </div>
            <?php if (!empty($ack['document_file_path'])): ?>
                <a class="btn btn-sm btn-outline-success" href="<?php echo debt_h($ack['document_file_path']); ?>" target="_blank">เปิดไฟล์</a>
            <?php else: ?>
                <span class="text-danger">ยังไม่มีไฟล์</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($_GET['upload_error'])): ?>
        <div class="alert alert-danger"><?php echo debt_h($_GET['upload_error']); ?></div>
    <?php endif; ?>

    <?php if ($ack['status'] !== 'CANCELLED'): ?>
    <div class="debt-panel">
        <div class="debt-panel-title">อัปโหลดหรือเปลี่ยนเอกสารที่คนไข้เซ็นรับทราบ</div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="upload_document" value="1">
            <div class="debt-upload-inline">
                <div class="debt-upload">
                    <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="debt-help">รองรับ PDF, JPG, JPEG, PNG ขนาดไม่เกิน 10 MB</div>
                </div>
                <button type="submit" class="btn btn-debt-primary">บันทึกไฟล์</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="debt-panel mt-3">
        <div class="debt-panel-title">รายการบิลในเอกสาร</div>
        <div class="debt-table-wrap">
        <table class="table table-bordered debt-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>วันที่บิล</th>
                    <th>VN/AN</th>
                    <th>Finance No.</th>
                    <th>ประเภท</th>
                    <th>ยอดเดิม</th>
                    <th>ยอดรับในเอกสาร</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($row = $items->fetch_assoc()): ?>
                <tr>
                    <td align="center"><?php echo $i++; ?></td>
                    <td align="center"><?php echo debt_h($row['bill_date']); ?></td>
                    <td align="center"><?php echo debt_h($row['vn']); ?></td>
                    <td align="center"><?php echo debt_h($row['finance_number']); ?></td>
                    <td align="center"><span class="debt-type-badge <?php echo $row['patient_type'] === 'IPD' ? 'debt-type-ipd' : 'debt-type-opd'; ?>"><?php echo debt_h($row['patient_type']); ?></span></td>
                    <td align="right"><?php echo debt_money($row['original_amount']); ?></td>
                    <td align="right"><?php echo debt_money($row['accepted_amount']); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="debt-panel">
        <div class="debt-panel-title">ประวัติการชำระเงิน</div>
        <div class="debt-table-wrap">
        <table class="table table-bordered debt-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>วันที่จ่าย</th>
                    <th>จำนวนเงิน</th>
                    <th>เลขที่ใบเสร็จ</th>
                    <th>วิธีชำระ</th>
                    <th>ผู้บันทึก</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
            <?php $i = 1; while ($row = $payments->fetch_assoc()): ?>
                <tr class="<?php echo $row['cancelled_at'] ? 'text-muted' : ''; ?>">
                    <td align="center"><?php echo $i++; ?></td>
                    <td align="center"><?php echo debt_h($row['payment_date']); ?></td>
                    <td align="right"><?php echo debt_money($row['payment_amount']); ?></td>
                    <td align="center"><?php echo debt_h($row['receipt_no']); ?></td>
                    <td align="center"><?php echo debt_h($row['payment_method']); ?></td>
                    <td align="center"><?php echo debt_h($row['created_by']); ?></td>
                    <td align="center"><?php echo $row['cancelled_at'] ? 'ยกเลิก' : 'ปกติ'; ?></td>
                    <td align="center">
                        <?php if (!$row['cancelled_at'] && $ack['status'] !== 'CANCELLED'): ?>
                            <form method="post" onsubmit="return confirm('ยืนยันยกเลิกรายการชำระเงินนี้?');" style="display:inline">
                                <input type="hidden" name="cancel_payment_id" value="<?php echo (int)$row['id']; ?>">
                                <input type="hidden" name="cancel_reason" value="cancel from view">
                                <button type="submit" class="btn btn-sm btn-outline-danger">ยกเลิก</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php if ($ack['status'] !== 'CANCELLED'): ?>
    <div class="debt-panel debt-danger-panel">
        <form method="post" onsubmit="return confirm('ยืนยันยกเลิกเอกสารนี้?');">
            <input type="hidden" name="cancel_ack" value="1">
            <div class="debt-upload-inline">
                <div class="debt-field">
                    <label>เหตุผลการยกเลิกเอกสาร</label>
                    <input type="text" name="cancel_reason" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-outline-danger">ยกเลิกเอกสาร</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
