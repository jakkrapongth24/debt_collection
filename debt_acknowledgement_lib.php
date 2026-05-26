<?php
function debt_h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function debt_normalize_hn($hn) {
    $hn = preg_replace('/\D/', '', (string)$hn);
    if ($hn === '') {
        return '';
    }
    return str_pad($hn, 7, '0', STR_PAD_LEFT);
}

function debt_money($amount) {
    return number_format((float)$amount, 2);
}

function debt_document_no($condbx) {
    $prefix = 'ACK' . date('Ymd') . '-';
    $sql = "SELECT document_no FROM debt_acknowledgements WHERE document_no LIKE '" . $condbx->real_escape_string($prefix) . "%' ORDER BY document_no DESC LIMIT 1";
    $result = $condbx->query($sql);
    $next = 1;
    if ($result && $row = $result->fetch_assoc()) {
        $last = (int)substr($row['document_no'], strlen($prefix));
        $next = $last + 1;
    }
    return $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);
}

function debt_payment_total($condbx, $acknowledgement_id) {
    $id = (int)$acknowledgement_id;
    $result = $condbx->query("SELECT COALESCE(SUM(payment_amount),0) AS total_paid FROM debt_acknowledgement_payments WHERE acknowledgement_id = $id AND cancelled_at IS NULL");
    if ($result && $row = $result->fetch_assoc()) {
        return (float)$row['total_paid'];
    }
    return 0.00;
}

function debt_update_status($condbx, $acknowledgement_id) {
    $id = (int)$acknowledgement_id;
    $result = $condbx->query("SELECT acknowledged_amount, status FROM debt_acknowledgements WHERE id = $id LIMIT 1");
    if (!$result || !$row = $result->fetch_assoc()) {
        return;
    }
    if ($row['status'] === 'CANCELLED') {
        return;
    }
    $paid = debt_payment_total($condbx, $id);
    $new_status = ($paid >= (float)$row['acknowledged_amount']) ? 'PAID' : 'ACTIVE';
    $condbx->query("UPDATE debt_acknowledgements SET status = '$new_status', updated_at = NOW() WHERE id = $id");
}

function debt_get_acknowledgement($condbx, $acknowledgement_id) {
    $id = (int)$acknowledgement_id;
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
        WHERE a.id = $id
        LIMIT 1
    ";
    $result = $condbx->query($sql);
    if ($result) {
        return $result->fetch_assoc();
    }
    return null;
}

function debt_get_patient($condb, $hn) {
    $hn = $condb->real_escape_string(debt_normalize_hn($hn));
    if ($hn === '') {
        return null;
    }
    $sql = "SELECT hn, cid, CONCAT(pname, fname, '  ', lname) AS patient_name FROM patient WHERE hn = '$hn' LIMIT 1";
    $result = $condb->query($sql);
    if ($result) {
        return $result->fetch_assoc();
    }
    return null;
}

function debt_get_outstanding_items($condb, $hn) {
    $hn = $condb->real_escape_string(debt_normalize_hn($hn));
    if ($hn === '') {
        return array();
    }
    $sql = "
        SELECT finance_number, vn, hn, ptname, pttype_name, money, money_date, patient_type
        FROM (
            SELECT r.finance_number,
                   o.vn,
                   p.hn,
                   CONCAT(p.pname, p.fname, '  ', p.lname) AS ptname,
                   t.name AS pttype_name,
                   r.bill_amount AS money,
                   DATE(r.bill_date_time) AS money_date,
                   'OPD' AS patient_type
            FROM rcpt_print r
            LEFT JOIN patient p ON p.hn = r.hn
            INNER JOIN ovst o ON o.vn = r.vn
            LEFT JOIN pttype t ON t.pttype = o.pttype
            WHERE r.hn = '$hn'
              AND (r.status IS NULL OR r.status <> 'ABORT')
              AND r.rcpno IS NULL

            UNION

            SELECT r.finance_number,
                   o.an AS vn,
                   r.hn,
                   CONCAT(p.pname, p.fname, '  ', p.lname) AS ptname,
                   t.name AS pttype_name,
                   r.bill_amount AS money,
                   DATE(r.bill_date_time) AS money_date,
                   'IPD' AS patient_type
            FROM rcpt_print r
            LEFT JOIN patient p ON p.hn = r.hn
            INNER JOIN ipt o ON o.an = r.vn
            LEFT JOIN pttype t ON t.pttype = o.pttype
            WHERE r.hn = '$hn'
              AND (r.status IS NULL OR r.status <> 'ABORT')

            UNION

            SELECT r.finance_number,
                   o.vn,
                   r.hn,
                   CONCAT(p.pname, p.fname, '  ', p.lname) AS ptname,
                   t.name AS pttype_name,
                   r.amount AS money,
                   r.receive_money_date AS money_date,
                   'OPD' AS patient_type
            FROM rcpt_arrear r
            LEFT JOIN ovst o ON o.vn = r.vn
            LEFT JOIN patient p ON p.hn = r.hn
            LEFT JOIN pttype t ON t.pttype = o.pttype
            WHERE r.hn = '$hn'
              AND r.paid = 'N'

            UNION

            SELECT r.finance_number,
                   o.vn,
                   p.hn,
                   CONCAT(p.pname, p.fname, '  ', p.lname) AS ptname,
                   t.name AS pttype_name,
                   v.paid_money AS money,
                   DATE(r.bill_date_time) AS money_date,
                   'OPD' AS patient_type
            FROM vn_stat v
            LEFT JOIN ovst o ON o.vn = v.vn
            LEFT JOIN patient p ON p.hn = v.hn
            LEFT JOIN pttype t ON t.pttype = v.pttype
            LEFT JOIN rcpt_print r ON r.vn = v.vn
            WHERE v.hn = '$hn'
              AND (v.paid_money > 0 AND v.rcpt_money = 0 AND v.remain_money = 0)
              AND r.rcpno IS NULL
        ) cc
        ORDER BY money_date, vn
    ";
    $items = array();
    $result = $condb->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
    return $items;
}

function debt_status_label($status) {
    if ($status === 'PAID') {
        return 'จ่ายครบแล้ว';
    }
    if ($status === 'CANCELLED') {
        return 'ยกเลิก';
    }
    return 'กำลังผ่อนชำระ';
}

function debt_status_class($status) {
    if ($status === 'PAID') {
        return 'success';
    }
    if ($status === 'CANCELLED') {
        return 'secondary';
    }
    return 'warning';
}

function debt_upload_document($field_name, &$error_message) {
    if (empty($_FILES[$field_name]) || $_FILES[$field_name]['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    $file = $_FILES[$field_name];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_message = 'ไม่สามารถอัปโหลดไฟล์เอกสารได้';
        return false;
    }

    $max_size = 10 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        $error_message = 'ไฟล์เอกสารต้องมีขนาดไม่เกิน 10 MB';
        return false;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = array('pdf', 'jpg', 'jpeg', 'png');
    if (!in_array($ext, $allowed_ext)) {
        $error_message = 'รองรับเฉพาะไฟล์ PDF, JPG, JPEG, PNG';
        return false;
    }

    $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'debt_acknowledgements';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0775, true)) {
        $error_message = 'ไม่สามารถสร้างโฟลเดอร์เก็บเอกสารได้';
        return false;
    }

    $filename = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target = $upload_dir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $error_message = 'ไม่สามารถบันทึกไฟล์เอกสารได้';
        return false;
    }

    return 'uploads/debt_acknowledgements/' . $filename;
}
?>
