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

$id = $product_manager->create_product(
    $id = $data['id'],
    $price_unit = DEFAULT_MONETARY_UNIT,
    $price_amount = $data['price'],
    $stock = $data['stock'],
    $state = $data['state'],
);

if ($id === null) {
    json_error("Failed to create new database entry");
}

json_reply([
    "id" => $id,
    "price" => [
        "unit" => DEFAULT_MONETARY_UNIT,
        "amount" => $data['price'],
    ],
    "stock" => $data['stock'],
    "state" => $data['state'],
], 200);

?>
