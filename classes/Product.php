<?php
class Product {
    private $conn;
    private $table_products = "products";
    private $table_variants = "product_variants";
    private $table_images   = "product_images";

    public function __construct($db) {
        $this->conn = $db;
    }

    private function primaryImageSubquery($alias = 'primary_image') {
        return "(SELECT image_url FROM " . $this->table_images . " 
                 WHERE product_id = p.product_id AND is_primary = 1 
                 ORDER BY image_id ASC LIMIT 1) AS " . $alias;
    }

    public function getLatestProducts($limit = 8) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.is_active = 1
                  ORDER BY p.product_id DESC LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBestSellerProducts($limit = 8) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . ",
                  COALESCE(SUM(oi.quantity), 0) AS total_sold
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  LEFT JOIN " . $this->table_variants . " pv ON p.product_id = pv.product_id
                  LEFT JOIN order_items oi ON pv.variant_id = oi.variant_id
                  WHERE p.is_active = 1
                  GROUP BY p.product_id
                  ORDER BY total_sold DESC, p.product_id DESC LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductById($product_id) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.product_id = :product_id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', (int)$product_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getVariantsByProductId($product_id) {
        $query = "SELECT * FROM " . $this->table_variants . " WHERE product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', (int)$product_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getImagesByProductId($product_id) {
        $query = "SELECT * FROM " . $this->table_images . "
                  WHERE product_id = :product_id
                  ORDER BY is_primary DESC, image_id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', (int)$product_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getImageById($image_id, $product_id) {
        $query = "SELECT * FROM " . $this->table_images . "
                  WHERE image_id = :image_id AND product_id = :product_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':image_id'   => (int)$image_id,
            ':product_id' => (int)$product_id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getRelatedProducts($category_id, $current_product_id, $limit = 4) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.category_id = :category_id
                    AND p.product_id != :current_id
                    AND p.is_active = 1
                  ORDER BY RAND()
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':category_id', (int)$category_id, PDO::PARAM_INT);
        $stmt->bindValue(':current_id', (int)$current_product_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();

        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($products as &$pro) {
            $pro['price'] = $pro['base_price'];
        }
        return $products;
    }

    public function getProductsByCategory($category_id) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.category_id = :category_id AND p.is_active = 1
                  ORDER BY p.product_id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':category_id', (int)$category_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductsByBrand($brand_id) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.brand_id = :brand_id AND p.is_active = 1
                  ORDER BY p.product_id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':brand_id', (int)$brand_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countProducts() {
        return $this->conn->query("SELECT COUNT(*) FROM " . $this->table_products)->fetchColumn();
    }

    public function getAllProductsAdmin() {
        $query = "SELECT p.*, c.category_name, b.brand_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  ORDER BY p.product_id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchProducts($keyword) {
        $query = "SELECT p.*, b.brand_name, c.category_name, " . $this->primaryImageSubquery('primary_image') . "
                  FROM " . $this->table_products . " p
                  LEFT JOIN brands b ON p.brand_id = b.brand_id
                  LEFT JOIN categories c ON p.category_id = c.category_id
                  WHERE p.product_name LIKE :keyword AND p.is_active = 1
                  ORDER BY p.product_id DESC";
        $stmt = $this->conn->prepare($query);
        $searchTerm = "%" . $keyword . "%";
        $stmt->bindValue(':keyword', $searchTerm, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addProduct($data) {
        $query = "INSERT INTO " . $this->table_products . "
                  (product_name, slug, brand_id, category_id, description, base_price, is_active)
                  VALUES (:product_name, :slug, :brand_id, :category_id, :description, :base_price, :is_active)";
        $stmt = $this->conn->prepare($query);
        $ok = $stmt->execute([
            ':product_name' => $data['product_name'],
            ':slug'         => $data['slug'],
            ':brand_id'     => (int)$data['brand_id'],
            ':category_id'  => (int)$data['category_id'],
            ':description'  => $data['description'],
            ':base_price'   => $data['base_price'],
            ':is_active'    => (int)($data['is_active'] ?? 1)
        ]);
        return $ok ? (int)$this->conn->lastInsertId() : false;
    }

    public function updateProduct($product_id, $data) {
        $query = "UPDATE " . $this->table_products . "
                  SET product_name = :product_name,
                      slug = :slug,
                      brand_id = :brand_id,
                      category_id = :category_id,
                      description = :description,
                      base_price = :base_price,
                      is_active = :is_active
                  WHERE product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':product_name' => $data['product_name'],
            ':slug'         => $data['slug'],
            ':brand_id'     => (int)$data['brand_id'],
            ':category_id'  => (int)$data['category_id'],
            ':description'  => $data['description'],
            ':base_price'   => $data['base_price'],
            ':is_active'    => (int)($data['is_active'] ?? 1),
            ':product_id'   => (int)$product_id
        ]);
    }

    public function addProductImage($product_id, $image_url, $is_primary = 0, $variant_id = null) {
        if ((int)$is_primary === 1) {
            $reset = $this->conn->prepare(
                "UPDATE " . $this->table_images . " SET is_primary = 0 WHERE product_id = :product_id"
            );
            $reset->execute([':product_id' => (int)$product_id]);
        }

        $query = "INSERT INTO " . $this->table_images . " (product_id, variant_id, image_url, is_primary)
                  VALUES (:product_id, :variant_id, :image_url, :is_primary)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':product_id' => (int)$product_id,
            ':variant_id' => $variant_id !== null ? (int)$variant_id : null,
            ':image_url'  => $image_url,
            ':is_primary' => (int)$is_primary
        ]);
    }

    public function setPrimaryImage($image_id, $product_id) {
        $pid = (int)$product_id;
        $iid = (int)$image_id;

        $reset = $this->conn->prepare(
            "UPDATE " . $this->table_images . " SET is_primary = 0 WHERE product_id = :product_id"
        );
        $reset->execute([':product_id' => $pid]);

        $set = $this->conn->prepare(
            "UPDATE " . $this->table_images . " SET is_primary = 1 WHERE image_id = :image_id AND product_id = :product_id"
        );
        return $set->execute([':image_id' => $iid, ':product_id' => $pid]);
    }

    public function countImageUsage($image_url) {
        $stmtImg = $this->conn->prepare("SELECT COUNT(*) FROM " . $this->table_images . " WHERE image_url = :url");
        $stmtImg->execute([':url' => $image_url]);
        $countImages = (int)$stmtImg->fetchColumn();

        $stmtVar = $this->conn->prepare("SELECT COUNT(*) FROM " . $this->table_variants . " WHERE image_url = :url");
        $stmtVar->execute([':url' => $image_url]);
        $countVariants = (int)$stmtVar->fetchColumn();

        return $countImages + $countVariants;
    }

    public function deleteProductImage($image_id, $product_id) {
        $img = $this->getImageById($image_id, $product_id);
        if (!$img) {
            return false;
        }

        $del = $this->conn->prepare(
            "DELETE FROM " . $this->table_images . " WHERE image_id = :image_id AND product_id = :product_id"
        );
        $ok = $del->execute([
            ':image_id'   => (int)$image_id,
            ':product_id' => (int)$product_id
        ]);

        if ($ok && !empty($img['image_url']) && $this->countImageUsage($img['image_url']) === 0) {
            $filePath = __DIR__ . '/../' . ltrim($img['image_url'], '/');
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }

        if ($ok && (int)$img['is_primary'] === 1) {
            $first = $this->conn->prepare(
                "SELECT image_id FROM " . $this->table_images . " WHERE product_id = :product_id ORDER BY image_id ASC LIMIT 1"
            );
            $first->execute([':product_id' => (int)$product_id]);
            $nextImg = $first->fetch(PDO::FETCH_ASSOC);
            if ($nextImg) {
                $this->setPrimaryImage((int)$nextImg['image_id'], (int)$product_id);
            }
        }

        return $ok;
    }

    public function deleteProduct($product_id) {
        $pid = (int)$product_id;
        $images = $this->getImagesByProductId($pid);

        $delImages = $this->conn->prepare("DELETE FROM " . $this->table_images . " WHERE product_id = :product_id");
        $delImages->execute([':product_id' => $pid]);

        $delVariants = $this->conn->prepare("DELETE FROM " . $this->table_variants . " WHERE product_id = :product_id");
        $delVariants->execute([':product_id' => $pid]);

        $query = "DELETE FROM " . $this->table_products . " WHERE product_id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':product_id', $pid, PDO::PARAM_INT);
        $ok = $stmt->execute();

        if ($ok) {
            foreach ($images as $img) {
                if (!empty($img['image_url']) && $this->countImageUsage($img['image_url']) === 0) {
                    $filePath = __DIR__ . '/../' . ltrim($img['image_url'], '/');
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
            $productDir = __DIR__ . '/../image/products/' . $pid;
            if (is_dir($productDir) && count(scandir($productDir)) === 2) {
                @rmdir($productDir);
            }
        }

        return $ok;
    }

    // Kiểm tra trùng mã SKU
public function isSkuExists($sku, $exclude_variant_id = null) {
    $query = "SELECT COUNT(*) FROM " . $this->table_variants . " WHERE sku = :sku";
    $params = [':sku' => $sku];

    if ($exclude_variant_id !== null) {
        $query .= " AND variant_id != :variant_id";
        $params[':variant_id'] = (int)$exclude_variant_id;
    }

    $stmt = $this->conn->prepare($query);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}

// Thêm biến thể mới (Size, Màu, SKU, Giá riêng, Tồn kho, Ảnh biến thể)
public function addVariant($product_id, $data) {
    $query = "INSERT INTO " . $this->table_variants . "
              (product_id, sku, size, color, price, stock_quantity, image_url)
              VALUES (:product_id, :sku, :size, :color, :price, :stock_quantity, :image_url)";
    $stmt = $this->conn->prepare($query);
    return $stmt->execute([
        ':product_id'     => (int)$product_id,
        ':sku'            => $data['sku'],
        ':size'           => $data['size'],
        ':color'          => $data['color'],
        ':price'          => ($data['price'] !== '' && $data['price'] !== null) ? (float)$data['price'] : null,
        ':stock_quantity' => (int)($data['stock_quantity'] ?? 0),
        ':image_url'      => !empty($data['image_url']) ? $data['image_url'] : null
    ]);
}

// Cập nhật nhanh tồn kho / giá của biến thể
public function updateVariant($variant_id, $product_id, $data) {
    $query = "UPDATE " . $this->table_variants . "
              SET sku = :sku,
                  size = :size,
                  color = :color,
                  price = :price,
                  stock_quantity = :stock_quantity,
                  image_url = :image_url
              WHERE variant_id = :variant_id AND product_id = :product_id";
    $stmt = $this->conn->prepare($query);
    return $stmt->execute([
        ':sku'            => $data['sku'],
        ':size'           => $data['size'],
        ':color'          => $data['color'],
        ':price'          => ($data['price'] !== '' && $data['price'] !== null) ? (float)$data['price'] : null,
        ':stock_quantity' => (int)($data['stock_quantity'] ?? 0),
        ':image_url'      => !empty($data['image_url']) ? $data['image_url'] : null,
        ':variant_id'     => (int)$variant_id,
        ':product_id'     => (int)$product_id
    ]);
}

// Xóa biến thể (chỉ cho xóa nếu biến thể chưa nằm trong đơn hàng nào)
public function deleteVariant($variant_id, $product_id) {
    $checkOrder = $this->conn->prepare("SELECT COUNT(*) FROM order_items WHERE variant_id = :variant_id");
    $checkOrder->execute([':variant_id' => (int)$variant_id]);
    if ((int)$checkOrder->fetchColumn() > 0) {
        return false; // Không xóa biến thể đã có lịch sử mua hàng
    }

    $delCart = $this->conn->prepare("DELETE FROM cart_items WHERE variant_id = :variant_id");
    $delCart->execute([':variant_id' => (int)$variant_id]);

    $del = $this->conn->prepare(
        "DELETE FROM " . $this->table_variants . " WHERE variant_id = :variant_id AND product_id = :product_id"
    );
    return $del->execute([
        ':variant_id' => (int)$variant_id,
        ':product_id' => (int)$product_id
    ]);
}
}
?>