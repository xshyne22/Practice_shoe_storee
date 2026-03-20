<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/session.php';

function authenticateUser($login, $password) {
    $pdo = getDBConnection();
    
    try {

        $hashedPassword = md5($password);

        $stmt = $pdo->prepare("
            SELECT u.*, r.role_name 
            FROM users u
            JOIN roles r ON u.role_id = r.role_id
            WHERE u.login = :login AND u.password = :password
        ");
        
        $stmt->execute([
            ':login' => $login,
            ':password' => $hashedPassword
        ]);
        
        $user = $stmt->fetch();
        
        if ($user) {

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            
            return ['success' => true, 'user' => $user];
        } else {
            return ['success' => false, 'message' => 'Неверный логин или пароль'];
        }
    } catch (PDOException $e) {
        error_log("Ошибка аутентификации: " . $e->getMessage());
        return ['success' => false, 'message' => 'Ошибка при входе в систему'];
    }
}

function guestLogin() {
    $_SESSION['user_id'] = 0;
    $_SESSION['login'] = 'guest';
    $_SESSION['full_name'] = 'Гость';
    $_SESSION['role_id'] = 1;
    $_SESSION['role_name'] = 'Гость';
    
    return true;
}

function logout() {

    $_SESSION = array();

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}
?>