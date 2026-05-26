<?php 
session_start();

if(isset($_POST['username'])) {

    include("condb.php");

    $username = mysqli_real_escape_string($condb, $_POST['username']);
    $password = mysqli_real_escape_string($condb, $_POST['password']);
    $hashed_password = md5($password);

    $sql = "
        SELECT 
            o.loginname, o.passweb, o.name, o.entryposition, o.account_disable,
            o.doctorcode, d.cid
        FROM opduser o
        INNER JOIN doctor d ON d.`code` = o.doctorcode
        WHERE o.loginname = ?
        AND o.passweb = ?
    ";

    $stmt = mysqli_prepare($condb, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $username, $hashed_password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($result) == 1) {

        $row = mysqli_fetch_array($result);

        $_SESSION["loginname"] = $row["loginname"];
        $_SESSION["passweb"]   = $row["passweb"];
        $_SESSION["name"]      = $row["name"];
        $_SESSION["entryposition"] = $row["entryposition"];
        $_SESSION["account_disable"] = $row["account_disable"];
        $_SESSION["doctorcode"] = $row["doctorcode"];
        $_SESSION["cid"]        = $row["cid"];

        // --- ตรวจสอบ person_confirm ---
        $sql_person_confirm = "
            SELECT citizen_id AS person_confirm_cid
            FROM person_confirm
            WHERE citizen_id = '" . $_SESSION["cid"] . "'
        ";

        $result_person = mysqli_query($condbx, $sql_person_confirm);
        $row_person = mysqli_fetch_assoc($result_person);

        // ป้องกัน error ถ้า query ว่าง
        $person_confirm_cid = $row_person["person_confirm_cid"] ?? null;
		
	if (empty($_SESSION["cid"])) {
    // ถ้า cid ว่าง
    echo "<script>
        alert('บัญชี HOSxP ของคุณไม่มีเลขประชาชน กรุณาติดต่อแผนกสุขภาพดิจิทัล เพื่อยืนยันตัวตนใช้ระบบ');
        window.history.back();
    </script>";
    exit();
	}
        // --- เช็คสิทธิ์ ---
        if ($_SESSION["loginname"] === 'tye' || $_SESSION["loginname"] === 'san' || $_SESSION["loginname"] === 'non-ssk' || $_SESSION["loginname"] === 'imax' || $_SESSION["loginname"] === 'admin' || $_SESSION["loginname"] === 'admin9' || $person_confirm_cid == $_SESSION["cid"]) {

            // --- Log ---
            if(!empty($_SESSION["loginname"])) {
                $ip = $_SERVER['REMOTE_ADDR'];
                $hostname = gethostbyaddr($_SERVER['REMOTE_ADDR']);
                $name = $_SESSION["name"].' '.'Graph';
                $loginname = $_SESSION["loginname"];

                $sqlx = "
                    INSERT INTO report_hosxp_online_log_login (loginname, name, ip, hostname)
                    VALUES ('$loginname', '$name', '$ip', '$hostname')
                ";
                mysqli_query($condbx, $sqlx);
                mysqli_close($condbx);
            }

            header("Location: pay_bills.php");
            exit();

        } else {
            echo "<script>
                alert('บัญชีของคุณยังไม่ได้ยืนยันตัวตนใช้ระบบ กรุณาติดต่อแผนกสุขภาพดิจิทัลยืนยันตัวตน');
                window.history.back();
            </script>";
            exit();
        }

    } else {
        echo "<script>
            alert('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            window.history.back();
        </script>";
        exit();
    }

} else {
    header("Location: form_login.php");
    exit();
}
?>
