<?php

// Monetary units codes are normalized in ISO 4217:
// https://en.wikipedia.org/wiki/ISO_4217
const MONETARY_UNITS = [
    'EUR', // Euro (eurozone countries)
    'USD', // US dollar (United States)
    'GBP', // Pound Sterling (United Kingdom)
    'JPY', // Japanese Yen (Japan)
    'AUD', // Australian dollar (Australia)
    'CAD', // Canadian dollar (Canada)
    'CHF', // Swiss franc (Switzerland)
    'CNY', // Yuan Renminbi (China)
    'INR', // Indian Rupee (India)
];

const DEFAULT_MONETARY_UNIT = 'EUR';


class OrderStatus {
    const WAITING = 'waiting';
    const ACCEPTED = 'accepted';
    const REFUSED = 'refused';
    const PENDING = 'pending';
    const CANCELLED = 'cancelled';
    const SHIPPED = 'shipped';
    const REFUNDED = 'refunded';
    const DELIVERED = 'delivered';

    const ALL = [
        OrderStatus::WAITING,
        OrderStatus::ACCEPTED,
        OrderStatus::REFUSED,
        OrderStatus::PENDING,
        OrderStatus::CANCELLED,
        OrderStatus::SHIPPED,
        OrderStatus::REFUNDED,
        OrderStatus::DELIVERED,
    ];
}


class ProductState {
    const ACTIVE = 'active';
    const OUT_OF_STOCK = 'out_of_stock';
    const UNAVAILABLE = 'unavailable';
    const DISCONTINUED = 'discontinued';

    const ALL = [
        ProductState::ACTIVE,
        ProductState::OUT_OF_STOCK,
        ProductState::UNAVAILABLE,
        ProductState::DISCONTINUED,
    ];
}

class PaymentMethod {
    const SYSTEMPAY = 'systempay';
    const TRANSACTION = 'transaction';

    const ALL = [
        PaymentMethod::SYSTEMPAY,
        PaymentMethod::TRANSACTION,
    ];
}

class Roles {
    const ADMIN = 'admin';
    const MOD = 'mod';
    const VIEW = 'view';

    const ALL = [
        Roles::ADMIN,
        Roles::MOD,
        Roles::VIEW,
    ];
}


function order_id_to_string(int $order_id, PayementMethod $method): string {
    $prefix = 'C' . strtoupper(dechex($order_id)) . 'C';
    if ($method === PaymentMethod::TRANSACTION) {
        return $prefix . "V";
    } else {
        return $prefix . "S";
    }
}


function order_id_from_string(string $str): int {
    return hexdec(substr($str, 1, strlen() - 2));
}


function product_id_to_string(int $product_id): string {
    return str_pad(strval($product_id), 3, '0', STR_PAD_LEFT);
}


class Database
{
    private PDO $pdo;

    private static function list_to_sql_enum(array $values): string {
        $result = '';
        foreach ($values as $value) {
            if (!empty($result)) {
                $result .= ', ';
            }
            $result .= '\'' . $value . '\'';
        }
        return $result;
    }

    public function __construct(string $host, string $dbname, string $user, string $pass, int $port = 3306)
    {
        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->pdo = new PDO($dsn, $user, $pass, $options);
    }

    public function get_pdo(): PDO
    {
        return $this->pdo;
    }

    public function sql_select_one_request(string $sql, array $args = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        if ($stmt === false) {
            return null;
        }
        if (!$stmt->execute($args)) {
            return null;
        }
        return $stmt->fetch();
    }

    public function sql_select_many_request(string $sql, array $args = []): array | null
    {
        $stmt = $this->pdo->prepare($sql);
        if ($stmt === false) {
            return null;
        }
        if (!$stmt->execute($args)) {
            return null;
        }
        return $stmt->fetchAll();
    }

    public function sql_update_request(string $sql, array $args = []): bool
    {
        if (!$this->pdo->beginTransaction()) {
            return false;
        }
        try {
            $stmt = $this->pdo->prepare($sql);
            if ($stmt === false) {
                return false;
            }
            if (!$stmt->execute($args)) {
                return false;
            }
            if (!$this->pdo->commit()) {
                return false;
            }
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
        return true;
    }

    public function init_database(): void
    {
        // Products table
        $sqlProducts = "
        CREATE TABLE IF NOT EXISTS products (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            price_unit ENUM(" . Database::list_to_sql_enum(MONETARY_UNITS) . ") NOT NULL DEFAULT '" . DEFAULT_MONETARY_UNIT . "',
            price_amount BIGINT NOT NULL,
            discount_amount BIGINT NULL,
            stock BIGINT NOT NULL DEFAULT 0,
            state ENUM(" . Database::list_to_sql_enum(ProductState::ALL) . ") NOT NULL DEFAULT '" . ProductState::ACTIVE . "',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";

        // Orders table
        $sqlOrders = "
        CREATE TABLE IF NOT EXISTS orders (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            price_unit ENUM(" . Database::list_to_sql_enum(MONETARY_UNITS) . ") NOT NULL DEFAULT '" . DEFAULT_MONETARY_UNIT . "',
            price_amount BIGINT NOT NULL,
            state ENUM(" . Database::list_to_sql_enum(OrderStatus::ALL) . ") NOT NULL DEFAULT '" . OrderStatus::PENDING . "',
            ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            delivered_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";

        // Order items table
        $sqlOrderItems = "
        CREATE TABLE IF NOT EXISTS order_items (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id BIGINT UNSIGNED NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            unit_price_amount BIGINT NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";

        // Admin accounts table
        $sqlAdminAccounts = "
        CREATE TABLE IF NOT EXISTS accounts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(100) NOT NULL,
            hash CHAR(60) NOT NULL,
            role ENUM(" . Database::list_to_sql_enum(Roles::ALL) . ") NOT NULL DEFAULT '" . Roles::VIEW . "'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";

        $this->pdo->exec($sqlProducts);
        $this->pdo->exec($sqlOrders);
        $this->pdo->exec($sqlOrderItems);
        $this->pdo->exec($sqlAdminAccounts);
    }
}

?>
