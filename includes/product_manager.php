<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/philibert_api.php';

class ProductManager
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Creates a new product and return its id.
     */
    public function create_product(
        int $id,
        string $price_unit,
        int $price_amount,
        int $stock,
        string $state,
    ): int | null {
        if (!in_array($price_unit, MONETARY_UNITS, true)) {
            throw new InvalidArgumentException("Unité monétaire invalide : {$price_unit}");
        }

        if (!in_array($state, ProductState::ALL, true)) {
            throw new InvalidArgumentException("Invalid product state : {$state}");
        }

        if (!$this->db->sql_update_request(
            $sql = "INSERT INTO products (id, price_unit, price_amount, stock, state)
                    VALUES (:id, :price_unit, :price_amount, :stock, :state)",
            $args = [
                'id'           => $id,
                'price_unit'   => $price_unit,
                'price_amount' => $price_amount,
                'stock'        => $stock,
                'state'        => $state,
            ],
        )) {
            return null;
        }

        return $id;
    }

    /**
     * Delete a new product given it's id.
     */
    public function delete_product(int $product_id): bool {
        return $this->db->sql_update_request(
            $sql = "DELETE FROM products WHERE id = :id",
            $args = [ 'id' => $product_id ],
        );
    }

    public function get_all_products(): array | null
    {
        $products = $this->db->sql_select_many_request(
            $sql = "SELECT id, stock, state, price_unit, price_amount FROM products"
        );

        return $products;
    }

    /**
     * Updates product stock by adding $delta (can be positive or negative).
     */
    public function update_product_stock(int $product_id, int $delta): bool
    {
        // Mise à jour atomique pour éviter les conditions de concurrence (race conditions)
        if (!$this->db->sql_update_request(
            $sql = "UPDATE products SET stock = stock + :delta WHERE id = :id",
            $args = [
                'id' => $product_id,
                'delta' => $delta,
            ],
        )) {
            return false;
        }

        // Update Philibert stock
        $new_stock = $this->get_product_stock($product_id);
        PhilibertAPI::update_stock($product_id, $new_stock);

        return true;
    }

    /**
     * Updates product price.
     */
    public function update_product_price(int $product_id, string $new_unit, int $new_price): bool
    {
        if (!in_array($new_unit, MONETARY_UNITS, true)) {
            throw new InvalidArgumentException("Unité monétaire invalide : {$new_unit}");
        }

        return $this->db->sql_update_request(
            $sql = "UPDATE products SET price_amount = :price_amount, price_unit = :price_unit WHERE id = :id",
            $args = [
                'id' => $product_id,
                'price_amount' => $new_price,
                'price_unit'   => $new_unit,
            ],
        );
    }

    /**
     * Updates product state.
     */
    public function update_product_state(int $product_id, string $new_state): bool
    {
        if (!in_array($new_state, ProductState::ALL, true)) {
            throw new InvalidArgumentException("Invalid product state : {$new_state}");
        }

        return $this->db->sql_update_request(
            $sql = "UPDATE products SET state = :state WHERE id = :id",
            $args = [
                'id' => $product_id,
                'state' => $new_state,
            ],
        );
    }

    /**
     * Retrieves a product stock.
     */
    public function get_product_stock(int $product_id): int
    {
        $product = $this->db->sql_select_one_request(
            $sql = "SELECT stock, state FROM products WHERE id = :id",
            $args = [ 'id' => $product_id ],
        );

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
        $product = $this->db->sql_select_one_request(
            $sql = "SELECT stock, state, price_unit, price_amount FROM products WHERE id = :id",
            $args = [ 'id' => $product_id ],
        );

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
