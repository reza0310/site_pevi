<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/philibert_api.php';

class ProductManager
{
    private PDO $pdo;

    public function __construct(Database $db)
    {
        $this->pdo = $db->get_pdo();
    }

    /**
     * Creates a new product and return its id.
     */
    public function create_product(
        int $id,
        string $price_unit,
        int $price_amount,
        int $stock
    ): int {
        if (!in_array($price_unit, MONETARY_UNITS, true)) {
            throw new InvalidArgumentException("Unité monétaire invalide : {$price_unit}");
        }

        $sql = "INSERT INTO products (id, price_unit, price_amount, stock, state)
                VALUES (:id, :price_unit, :price_amount, :stock, 'active')";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id'           => $id,
            'price_unit'   => $price_unit,
            'price_amount' => $price_amount,
            'stock'        => $stock,
        ]);

        return $id;
    }

    /**
     * Updates product stock by adding $delta (can be positive or negative).
     */
    public function update_product_stock(int $product_id, int $delta): bool
    {
        // Mise à jour atomique pour éviter les conditions de concurrence (race conditions)
        $sql = "UPDATE products SET stock = stock + :delta WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        $result = $stmt->execute([
            'delta' => $delta,
            'id'    => $product_id,
        ]);

        if (!$result) {
            return false;
        }

        // Update Philibert stock
        $new_stock = $this->get_product_stock($product_id);
        PhilibertAPI::update_stock($product_id, $new_stock);

        return true;
    }

    /**
     * Retrieves a product stock.
     */
    public function get_product_stock(int $product_id): int
    {
        $sql = "SELECT stock, state FROM products WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $product_id]);

        $product = $stmt->fetch();

        if ($product['state'] == ProductState::OUT_OF_STOCK) {
            return 0;
        }
        return $product['stock'];
    }

    /**
     * Retrieves a product stock.
     */
    public function get_product_stock_and_price(int $product_id): array
    {
        $sql = "SELECT stock, state, price_unit, price_amount FROM products WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $product_id]);

        $product = $stmt->fetch();

        $stock = $product['stock'];
        if ($product['state'] == ProductState::OUT_OF_STOCK) {
            $stock = 0;
        }

        return [
            'stock' => $stock,
            'price_unit' => $product['price_unit'],
            'price_amount' => $product['price_amount'],
        ];
    }

    /**
     * Updates product details dynamically based on provided parameters.
     */
    /*
    public function update_product_details(
        int $product_id,
        ?string $slug = null,
        ?string $title = null,
        ?string $description = null,
        ?string $thumbnail = null,
        ?string $price_unit = null,
        ?int $price_amount = null,
        ?string $state = null
    ): bool {
        $fields = [];
        $params = ['id' => $product_id];

        if ($slug !== null) {
            $fields[] = "slug = :slug";
            $params['slug'] = $slug;
        }

        if ($title !== null) {
            $fields[] = "title = :title";
            $params['title'] = $title;
        }

        if ($description !== null) {
            $fields[] = "description = :description";
            $params['description'] = $description;
        }

        if ($thumbnail !== null) {
            $fields[] = "thumbnail = :thumbnail";
            $params['thumbnail'] = $thumbnail;
        }

        if ($price_unit !== null) {
            $allowed_units = MONETARY_UNITS;
            if (!in_array(strtolower($price_unit), $allowed_units, true)) {
                throw new InvalidArgumentException("Unité monétaire invalide : {$price_unit}");
            }
            $fields[] = "price_unit = :price_unit";
            $params['price_unit'] = strtolower($price_unit);
        }

        if ($price_amount !== null) {
            $fields[] = "price_amount = :price_amount";
            $params['price_amount'] = $price_amount;
        }

        if ($state !== null) {
            $allowed_states = ProductState::ALL;
            if (!in_array(strtolower($state), $allowed_states, true)) {
                throw new InvalidArgumentException("État de produit invalide : {$state}");
            }
            $fields[] = "state = :state";
            $params['state'] = strtolower($state);
        }

        // Si aucun champ n'est transmis à modifier
        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE products SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }
    */

    /**
     * Retrieves a product by its id.
     */
    /*
    public function get_product_details(int $product_id): ?array
    {
        $sql = "SELECT id, slug, title, description, thumbnail, price_unit, price_amount, stock, state, created_at
                FROM products
                WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $product_id]);

        $product = $stmt->fetch();

        return $product ?: null;
    }
    */
}
