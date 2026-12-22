<?php

$ROOT = dirname(__DIR__, 4);

require_once $ROOT.'/config/creds.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';
require_once $ROOT.'/includes/product_manager.php';

check_authorization([Roles::ADMIN]);

$db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);
$product_manager = new ProductManager($db);

$data = json_read();

$result = $product_manager->update_product_price(
    $product_id = $data['id'],
    $new_unit = DEFAULT_MONETARY_UNIT,
    $new_price = $data['price'],
);

if (!$result) {
    json_error("Failed to update database entry");
}

json_reply([
    "id" => $data['id'],
    "price" => [
        "amount" => $data['price'],
        "unit" => DEFAULT_MONETARY_UNIT,
    ],
], 200);

?>
