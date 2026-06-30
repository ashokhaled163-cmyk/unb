<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// v9.55: نشيل subscriber_user_id كمان (كان ناقص)
if (!empty($_SESSION['user_id']) || !empty($_SESSION['subscriber_id']) || !empty($_SESSION['subscriber_user_id'])) {
    try { audit_log('logout', 'auth', 'تسجيل خروج'); } catch (Throwable $e) {}
    try { destroy_session(); } catch (Throwable $e) {
        $_SESSION = array();
        @session_destroy();
    }
}
header('Location: ' . BASE_URL . 'index.php');
exit;
