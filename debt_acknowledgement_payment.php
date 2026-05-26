<?php
session_start();
if (empty($_SESSION["loginname"])) {
    Header("Location: form_login.php");
    exit;
}
include('condb.php');
include('debt_acknowledgement_lib.php');

$id = !empty($_GET['id']) ? (int)$_GET['id'] : (!empty($_POST['id']) ? (int)$_POST['id'] : 0);
$ack = debt_get_acknowledgement($condbx, $id);
if (!$ack) {
    die('ไม่พบเอกสาร');
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_date = !empty($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d');
    $payment_amount = (float)str_replace(',', '', $_POST['payment_amount']);
    $receipt_no = trim($_POST['receipt_no']);
    $payment_method = trim($_POST['payment_method']);
    $note = trim($_POST['note']);
    $created_by = !empty($_SESSION['loginname']) ? $_SESSION['loginname'] : '';

    if ($ack['status'] === 'CANCELLED') {
        $error = 'เอกสารถูกยกเลิกแล้ว ไม่สามารถรับชำระได้';
    } elseif ($payment_amount <= 0) {
        $error = 'จำนวนเงินที่จ่ายต้องมากกว่า 0';
    } elseif ($payment_amount > ((float)$ack['balance_amount'] + 0.009)) {
        $error = 'จำนวนเงินที่จ่ายเกินยอดคงเหลือ';
    } else {
        $stmt = $condbx->prepare("INSERT INTO debt_acknowledgement_payments (acknowledgement_id, payment_date, payment_amount, receipt_no, payment_method, note, created_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('isdssss', $id, $payment_date, $payment_amount, $receipt_no, $payment_method, $note, $created_by);
        $stmt->execute();
        $stmt->close();
        debt_update_status($condbx, $id);
        Header("Location: debt_acknowledgement_view.php?id=$id");
        exit;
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
<link rel="stylesheet" href="css/debt_acknowledgement.css">
<script>
function fillBalance() {
    var input = document.getElementById('payment_amount');
    if (input) {
        input.value = '<?php echo number_format((float)$ack['balance_amount'], 2, '.', ''); ?>';
        input.focus();
    }
}
</script>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content debt-page">
    <div class="debt-header">
        <div class="debt-title-actions">
            <div>
                <h1 class="debt-header-title">รับชำระเงินตามเอกสารยอมรับสภาพหนี้</h1>
                <div class="debt-header-subtitle">เลขที่เอกสาร: <b><?php echo debt_h($ack['document_no']); ?></b> | HN: <b><?php echo debt_h($ack['hn']); ?></b> | <?php echo debt_h($ack['patient_name']); ?></div>
            </div>
            <div class="debt-actions">
                <a href="debt_acknowledgement_view.php?id=<?php echo $id; ?>" class="btn btn-debt-ghost">กลับรายละเอียด</a>
            </div>
        </div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo debt_h($error); ?></div><?php endif; ?>

    <div class="debt-summary-row">
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดยอมรับ</div>
            <div class="debt-stat-value amount-strong"><?php echo debt_money($ack['acknowledged_amount']); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">จ่ายแล้ว</div>
            <div class="debt-stat-value text-success"><?php echo debt_money($ack['total_paid']); ?></div>
        </div>
        <div class="debt-stat">
            <div class="debt-stat-label">ยอดคงเหลือที่รับได้</div>
            <div class="debt-stat-value text-danger"><?php echo debt_money($ack['balance_amount']); ?></div>
        </div>
    </div>

    <div class="debt-panel">
        <div class="debt-panel-title">ข้อมูลการชำระเงิน</div>
        <form method="post">
            <input type="hidden" name="id" value="<?php echo $id; ?>">
            <div class="debt-payment-layout">
                <div>
                    <div class="debt-payment-grid">
                        <div class="debt-field">
                            <label>วันที่จ่ายเงิน</label>
                            <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
                        </div>
                        <div class="debt-field debt-payment-amount">
                            <label>จำนวนเงิน</label>
                            <input type="number" step="0.01" max="<?php echo debt_h($ack['balance_amount']); ?>" name="payment_amount" id="payment_amount" class="form-control text-right" required>
                            <button type="button" class="btn btn-sm btn-outline-secondary debt-fill-balance" onclick="fillBalance()">เต็มยอด</button>
                        </div>
                        <div class="debt-field">
                            <label>เลขที่ใบเสร็จ</label>
                            <input type="text" name="receipt_no" class="form-control" placeholder="ระบุถ้ามี">
                        </div>
                        <div class="debt-field">
                            <label>วิธีชำระ</label>
                            <select name="payment_method" class="form-control">
                                <option value="">ไม่ระบุ</option>
                                <option value="เงินสด">เงินสด</option>
                                <option value="โอนเงิน">โอนเงิน</option>
                                <option value="บัตร">บัตร</option>
                                <option value="อื่นๆ">อื่นๆ</option>
                            </select>
                        </div>
                    </div>
                    <div class="debt-field mt-3">
                        <label>หมายเหตุ</label>
                        <textarea name="note" class="form-control" rows="3" placeholder="บันทึกข้อมูลเพิ่มเติม เช่น ช่องทางโอน หรือผู้รับชำระ"></textarea>
                    </div>
                </div>
                <div class="debt-side-note">
                    <div class="debt-side-note-title">ช่วยตรวจสอบก่อนบันทึก</div>
                    <ul>
                        <li>จำนวนเงินต้องไม่เกินยอดคงเหลือ</li>
                        <li>ถ้าชำระครบ ระบบจะเปลี่ยนสถานะเป็นจ่ายครบแล้ว</li>
                        <li>เลขที่ใบเสร็จช่วยให้ตรวจสอบย้อนหลังได้ง่ายขึ้น</li>
                    </ul>
                </div>
            </div>
            <div class="debt-actions">
                <a href="debt_acknowledgement_view.php?id=<?php echo $id; ?>" class="btn btn-debt-ghost">กลับ</a>
                <button type="submit" class="btn btn-success">บันทึกรับชำระ</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
