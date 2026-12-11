<?php
require_once dirname(__DIR__, 3) . '/includes/utils.php';
check_connection(["view", "mod", "admin", "SUPER_FULL_OMEGA_ADMIN_ULTRA_BADASS"]);
echo(addheader(file_get_contents('page.html'), 'uno'));
?>