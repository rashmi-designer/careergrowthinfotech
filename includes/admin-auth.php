<?php

declare(strict_types=1);

function clear_admin_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function is_admin_authenticated(): bool
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['user_role'])) {
        return false;
    }

    $sessionRole = (string)$_SESSION['user_role'];
    if (!in_array($sessionRole, ['admin', 'super_admin'], true)) {
        return false;
    }

    require_once __DIR__ . '/db.php';
    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT role, status FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) {
        $conn->close();
        return false;
    }

    $adminId = (int)$_SESSION['user_id'];
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();

    if (!$user || (int)$user['status'] !== 1) {
        clear_admin_session();
        return false;
    }

    $databaseRole = (string)$user['role'];
    if (!in_array($databaseRole, ['admin', 'super_admin'], true) || $databaseRole !== $sessionRole) {
        clear_admin_session();
        return false;
    }

    $_SESSION['user_role'] = $databaseRole;
    return true;
}

function require_admin(): void
{
    if (!is_admin_authenticated()) {
        header('Location: login.php');
        exit;
    }
}

function is_super_admin_authenticated(): bool
{
    return is_admin_authenticated()
        && (($_SESSION['user_role'] ?? '') === 'super_admin');
}

function require_super_admin(): void
{
    if (!is_super_admin_authenticated()) {
        header('Location: login.php');
        exit;
    }
}
