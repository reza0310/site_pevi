<?php
$ROOT = dirname(__DIR__, 3);
require_once $ROOT.'/config/creds.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';

$db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);

if (ADMIN_ENABLE && $_POST["id"] === ADMIN_USERNAME && $_POST["pass"] === ADMIN_PASSWORD) {
    $db->init_database();
    session_start();
    $_SESSION["role"] = "super_full_omega_admin_ultra_badass";
    header("Location: /admin/users"); // Automatically set exit code to 302 if exit code has not already been set
    exit;
}

//$db->get_pdo()->beginTransaction();

//try {
$sql = "SELECT * FROM accounts WHERE login = :login";

$stmt = $db->get_pdo()->prepare($sql);
$stmt->execute(['login' => $_POST["id"]]);
$res = $stmt->fetch();

if ($res == null || !password_verify($_POST["pass"], $res[2])) {
	raw_error(403);
} else {
    session_start();
    if (isset($_SESSION["role"])) {
        unset($_SESSION["role"]);
    }
    $_SESSION["role"] = $res[3];
    header("Location: /admin/hub"); // Automatically set exit code to 302 if exit code has not already been set
    exit;
}
//$this->pdo->commit();
/*} catch (Exception $e) {
    $this->pdo->rollBack();
    throw $e;
}*/
?>