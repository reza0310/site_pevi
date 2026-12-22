<?php

require_once dirname(__DIR__, 3) . '/includes/db.php';
require_once dirname(__DIR__, 3) . '/includes/utils.php';

check_authorization([Roles::VIEW, Roles::MOD, Roles::ADMIN]);

echo(addheader(file_get_contents('page.html'), 'uno'));

?>