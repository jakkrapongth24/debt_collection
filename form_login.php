<?php
session_start();
error_reporting(0);
include('condb.php');

$page_title = !empty($title) ? $title : 'ระบบรายงานการเงิน';
$hospital_name = !empty($hos_name) ? $hos_name : 'โรงพยาบาลบ้านแพง';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="shortcut icon" type="image/x-icon" href="image/money.png">
<link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
<style>
* {
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    margin: 0;
    background:
        linear-gradient(120deg, rgba(152, 27, 27, 0.08), rgba(18, 116, 87, 0.08)),
        #f3f5f8;
    color: #253142;
    font-family: "Sarabun", "Segoe UI", Tahoma, sans-serif;
}

.login-shell {
    min-height: 100vh;
    display: grid;
    grid-template-columns: minmax(360px, 0.9fr) minmax(420px, 1.1fr);
}

.brand-panel {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 42px;
    background:
        linear-gradient(rgba(129, 24, 24, 0.82), rgba(80, 18, 18, 0.92)),
        url("image/istockphoto-1443200221-170667a.jpg") center/cover no-repeat;
    color: #ffffff;
}

.brand-panel::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0, 0, 0, 0.05), rgba(0, 0, 0, 0.22));
    pointer-events: none;
}

.brand-content,
.brand-footer {
    position: relative;
    z-index: 1;
}

.brand-logo {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 56px;
}

.brand-logo img {
    width: 58px;
    height: 58px;
    object-fit: contain;
    background: #ffffff;
    border-radius: 50%;
    padding: 6px;
}

.brand-logo span {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.35;
}

.brand-title {
    max-width: 560px;
    font-size: 36px;
    font-weight: 800;
    line-height: 1.25;
    margin: 0 0 16px;
}

.brand-subtitle {
    max-width: 520px;
    color: rgba(255,255,255,0.86);
    font-size: 16px;
    line-height: 1.7;
}

.brand-highlights {
    display: grid;
    gap: 10px;
    margin-top: 28px;
    max-width: 520px;
}

.brand-chip {
    display: flex;
    align-items: center;
    gap: 10px;
    width: fit-content;
    padding: 9px 13px;
    border: 1px solid rgba(255,255,255,0.22);
    border-radius: 999px;
    background: rgba(255,255,255,0.1);
    color: rgba(255,255,255,0.92);
    font-size: 13px;
}

.brand-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #a7f3d0;
}

.brand-footer {
    color: rgba(255,255,255,0.72);
    font-size: 12px;
}

.form-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 36px;
}

.login-card {
    width: min(100%, 460px);
    background: #ffffff;
    border: 1px solid #e4e9f0;
    border-radius: 14px;
    box-shadow: 0 24px 70px rgba(32, 41, 56, 0.12);
    padding: 30px;
}

.login-card-header {
    margin-bottom: 24px;
}

.login-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
    background: #fff1f1;
    border-radius: 14px;
}

.login-icon img {
    width: 30px;
    height: 30px;
    object-fit: contain;
}

.login-title {
    margin: 0;
    color: #9f1d1d;
    font-size: 24px;
    font-weight: 800;
}

.login-description {
    margin: 7px 0 0;
    color: #64748b;
    font-size: 14px;
    line-height: 1.6;
}

.form-group label {
    color: #344256;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 7px;
}

.login-input {
    height: 46px;
    border: 1px solid #d5dce6;
    border-radius: 8px;
    box-shadow: none;
    color: #1f2937;
    font-size: 15px;
    padding: 10px 12px;
}

.login-input:focus {
    border-color: #b73535;
    box-shadow: 0 0 0 3px rgba(183, 53, 53, 0.12);
}

.password-wrap {
    position: relative;
}

.password-wrap .login-input {
    padding-right: 82px;
}

.password-toggle {
    position: absolute;
    right: 8px;
    top: 8px;
    height: 30px;
    padding: 0 10px;
    border: 0;
    border-radius: 6px;
    background: #eef2f7;
    color: #526173;
    cursor: pointer;
    font-size: 12px;
}

.password-toggle:hover {
    background: #e2e8f0;
}

.login-actions {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
    align-items: center;
    margin-top: 22px;
}

.btn-login {
    height: 46px;
    border: 0;
    border-radius: 8px;
    background: #b73535;
    color: #ffffff;
    cursor: pointer;
    font-size: 15px;
    font-weight: 800;
    padding: 0 18px;
    transition: background 0.18s ease, transform 0.18s ease;
}

.btn-login:hover {
    background: #9e2d2d;
    transform: translateY(-1px);
}

.btn-clear {
    height: 46px;
    border: 1px solid #d5dce6;
    border-radius: 8px;
    background: #ffffff;
    color: #526173;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
    padding: 0 16px;
}

.btn-clear:hover {
    background: #f8fafc;
}

.login-note {
    margin-top: 18px;
    padding: 12px;
    border: 1px solid #e7edf4;
    border-radius: 8px;
    background: #f8fafc;
    color: #64748b;
    font-size: 12px;
    line-height: 1.6;
}

.build {
    margin-top: 18px;
    color: #94a3b8;
    font-size: 12px;
    text-align: center;
}

@media (max-width: 920px) {
    .login-shell {
        grid-template-columns: 1fr;
    }

    .brand-panel {
        min-height: 280px;
        padding: 28px;
    }

    .brand-logo {
        margin-bottom: 24px;
    }

    .brand-title {
        font-size: 28px;
    }

    .form-panel {
        padding: 24px;
    }
}

@media (max-width: 520px) {
    .login-card {
        padding: 22px;
    }

    .login-actions {
        grid-template-columns: 1fr;
    }

    .btn-clear {
        width: 100%;
    }
}
</style>
</head>
<body>
<main class="login-shell">
    <section class="brand-panel">
        <div class="brand-content">
            <div class="brand-logo">
                <img src="image/logo_hospital.png" alt="logo">
                <span><?php echo htmlspecialchars($hospital_name, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <h1 class="brand-title"><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <div class="brand-subtitle">
                ระบบสำหรับติดตามรายการค้างชำระ การรับชำระ และเอกสารยอมรับสภาพหนี้ของผู้ป่วย
            </div>
            <div class="brand-highlights">
                <div class="brand-chip"><span class="brand-dot"></span> ตรวจสอบข้อมูลจากบัญชี HOSxP</div>
                <div class="brand-chip"><span class="brand-dot"></span> ใช้งานโดยเจ้าหน้าที่ที่ได้รับสิทธิ์เท่านั้น</div>
            </div>
        </div>
        <div class="brand-footer">Copyright © 2026 <?php echo htmlspecialchars($hospital_name, ENT_QUOTES, 'UTF-8'); ?></div>
    </section>

    <section class="form-panel">
        <form class="login-card" name="frmlogin" method="post" action="login.php" autocomplete="on">
            <div class="login-card-header">
                <div class="login-icon"><img src="image/money.png" alt=""></div>
                <h2 class="login-title">เข้าสู่ระบบ</h2>
                <p class="login-description">กรอกชื่อผู้ใช้และรหัสผ่านเดียวกับ HOSxP เพื่อเข้าใช้งานระบบ</p>
            </div>

            <div class="form-group">
                <label for="username">ชื่อผู้ใช้</label>
                <input class="form-control login-input" type="text" id="username" name="username" placeholder="กรอก username" required autofocus autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">รหัสผ่าน</label>
                <div class="password-wrap">
                    <input class="form-control login-input" type="password" id="password" name="password" placeholder="กรอกรหัสผ่าน" required autocomplete="current-password">
                    <button class="password-toggle" type="button" onclick="togglePassword()">แสดง</button>
                </div>
            </div>

            <div class="login-actions">
                <button type="submit" class="btn-login">เข้าสู่ระบบ</button>
                <button type="reset" class="btn-clear">ล้างข้อมูล</button>
            </div>

            <div class="login-note">
                หากบัญชียังไม่ได้รับสิทธิ์หรือไม่มีเลขบัตรประชาชนใน HOSxP กรุณาติดต่อผู้ดูแลระบบก่อนเข้าใช้งาน
            </div>
        </form>
    </section>
</main>

<script>
function togglePassword() {
    var input = document.getElementById('password');
    var button = document.querySelector('.password-toggle');
    if (!input || !button) {
        return;
    }
    if (input.type === 'password') {
        input.type = 'text';
        button.textContent = 'ซ่อน';
    } else {
        input.type = 'password';
        button.textContent = 'แสดง';
    }
}
</script>
</body>
</html>
