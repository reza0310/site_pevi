<?php

$ROOT = dirname(__DIR__, 4);

require_once $ROOT.'/config/creds.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';
require_once $ROOT.'/includes/product_manager.php';

check_authorization([Roles::ADMIN, Roles::MOD, Roles::VIEW]);

$db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);
$product_manager = new ProductManager($db);

$products = $product_manager->get_all_products();

if ($products === null) {
    json_error("Failed to retrieve database entries");
}

json_reply([
    "products" => $products,
], 200);

?>
