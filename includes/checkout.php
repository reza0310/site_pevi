<?php

require_once __DIR__ . '/shipping.php';

class CheckoutValidationException extends RuntimeException {
    public function __construct($message, $code = 0) {
        return parent::__construct($message, $code);
    }
}

function check_structure($data) {

}

function validate_email($email) {

}

function validate_address($address) {
    
}

function validate_product($product) {

}

function validate_products($products) {

}

function validate_order($data) {

}

?>
