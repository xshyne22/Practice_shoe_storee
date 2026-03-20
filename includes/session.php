<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'login' => $_SESSION['login'],
        'full_name' => $_SESSION['full_name'],
        'role_id' => $_SESSION['role_id'],
        'role_name' => $_SESSION['role_name']
    ];
}

function hasRole($roleName) {
    if (!isAuthenticated()) {
        return false;
    }
    return $_SESSION['role_name'] === $roleName;
}

function isManagerOrAdmin() {
    return hasRole('Менеджер') || hasRole('Администратор');
}

function isAdmin() {
    return hasRole('Администратор');
}

function redirectWithMessage($url, $message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'text' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}
?>