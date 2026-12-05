<?php

class auth{

public static function startSession(): void{
    if(session_status() === PHP_SESSION_NONE){
        session_start();
    }
}

public static function isLoggedIn(): bool{
    self::startSession();
    return isset($_SESSION['user_id']);
}

public static function requireLogin(): void{
    if(!self::isLoggedIn()){
        self::setFlash('warning', 'Please log in to access your workspace');
        header('Location: login.php');
        exit;
    }
}

public static function userId(): int{
    self::startSession();
    return (int)($_SESSION['$user_id'] ?? 0);
}

public static function userName(): string{
    self::startSession();
    return (string)($_SESSION['user_name'] ?? '');
}

public static function userRole(): string{
    self::startSession();
    return (string)($_SESSION['user_role'] ?? 'Student');
}

public static function loginUser(array $user): void{
    self::startSession();
    $_SESSION['user_id'] = (int)$user['user_id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

public static function logout(): void{
    self::startSession();
    $_SESSION = [];
    session_destroy();
}

public static function setFlash(string $type, string $message): void{
    self::startSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

public static function getFlash(): ?array{
    self::startSession();
    if(isset($_SESSION['flash'])){
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

public static function escape(?string $value): string{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

}

?>