<?php
$ROOT = dirname(__DIR__, 2);
$mailer = new SmtpMailer(DB_HOST, DB_NAME, DB_USER, DB_PASS);
?>