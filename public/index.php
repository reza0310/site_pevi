<?php
require_once dirname(__DIR__, 1) . '/includes/utils.php';

$cards = '';
$cards .= file_get_contents('produit/fiches/elementalis.html');
$cards .= file_get_contents('produit/fiches/pistes.html');

$page = file_get_contents('page.html');
$page = str_replace('%cards%', $cards, $page);

echo(addheader($page, 'uno'));
?>
