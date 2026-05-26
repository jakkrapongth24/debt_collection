<meta charset="utf-8">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
.layout{
    display:flex;
}

.sidebar{
    width:200px;
    min-width:200px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#fff;
    border-right:1px solid #e0e0e0;
    z-index:1000;
    padding-left: 10px;
}
.sidebar-title{
    margin-top: 5px;
}
.sidebar-footer {
    position: absolute;
    bottom: 10px;
    left: 0;
    width: 100%;
    text-align: center;
}
.sidebar-footer img {
    max-width: 80px;
    height: auto;
    display: inline-block;
}
.sidebar-footer div {
    font-size: 12px;
    color: #888;
    margin-top: 2px;
}

/* Footer main content */
.footer {
    background: #f0f2f5;
    text-align: center;
    padding: 10px 0;
    position: fixed;
    bottom: 0;
    left: 200px;
    width: calc(100% - 200px);
    border-top: 1px solid #e0e0e0;
    font-size: 14px;
    color: #555;
    z-index: 500;
}

/* Main content */
.main-content {
    margin-left: 200px;
    padding: 10px;
    padding-bottom: 50px;
    width: calc(100% - 200px);
    overflow-x: hidden;
}

/* Menu */
.menu{
    list-style:none;
    padding:0;
    margin:0;
}

.menu a{
    display:flex;
    align-items:center;
    gap:10px;
    padding:10px 12px;
    text-decoration:none;
    color:#333;
    border-radius:6px;
}

.menu a:hover{
    background:#f0f2f5;
}

.menu-header{
    font-size:12px;
    color:#888;
    margin:15px 0 5px;
}

.menu li {
    position: relative;
    margin: 2px 0;
}

.menu li a {
    display: block;
    padding: 10px 12px;
    line-height: 1.5;
    text-decoration: none;
    color: #333;
}

.menu li.has-submenu {
    padding: 10px 12px;
}

/* Submenu นุ่ม ๆ */
.menu li .submenu {
    height: 0;
    overflow: hidden;
    transition: height 0.5s ease-in-out;
    padding-left: 20px;
}

/* Submenu items */
.menu li .submenu li a {
    padding: 8px 12px;
    line-height: 1.4;
}

.logout-popup {
    border-radius: 5px !important;
    box-shadow: 0 15px 40px rgba(0,0,0,0.25) !important;
}
.logout-confirm,
.logout-cancel {
    font-size: 16px !important;
    padding: 10px 24px !important;
    border-radius: 5px !important;
}
</style>

<div class="sidebar">
  <div class="sidebar-title">
        <span style="color:#D70000; font-size:16px;"><b>ระบบรายงานทวงหนี้</b></span>
  </div>

  <ul class="menu">
    
    <li><a href="pay_bills.php">💳 ชำระค่าใช้จ่าย</a></li>
    <li class="has-submenu">
        💰 ค้างชำระ
        <ul class="submenu">
            <li><a href="over_bills_all.php">💰 ค้างชำระทั้งหมด</a></li>
            <li><a href="over_bills_hn.php">💰 ค้างชำระ HN</a></li>               
        </ul>
    </li>
    <li><a href="monthly_payment_breakdown.php">📅 ข้อมูลจำแนกรายเดือน</a></li>
    <li class="has-submenu">
        📄 ยอมรับสภาพหนี้
        <ul class="submenu">
            <li><a href="debt_acknowledgement_list.php">รายการเอกสาร</a></li>
            <li><a href="debt_acknowledgement_form.php">สร้างเอกสาร</a></li>
            <li><a href="debt_acknowledgement_report.php">รายงาน</a></li>
        </ul>
    </li>
    <li class="has-submenu">
        🖨️ พิมพ์เอกสาร
        <ul class="submenu">
            <li><a href="rx_hn.php"><img src="image/gg.png" width="15" height="16"> ใบสั่งยา</a></li>
            <li><a href="demand_letter_hn.php"><img src="image/doc.png" width="15" height="16"> ใบทวงหนี้</a></li>
            <li><a href="envelope_order_hn.php"><img src="image/envelope3.png" width="15" height="16"> ซอง</a></li>               
        </ul>
    </li>
    <li><a href="dashboard.php">📊 Dashboard</a></li>

    <?php if (!empty($_SESSION['loginname']) && $_SESSION['loginname'] === 'imax') { ?>
    <li><a href="log_login.php" target="_blank">🕵️‍ ข้อมูลการเข้าระบบ</a></li>
    <?php } ?>

    <li><a href="logout.php" onclick="confirmLogout(event)">🚪 ออกจากระบบ</a></li>
  </ul>

  <!-- ตราโรงพยาบาล -->
  <div class="sidebar-footer">
      <img src="image/logo_hospital.png" alt="ตราโรงพยาบาล">
      <div>โรงพยาบาลบ้านแพง</div>
  </div>
</div>

<!-- Footer ด้านล่างของ main content -->
<div class="footer">
    <font style="font-size:12px;">CopyRight © 2026 ระบบติดตามทวงหนี้ โรงพยาบาลบ้านแพง</font>
</div>

<script>
// Submenu เลื่อนลงนุ่ม ๆ
document.querySelectorAll('.menu li.has-submenu').forEach(function(menu){
    const submenu = menu.querySelector('.submenu');
    
    menu.addEventListener('mouseenter', function() {
        submenu.style.height = submenu.scrollHeight + 'px';
    });

    menu.addEventListener('mouseleave', function() {
        submenu.style.height = '0';
    });
});

// Logout confirm
function confirmLogout(e) {
    e.preventDefault();
    Swal.fire({
        title: '<span style="font-size:28px;font-weight:bold;">ออกจากระบบ</span>',
        html: '<div style="font-size:18px;color:#555;">คุณต้องการออกจากระบบใช่หรือไม่?</div>',
        icon: 'question',
        iconColor: '#d33',
        width: '600px',
        padding: '2em',
        showCancelButton: true,
        confirmButtonText: '🚪 ออกจากระบบ',
        cancelButtonText: '❌ ยกเลิก',
        confirmButtonColor: '#d32f2f',
        cancelButtonColor: '#9e9e9e',
        buttonsStyling: true,
        reverseButtons: true,
        customClass: {
            popup: 'logout-popup',
            confirmButton: 'logout-confirm',
            cancelButton: 'logout-cancel'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'logout.php';
        }
    });
}
</script>
