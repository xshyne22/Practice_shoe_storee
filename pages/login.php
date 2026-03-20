<?php
require_once '../includes/session.php';
require_once '../includes/auth.php';

if (isAuthenticated()) {
    header('Location: products.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['guest_login'])) {
        guestLogin();
        header('Location: products.php');
        exit();
    } elseif (isset($_POST['login']) && isset($_POST['password'])) {
        $result = authenticateUser($_POST['login'], $_POST['password']);
        
        if ($result['success']) {
            header('Location: products.php');
            exit();
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в систему</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">Магазин обуви</div>
        </div>
    </div>
    
    <div class="container">
        <div class="form-container">
            <h1>Вход в систему</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" id="login" name="login" required placeholder="Введите логин">
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" required placeholder="Введите пароль">
                </div>
                
                <button type="submit" class="btn btn-block">Войти</button>
            </form>
            
            <form method="POST" action="" style="margin-top: 15px;">
                <button type="submit" name="guest_login" class="btn btn-secondary btn-block">Войти как гость</button>
            </form>
            
            <div class="test-accounts">
                <h3>Тестовые учетные записи:</h3>
                <ul>
                    <li><strong>Гость:</strong> кнопка выше</li>
                    <li><strong>Клиент:</strong> client / 123</li>
                    <li><strong>Менеджер:</strong> manager / 123</li>
                    <li><strong>Администратор:</strong> admin / 123</li>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="footer">
        &copy; <?php echo date('Y'); ?> Магазин обуви. Все права защищены.
    </div>
</body>
</html>