<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init_session.php';

$user = current_user();
if ($user !== null) {
    header('Location: ' . APP_BASE_URL . role_dashboard_path($user['role']));
    exit;
}

include __DIR__ . '/landing.php';
