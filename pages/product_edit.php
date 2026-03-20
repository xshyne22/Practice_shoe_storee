<?php
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isManagerOrAdmin()) {
    redirectWithMessage('products.php', 'У вас нет прав для редактирования товаров', 'error');
}

$currentUser = getCurrentUser();
$isEdit = isset($_GET['id']);
$product = null;
$error = '';

$categories = getCategories();
$brands = getBrands();
$suppliers = getSuppliers();

if ($isEdit) {
    $product = getProductById($_GET['id']);
    if (!$product) {
        redirectWithMessage('products.php', 'Товар не найден', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    if (empty($_POST['product_name'])) {
        $errors[] = 'Название товара обязательно';
    }
    
    if (empty($_POST['base_price']) || !is_numeric($_POST['base_price']) || $_POST['base_price'] < 0) {
        $errors[] = 'Цена должна быть положительным числом';
    }
    
    if (!empty($_POST['discount']) && (!is_numeric($_POST['discount']) || $_POST['discount'] < 0 || $_POST['discount'] > 100)) {
        $errors[] = 'Скидка должна быть числом от 0 до 100';
    }
    
    if (empty($errors)) {
        $data = [
            'product_name' => $_POST['product_name'],
            'description' => $_POST['description'] ?? '',
            'base_price' => $_POST['base_price'],
            'unit' => $_POST['unit'] ?? 'шт',
            'discount' => $_POST['discount'] ?? 0,
            'category_id' => !empty($_POST['category_id']) ? $_POST['category_id'] : null,
            'brand_id' => !empty($_POST['brand_id']) ? $_POST['brand_id'] : null,
            'supplier_id' => !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null
        ];
        
        if ($isEdit) {
            $result = updateProduct($product['product_id'], $data);
        } else {
            $result = addProduct($data);
        }
        
        if ($result['success']) {
            redirectWithMessage('products.php', 
                $isEdit ? 'Товар успешно обновлен' : 'Товар успешно добавлен', 
                'success');
        } else {
            $error = $result['message'];
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isEdit ? 'Редактирование' : 'Добавление'; ?> товара</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Магазин обуви</div>
            <div class="user-info">
                <span><?php echo htmlspecialchars($currentUser['full_name']); ?> (<?php echo htmlspecialchars($currentUser['role_name']); ?>)</span>
                <a href="logout.php" class="btn btn-secondary">Выйти</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <h1 style="margin-bottom: 20px;"><?php echo $isEdit ? 'Редактирование товара' : 'Добавление нового товара'; ?></h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="edit-form">
            <form method="POST" action="" onsubmit="return validateForm()">
                <div class="form-row">
                    <div class="form-group">
                        <label for="product_name">Название товара *</label>
                        <input type="text" id="product_name" name="product_name" 
                               value="<?php echo htmlspecialchars($product['product_name'] ?? ''); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="base_price">Цена *</label>
                        <input type="number" step="0.01" id="base_price" name="base_price" 
                               value="<?php echo htmlspecialchars($product['base_price'] ?? ''); ?>" 
                               required min="0">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="discount">Скидка %</label>
                        <input type="number" id="discount" name="discount" 
                               value="<?php echo htmlspecialchars($product['discount'] ?? '0'); ?>" 
                               min="0" max="100" step="0.1">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit">Единица измерения</label>
                        <input type="text" id="unit" name="unit" 
                               value="<?php echo htmlspecialchars($product['unit'] ?? 'шт'); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="5"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="category_id">Категория</label>
                        <select id="category_id" name="category_id">
                            <option value="">-- Выберите категорию --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>" 
                                    <?php echo (isset($product['category_id']) && $product['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="brand_id">Бренд</label>
                        <select id="brand_id" name="brand_id">
                            <option value="">-- Выберите бренд --</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?php echo $brand['brand_id']; ?>" 
                                    <?php echo (isset($product['brand_id']) && $product['brand_id'] == $brand['brand_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($brand['brand_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="supplier_id">Поставщик</label>
                    <select id="supplier_id" name="supplier_id">
                        <option value="">-- Выберите поставщика --</option>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['supplier_id']; ?>" 
                                <?php echo (isset($product['supplier_id']) && $product['supplier_id'] == $supplier['supplier_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-actions">
                    <a href="products.php" class="btn btn-secondary">Отмена</a>
                    <div>
                        <button type="reset" class="btn btn-warning">Сбросить</button>
                        <button type="submit" class="btn btn-success">Сохранить</button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="nav">
            <a href="products.php" class="back-link">← Вернуться к списку товаров</a>
        </div>
    </div>
    
    <div class="footer">
        &copy; <?php echo date('Y'); ?> Магазин обуви. Все права защищены.
    </div>
    
    <script>
    function validateForm() {
        var name = document.getElementById('product_name').value.trim();
        var price = document.getElementById('base_price').value;
        var discount = document.getElementById('discount').value;
        
        if (name === '') {
            alert('Пожалуйста, введите название товара');
            return false;
        }
        
        if (price <= 0) {
            alert('Цена должна быть положительным числом');
            return false;
        }
        
        if (discount < 0 || discount > 100) {
            alert('Скидка должна быть от 0 до 100');
            return false;
        }
        
        return true;
    }
    </script>
</body>
</html>