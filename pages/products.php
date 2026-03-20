<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isAuthenticated()) {
    header('Location: login.php');
    exit();
}

$currentUser = getCurrentUser();
$isManagerOrAdmin = isManagerOrAdmin();

$search = $_GET['search'] ?? '';
$products = getProducts([], '', $search);
$suppliers = getSuppliers();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Товары</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f0f0f0;
        }
        .header {
            background: #333;
            color: white;
            padding: 10px 20px;
            margin: -20px -20px 20px -20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header a {
            color: white;
            text-decoration: none;
            background: #555;
            padding: 5px 10px;
            border-radius: 3px;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .search-box input {
            padding: 8px;
            width: 300px;
        }
        .search-box button {
            padding: 8px 15px;
            background: #333;
            color: white;
            border: none;
            cursor: pointer;
        }
        .products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .product {
            background: white;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
        }
        .product img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .product h3 {
            margin: 10px 0;
        }
        .price {
            font-size: 20px;
            color: #c00;
            font-weight: bold;
        }
        .stock {
            color: green;
            font-weight: bold;
        }
        .btn {
            display: inline-block;
            padding: 5px 10px;
            background: #333;
            color: white;
            text-decoration: none;
            border-radius: 3px;
            margin-top: 10px;
        }
        .btn-add {
            background: #28a745;
            margin-bottom: 20px;
        }
        .back-link {
            margin-top: 20px;
        }
        .alert {
            padding: 10px;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>Магазин обуви</div>
        <div>
            <?php echo htmlspecialchars($currentUser['full_name']); ?> 
            (<a href="logout.php">Выйти</a>)
        </div>
    </div>

    <div style="max-width: 1200px; margin: 0 auto;">
        
        <?php 
        if (isset($_SESSION['flash_message'])) {
            echo '<div class="alert">' . $_SESSION['flash_message']['text'] . '</div>';
            unset($_SESSION['flash_message']);
        }
        ?>

        <div class="search-box">
            <form method="GET">
                <input type="text" name="search" placeholder="Поиск товаров..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Найти</button>
            </form>
        </div>

        <?php if ($isManagerOrAdmin): ?>
            <a href="product_edit.php" class="btn btn-add">+ Добавить товар</a>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <p>Товары не найдены</p>
        <?php else: ?>
            <div class="products">
                <?php foreach ($products as $product): ?>
                    <div class="product" 
                         <?php if ($isManagerOrAdmin): ?> 
                            onclick="window.location.href='product_edit.php?id=<?php echo $product['product_id']; ?>'"
                            style="cursor: pointer;"
                         <?php endif; ?>>
                        
                        <img src="<?php echo htmlspecialchars($product['main_image'] ?? '../assets/images/picture.png'); ?>" 
                             alt="" onerror="this.src='../assets/images/picture.png'">
                        
                        <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        
                        <p style="color: #666; font-size: 14px;">
                            <?php echo htmlspecialchars($product['category_name'] ?? 'Без категории'); ?>
                            <?php if ($product['brand_name']): ?>
                                / <?php echo htmlspecialchars($product['brand_name']); ?>
                            <?php endif; ?>
                        </p>
                        
                        <p style="font-size: 14px; color: #777;">
                            <?php echo nl2br(htmlspecialchars(substr($product['description'] ?? '', 0, 100))); ?>
                            <?php if (strlen($product['description'] ?? '') > 100): ?>...<?php endif; ?>
                        </p>
                        
                        <?php 
                        $finalPrice = $product['base_price'] * (1 - ($product['discount'] ?? 0) / 100);
                        ?>
                        <p>
                            <span class="price"><?php echo number_format($finalPrice, 2, ',', ' '); ?> ₽</span>
                            <?php if ($product['discount'] > 0): ?>
                                <br><small style="color: #999; text-decoration: line-through;">
                                    <?php echo number_format($product['base_price'], 2, ',', ' '); ?> ₽
                                </small>
                            <?php endif; ?>
                        </p>
                        
                        <p>
                            <span class="stock">На складе: <?php echo (int)$product['total_stock']; ?></span>
                            <small style="color: #999;"> <?php echo htmlspecialchars($product['unit'] ?? 'шт'); ?></small>
                        </p>
                        
                        <?php if ($product['supplier_name']): ?>
                            <p style="font-size: 12px; color: #999;">
                                Поставщик: <?php echo htmlspecialchars($product['supplier_name']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($isManagerOrAdmin): ?>
                            <p style="color: #666; font-size: 12px; margin-top: 10px;">
                                * Нажмите для редактирования
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px;">
            <a href="javascript:history.back()" style="color: #333;">← Назад</a>
        </div>
    </div>
</body>
</html>