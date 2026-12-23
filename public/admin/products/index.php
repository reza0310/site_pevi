<?php

$ROOT = dirname(__DIR__, 3);

require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';

check_authorization([Roles::ADMIN, Roles::MOD, Roles::VIEW]);

echo(addheader(file_get_contents('page.html'), 'uno'));

?>
