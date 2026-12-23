<?php

$ROOT = dirname(__DIR__, 4);

require_once $ROOT.'/config/creds.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';
require_once $ROOT.'/includes/product_manager.php';

check_authorization([Roles::ADMIN, Roles::MOD]);

$db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);
$product_manager = new ProductManager($db);

$data = json_read();

$result = $product_manager->update_product_stock(
    $product_id = $data['id'],
    $delta = $data['delta'],
);

if (!$result) {
    json_error("Failed to update database entry");
}

$new_stock = $product_manager->get_product_stock($data['id']);

json_reply([
    "id" => $data['id'],
    "stock" => $new_stock,
], 200);

?>
