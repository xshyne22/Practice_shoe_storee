<?php
require_once __DIR__ . '/../config/database.php';

function getProducts($filters = [], $sort = '', $search = '') {
    $pdo = getDBConnection();
    
    try {
        $sql = "
            SELECT 
                p.*,
                c.category_name,
                b.brand_name,
                s.supplier_name,
                COALESCE(SUM(pv.stock_quantity), 0) as total_stock,
                (SELECT image_url FROM product_images WHERE product_id = p.product_id ORDER BY is_main DESC, sort_order LIMIT 1) as main_image
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN brands b ON p.brand_id = b.brand_id
            LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
            LEFT JOIN product_variants pv ON p.product_id = pv.product_id
            WHERE 1=1
        ";
        
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (
                p.product_name LIKE :search 
                OR p.description LIKE :search
                OR c.category_name LIKE :search
                OR b.brand_name LIKE :search
                OR s.supplier_name LIKE :search
            )";
            $params[':search'] = "%$search%";
        }

        if (!empty($filters['supplier_id']) && $filters['supplier_id'] !== 'all') {
            $sql .= " AND p.supplier_id = :supplier_id";
            $params[':supplier_id'] = $filters['supplier_id'];
        }
        
        $sql .= " GROUP BY p.product_id";

        if ($sort === 'stock_asc') {
            $sql .= " ORDER BY total_stock ASC";
        } elseif ($sort === 'stock_desc') {
            $sql .= " ORDER BY total_stock DESC";
        } else {
            $sql .= " ORDER BY p.product_name";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Ошибка получения товаров: " . $e->getMessage());
        return [];
    }
}

function getProductById($product_id) {
    $pdo = getDBConnection();
    
    try {
        $sql = "
            SELECT 
                p.*,
                c.category_name,
                c.category_id,
                b.brand_name,
                b.brand_id,
                s.supplier_name,
                s.supplier_id,
                (SELECT image_url FROM product_images WHERE product_id = p.product_id ORDER BY is_main DESC, sort_order LIMIT 1) as main_image
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN brands b ON p.brand_id = b.brand_id
            LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
            WHERE p.product_id = :product_id
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':product_id' => $product_id]);
        
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Ошибка получения товара: " . $e->getMessage());
        return null;
    }
}

function getCategories() {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Ошибка получения категорий: " . $e->getMessage());
        return [];
    }
}

function getBrands() {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->query("SELECT brand_id, brand_name FROM brands ORDER BY brand_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Ошибка получения брендов: " . $e->getMessage());
        return [];
    }
}

function getSuppliers() {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->query("SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Ошибка получения поставщиков: " . $e->getMessage());
        return [];
    }
}

function addProduct($data) {
    $pdo = getDBConnection();
    
    try {
        $pdo->beginTransaction();
        
        $sql = "
            INSERT INTO products (
                product_name, description, base_price, unit, discount,
                category_id, brand_id, supplier_id
            ) VALUES (
                :product_name, :description, :base_price, :unit, :discount,
                :category_id, :brand_id, :supplier_id
            )
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':product_name' => $data['product_name'],
            ':description' => $data['description'],
            ':base_price' => $data['base_price'],
            ':unit' => $data['unit'] ?? 'шт',
            ':discount' => $data['discount'] ?? 0,
            ':category_id' => $data['category_id'] ?: null,
            ':brand_id' => $data['brand_id'] ?: null,
            ':supplier_id' => $data['supplier_id'] ?: null
        ]);
        
        $product_id = $pdo->lastInsertId();
        
        $pdo->commit();
        return ['success' => true, 'product_id' => $product_id];
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Ошибка добавления товара: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при добавлении товара'];
    }
}

function updateProduct($product_id, $data) {
    $pdo = getDBConnection();
    
    try {
        $sql = "
            UPDATE products SET
                product_name = :product_name,
                description = :description,
                base_price = :base_price,
                unit = :unit,
                discount = :discount,
                category_id = :category_id,
                brand_id = :brand_id,
                supplier_id = :supplier_id
            WHERE product_id = :product_id
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':product_name' => $data['product_name'],
            ':description' => $data['description'],
            ':base_price' => $data['base_price'],
            ':unit' => $data['unit'] ?? 'шт',
            ':discount' => $data['discount'] ?? 0,
            ':category_id' => $data['category_id'] ?: null,
            ':brand_id' => $data['brand_id'] ?: null,
            ':supplier_id' => $data['supplier_id'] ?: null,
            ':product_id' => $product_id
        ]);
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Ошибка обновления товара: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при обновлении товара'];
    }
}

function formatPriceWithDiscount($price, $discount) {
    if ($discount > 0) {
        $discountedPrice = $price * (1 - $discount / 100);
        return number_format($price, 2, ',', ' ') . ' ₽ <span style="color: red; text-decoration: line-through; font-size: 0.9em;">' . 
               number_format($discountedPrice, 2, ',', ' ') . ' ₽</span>';
    }
    return number_format($price, 2, ',', ' ') . ' ₽';
}


function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        

        $alertClass = 'alert-info'; 
        
        switch ($message['type']) {
            case 'error':
                $alertClass = 'alert-danger';
                break;
            case 'success':
                $alertClass = 'alert-success';
                break;
            case 'warning':
                $alertClass = 'alert-warning';
                break;
            default:
                $alertClass = 'alert-info';
        }
        
        echo "<div class='alert $alertClass alert-dismissible fade show' role='alert'>";
        echo htmlspecialchars($message['text']);
        echo "<button type='button' class='btn-close' data-bs-dismiss='alert'></button>";
        echo "</div>";
        
        unset($_SESSION['flash_message']);
    }
}
?>