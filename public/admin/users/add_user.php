<?php
$ROOT = dirname(__DIR__, 3);
require_once $ROOT.'/config/creds.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';

// IMPORTANT: Only super_full_omega_admin_ultra_badass can access this endpoint
check_authorization([]);

$db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);

$db->get_pdo()->beginTransaction();

try {
    $sql = "INSERT INTO accounts (login, hash, role) VALUES (:login, :hash, :role)";

    $stmt = $db->get_pdo()->prepare($sql);
    $stmt->execute(['login' => $_POST["id"], 'hash' => password_hash($_POST["pass"], PASSWORD_DEFAULT), 'role' => $_POST["role"]]);
    $db->get_pdo()->commit();
} catch (Exception $e) {
    $db->get_pdo()->rollBack();
    throw $e;
}

header("Location: /admin/users"); // Automatically set exit code to 302 if exit code has not already been set
?>