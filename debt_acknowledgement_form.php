<?php
session_start();
if (empty($_SESSION["loginname"])) {
    Header("Location: form_login.php");
    exit;
}
include('condb.php');
include('debt_acknowledgement_lib.php');

$message = '';
$error = '';
$hn = debt_normalize_hn(!empty($_GET['hn']) ? $_GET['hn'] : (!empty($_POST['hn']) ? $_POST['hn'] : ''));
$patient = $hn !== '' ? debt_get_patient($condb, $hn) : null;
$items = $hn !== '' ? debt_get_outstanding_items($condb, $hn) : array();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['save_ack'])) {
    $hn = debt_normalize_hn($_POST['hn']);
    $ack_date = !empty($_POST['acknowledged_date']) ? $_POST['acknowledged_date'] : date('Y-m-d');
    $ack_amount = (float)str_replace(',', '', $_POST['acknowledged_amount']);
    $note = trim($_POST['note']);
    $selected = !empty($_POST['selected_items']) ? $_POST['selected_items'] : array();
    $patient_name = !empty($_POST['patient_name']) ? $_POST['patient_name'] : '';
    $citizen_id = !empty($_POST['citizen_id']) ? $_POST['citizen_id'] : '';

    if ($hn === '') {
        $error = 'กรุณาระบุ HN';
    } elseif ($ack_amount <= 0) {
        $error = 'จำนวนเงินที่ยอมรับต้องมากกว่า 0';
    } elseif (count($selected) === 0) {
        $error = 'กรุณาเลือกรายการบิลอย่างน้อย 1 รายการ';
    } else {
        $document_file_path = debt_upload_document('document_file', $error);
        if ($document_file_path === false) {
            $items = $hn !== '' ? debt_get_outstanding_items($condb, $hn) : array();
        } else {
        $condbx->begin_transaction();
        try {
            $document_no = debt_document_no($condbx);
            $created_by = !empty($_SESSION['loginname']) ? $_SESSION['loginname'] : '';
            $stmt = $condbx->prepare("INSERT INTO debt_acknowledgements (document_no, hn, patient_name, citizen_id, acknowledged_date, acknowledged_amount, note, document_file_path, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param('sssssdsss', $document_no, $hn, $patient_name, $citizen_id, $ack_date, $ack_amount, $note, $document_file_path, $created_by);
            $stmt->execute();
            $ack_id = $stmt->insert_id;
            $stmt->close();

            $item_stmt = $condbx->prepare("INSERT INTO debt_acknowledgement_items (acknowledgement_id, finance_number, vn, an, hn, patient_type, bill_date, original_amount, accepted_amount) VALUES (?,?,?,?,?,?,?,?,?)");
            foreach ($selected as $idx) {
                $finance_number = $_POST['item_finance_number'][$idx];
                $vn = $_POST['item_vn'][$idx];
                $patient_type = $_POST['item_patient_type'][$idx];
                $an = ($patient_type === 'IPD') ? $vn : null;
                $bill_date = $_POST['item_bill_date'][$idx];
                $original_amount = (float)$_POST['item_money'][$idx];
                $accepted_amount = $original_amount;
                $item_stmt->bind_param('issssssdd', $ack_id, $finance_number, $vn, $an, $hn, $patient_type, $bill_date, $original_amount, $accepted_amount);
                $item_stmt->execute();
            }
            $item_stmt->close();
            $condbx->commit();
            Header("Location: debt_acknowledgement_view.php?id=" . $ack_id);
            exit;
        } catch (Exception $e) {
            $condbx->rollback();
            if (!empty($document_file_path) && is_file(__DIR__ . DIRECTORY_SEPARATOR . $document_file_path)) {
                unlink(__DIR__ . DIRECTORY_SEPARATOR . $document_file_path);
            }
            $error = 'ไม่สามารถบันทึกข้อมูลได้: ' . $e->getMessage();
        }
        }
    }
}

if (!$patient && $hn !== '') {
    $patient = array('hn' => $hn, 'cid' => '', 'patient_name' => '');
}

$prefill_vn = !empty($_GET['vn']) ? $_GET['vn'] : '';
$prefill_finance = !empty($_GET['finance_number']) ? $_GET['finance_number'] : '';
$prefill_money = !empty($_GET['money']) ? (float)$_GET['money'] : 0;
$default_amount = 0;
foreach ($items as $row) {
    if ($prefill_vn !== '' && $row['vn'] == $prefill_vn) {
        $default_amount += (float)$row['money'];
    }
}
if ($default_amount <= 0 && $prefill_money > 0) {
    $default_amount = $prefill_money;
}
$items_total = 0;
foreach ($items as $row) {
    $items_total += (float)$row['money'];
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
function recalcAmount() {
    var total = 0;
    var count = 0;
    document.querySelectorAll('.item-check:checked').forEach(function (checkbox) {
        total += parseFloat(checkbox.getAttribute('data-money')) || 0;
        count++;
    });
    var amount = document.getElementById('acknowledged_amount');
    if (amount) {
        amount.value = total.toFixed(2);
    }
    var selectedCount = document.getElementById('selected_count');
    var selectedTotal = document.getElementById('selected_total');
    if (selectedCount) {
        selectedCount.textContent = count.toLocaleString('th-TH');
    }
    if (selectedTotal) {
        selectedTotal.textContent = total.toLocaleString('th-TH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
}
document.addEventListener('DOMContentLoaded', recalcAmount);
</script>
</head>
<body>
<?php include('sidebar.php'); ?>
<div class="main-content debt-page">
    <div class="debt-header">
        <h1 class="debt-header-title">สร้างเอกสารยอมรับสภาพหนี้</h1>
        <div class="debt-header-subtitle">ตรวจข้อมูลคนไข้ เลือกรายการค้างชำระ และแนบเอกสารที่คนไข้เซ็นรับทราบ</div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo debt_h($error); ?></div><?php endif; ?>

    <form method="get" class="debt-panel debt-search">
        <div class="debt-field">
            <label>ค้นหา HN</label>
            <input type="text" name="hn" value="<?php echo debt_h($hn); ?>" class="form-control" style="width:180px" placeholder="ระบุ HN">
        </div>
        <button type="submit" class="btn btn-debt-primary">ค้นหา</button>
    </form>

    <form method="post" class="debt-panel" enctype="multipart/form-data">
        <input type="hidden" name="save_ack" value="1">
        <div class="debt-panel-title">ข้อมูลเอกสาร</div>
        <div class="debt-grid">
            <div class="debt-field">
                <label>HN</label>
                <input type="text" name="hn" value="<?php echo debt_h($hn); ?>" class="form-control" required>
            </div>
            <div class="debt-field">
                <label>ชื่อคนไข้</label>
                <input type="text" name="patient_name" value="<?php echo debt_h($patient ? $patient['patient_name'] : ''); ?>" class="form-control">
            </div>
            <div class="debt-field">
                <label>เลขบัตรประชาชน</label>
                <input type="text" name="citizen_id" value="<?php echo debt_h($patient ? $patient['cid'] : ''); ?>" class="form-control">
            </div>
            <div class="debt-field">
                <label>วันที่ยอมรับ</label>
                <input type="date" name="acknowledged_date" value="<?php echo date('Y-m-d'); ?>" class="form-control" required>
            </div>
            <div class="debt-field">
                <label>ยอดยอมรับ</label>
                <input type="number" step="0.01" name="acknowledged_amount" id="acknowledged_amount" value="<?php echo number_format($default_amount, 2, '.', ''); ?>" class="form-control text-right" required>
            </div>
        </div>
        <div class="debt-note-grid">
            <div class="debt-field">
                <label>หมายเหตุ</label>
                <textarea name="note" class="form-control" rows="2" placeholder="บันทึกข้อมูลเพิ่มเติม เช่น เงื่อนไขการชำระ หรือผู้ประสานงาน"></textarea>
            </div>
            <div class="debt-field debt-upload">
                <label>เอกสารที่คนไข้เซ็นรับทราบ</label>
                <input type="file" name="document_file" accept=".pdf,.jpg,.jpeg,.png">
                <div class="debt-help">รองรับ PDF, JPG, JPEG, PNG ขนาดไม่เกิน 10 MB</div>
            </div>
        </div>

        <div class="mt-3">
            <div class="debt-panel-title">รายการค้างชำระ</div>
            <div class="debt-summary-row">
                <div class="debt-stat">
                    <div class="debt-stat-label">จำนวนรายการทั้งหมด</div>
                    <div class="debt-stat-value"><?php echo number_format(count($items)); ?></div>
                </div>
                <div class="debt-stat">
                    <div class="debt-stat-label">ยอดค้างรวม</div>
                    <div class="debt-stat-value"><?php echo debt_money($items_total); ?></div>
                </div>
                <div class="debt-stat">
                    <div class="debt-stat-label">ยอดที่เลือก</div>
                    <div class="debt-stat-value amount-strong"><span id="selected_total">0.00</span></div>
                </div>
            </div>
            <div class="debt-table-wrap">
            <table class="table table-bordered debt-table">
                <thead>
                    <tr>
                        <th>เลือก</th>
                        <th>วันที่บิล</th>
                        <th>HN</th>
                        <th>VN/AN</th>
                        <th>ประเภท</th>
                        <th>สิทธิ</th>
                        <th>ยอดเงิน</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($items) === 0): ?>
                    <tr><td colspan="7" align="center" class="text-muted">ไม่พบรายการค้างชำระของ HN นี้</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $idx => $row): ?>
                    <?php $checked = ($prefill_vn !== '' && $row['vn'] == $prefill_vn) || ($prefill_finance !== '' && $row['finance_number'] == $prefill_finance); ?>
                    <tr>
                        <td align="center">
                            <input type="checkbox" class="item-check" name="selected_items[]" value="<?php echo $idx; ?>" data-money="<?php echo debt_h($row['money']); ?>" <?php echo $checked ? 'checked' : ''; ?> onchange="recalcAmount()">
                            <input type="hidden" name="item_finance_number[<?php echo $idx; ?>]" value="<?php echo debt_h($row['finance_number']); ?>">
                            <input type="hidden" name="item_vn[<?php echo $idx; ?>]" value="<?php echo debt_h($row['vn']); ?>">
                            <input type="hidden" name="item_patient_type[<?php echo $idx; ?>]" value="<?php echo debt_h($row['patient_type']); ?>">
                            <input type="hidden" name="item_bill_date[<?php echo $idx; ?>]" value="<?php echo debt_h($row['money_date']); ?>">
                            <input type="hidden" name="item_money[<?php echo $idx; ?>]" value="<?php echo debt_h($row['money']); ?>">
                        </td>
                        <td align="center"><?php echo debt_h($row['money_date']); ?></td>
                        <td align="center"><?php echo debt_h($row['hn']); ?></td>
                        <td align="center"><?php echo debt_h($row['vn']); ?></td>
                        <td align="center"><span class="debt-type-badge <?php echo $row['patient_type'] === 'IPD' ? 'debt-type-ipd' : 'debt-type-opd'; ?>"><?php echo debt_h($row['patient_type']); ?></span></td>
                        <td><?php echo debt_h($row['pttype_name']); ?></td>
                        <td align="right"><?php echo debt_money($row['money']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="debt-actions">
            <a class="btn btn-debt-ghost" href="debt_acknowledgement_list.php">กลับ</a>
            <button type="submit" class="btn btn-debt-primary">บันทึกเอกสาร</button>
        </div>
    </form>
</div>
</body>
</html>
