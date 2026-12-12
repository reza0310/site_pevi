<?php

require_once __DIR__ . '/shipping.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/product_manager.php';

class ValidationException extends RuntimeException {
    public function __construct($message, $code = 0) {
        return parent::__construct($message, $code);
    }
}

function _normalize_type(string $t): string {
    $t = trim(strtolower($t));

    // En PHP, gettype() retourne 'double' pour les floats : on normalise 'float' -> 'double'
    if ($t === 'float') {
        return 'double';
    }

    if ($t === 'null') {
        return 'NULL';
    }

    return $t;
}

function check_structure(array $data, string $name, array $structure, bool $strict): void {
    $type_aliases = [
        'real'    => ['float', 'double'],
        'numeric' => ['double', 'float', 'integer'],
    ];

    if ($strict) {
        $extra_keys = array_diff_key($data, $structure);
        if (!empty($extra_keys)) {
            $unexpected = implode("', '", array_keys($extra_keys));
            throw new ValidationException("Unexpected key(s) in $name data: '$unexpected'");
        }
    }

    foreach ($structure as $key => $rules) {
        // Rétrocompatibilité : ['id' => 'integer'] ou ['id' => ['integer', 'string']]
        //if (is_string($rules) || array_is_list($rules)) {
        //    $rules = ['type' => $rules];
        //}

        $required = $rules['required'] ?? true;

        // Vérification de l'existence de la clé
        if (!array_key_exists($key, $data)) {
            if ($required) {
                throw new ValidationException("Key '$key' in $name data not found");
            }
            continue;
        }

        $value = $data[$key];
        $actual_type = gettype($value);
        $raw_types = $rules['type'] ?? null;

        // Résolution et vérification des types (supporte string, 'a|b', array et alias)
        if ($raw_types !== null) {
            $requested_types = is_array($raw_types) ? $raw_types : [$raw_types];

            $allowed_types = [];
            foreach ($requested_types as $t) {
                $t = trim($t);
                if (isset($type_aliases[$t])) {
                    $allowed_types = array_merge($allowed_types, $type_aliases[$t]);
                } else {
                    $allowed_types[] = $t;
                }
            }

            $normalized_types = array_unique(array_map('_normalize_type', $allowed_types));

            if (!in_array($actual_type, $normalized_types, true)) {
                $expected_display = implode("' or '", $normalized_types);
                throw new ValidationException("Key '$key' in $name must be of type '$expected_display' but it's of type '$actual_type'");
            }
        }

        // 3. Vérification des valeurs autorisées (Enum / liste blanche)
        if (isset($rules['in']) && is_array($rules['in'])) {
            if (!in_array($value, $rules['in'], true)) {
                $allowed = implode(', ', $rules['in']);
                throw new ValidationException("Key '$key' in $name must be one of: [$allowed]");
            }
        }

        // 4. Vérifications spécifiques aux nombres (basé sur le type réel de $value)
        if (in_array($actual_type, ['integer', 'double'], true)) {
            if (isset($rules['min']) && $value < $rules['min']) {
                throw new ValidationException("Key '$key' in $name must be greater than or equal to {$rules['min']}");
            }
            if (isset($rules['max']) && $value > $rules['max']) {
                throw new ValidationException("Key '$key' in $name must be less than or equal to {$rules['max']}");
            }
        }

        // 5. Vérifications spécifiques aux chaînes de caractères (basé sur le type réel de $value)
        if ($actual_type === 'string') {
            if (isset($rules['min_length']) && mb_strlen($value) < $rules['min_length']) {
                throw new ValidationException("Key '$key' in $name must be at least {$rules['min_length']} characters long");
            }
            if (isset($rules['max_length']) && mb_strlen($value) > $rules['max_length']) {
                throw new ValidationException("Key '$key' in $name must not exceed {$rules['max_length']} characters");
            }
            if (!empty($rules['email']) && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new ValidationException("Key '$key' in $name must be a valid email address");
            }
            if (!empty($rules['url']) && filter_var($value, FILTER_VALIDATE_URL) === false) {
                throw new ValidationException("Key '$key' in $name must be a valid URL");
            }
            if (isset($rules['regex']) && preg_match($rules['regex'], $value) !== 1) {
                throw new ValidationException("Key '$key' in $name does not match the required format");
            }
        }
    }
}

function validate_email(string $email): bool {
    return true; // TODO
}

function validate_address(array $address): bool {
    return true; // TODO
}

function validate_order(array $data, ProductManager $product_manager): void {
    check_structure($data, "order", [
        // Delivery address
        'shipping_given_name' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'shipping_family_name' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'shipping_civil_status' => [
            'type' => 'string',
            'in' => ['M', 'F']
        ],
        'shipping_country' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'shipping_state' => [
            'type' => ['string', 'null'],
        ],
        'shipping_city' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'shipping_postal_code' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'shipping_street' => [
            'type' => ['string', 'null'],
        ],
        'shipping_alternate_street' => [
            'type' => ['string', 'null'],
        ],

        // Billing address
        'billing_given_name' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'billing_family_name' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'billing_civil_status' => [
            'type' => 'string',
            'in' => ['M', 'F']
        ],
        'billing_country' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'billing_state' => [
            'type' => ['string', 'null'],
        ],
        'billing_city' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'billing_postal_code' => [
            'type' => 'string',
            'min_length' => 1,
        ],
        'billing_street' => [
            'type' => ['string', 'null'],
        ],
        'billing_alternate_street' => [
            'type' => ['string', 'null'],
        ],

        // Products
        'products' => [
            'type' => 'array',
        ],

        // Price
        'price_amount' => [
            'type' => 'integer',
            'min' => 0,
        ],
        'price_unit' => [
            'type' => 'string',
            'in' => MONETARY_UNITS,
        ],

        // Contact
        'email' => [
            'type' => 'string',
            'email' => true,
        ],
        'phone' => [
            'type' => 'string',
            'phone' => true,
        ],

        // Payment method
        'payment_method' => [
            'type' => 'string',
            'in' => PaymentMethod::ALL,
        ],
    ], $strict = true);

    $price_unit = $data['price_unit'];

    $subprice = 0; // Sum of product price

    // Validate each products
    $products = $data['products'];
    foreach ($products as $product) {
        check_structure($product, "product", [
            'id' => [
                'type' => 'integer',
                'min' => 0,
                'max' => 18446744073709551615, // 2^64-1
            ],
            'quantity' => [
                'type' => 'integer',
                'min' => 1,
            ],
            'unit_price' => [
                'type' => 'integer',
                'min' => 0,
            ],
        ], $strict = true);

        $id = $product['id'];

        $product_info = $product_manager->get_product_stock_and_price($id);

        $quantity = $product['quantity'];
        $product_price = $product['unit_price'];

        if ($product_info['stock'] < $product_quantity) {
            throw new ValidationException("Product of id '$id' is out of stock");
        }

        $product_price_unit = $product_info['price_unit'];
        if ($product_info['price_unit'] !== $price_unit) {
            throw new ValidationException("Product of id '$id' is has price unit '$product_price_unit', which is not the same as the order price unit '$price_unit'");
        }

        $expected_product_price = $product_info['price_amount'];
        if ($product_price !== $expected_product_price) {
            throw new ValidationException("Product of id '$id' has price $product_price $price_unit, but expected $expected_product_price $price_unit");
        }

        $subprice = $subprice + $product_price * $product_quantity;
    }

    // Validate total price amount
    $order_price_amount = $data['price_amount'];
    $expected_price_amount = $subprice + compute_shipping_price($subprice);
    if ($order_price_amount !== $expected_price_amount) {
        throw new ValidationException("Invalid total order price, is $order_price_amount $price_unit but expected $expected_price_amount $price_unit");
    }

    // TODO: Check ship and billing address

    //$data['delivery_country'];
    //$data['delivery_state'];
    //$data['delivery_city'];
    //$data['delivery_name'];
    //$data['delivery_phone'];
    //$data['delivery_street'];
    //$data['delivery_zip'];

    //$data['billing_country'];
    //$data['billing_city'];
    //$data['billing_address'];
    //$data['billing_email'];
    //$data['billing_name'];
    //$data['billing_phone'];
    //$data['billing_title']; // Civilité
    //$data['billing_zip'];
}

?>
