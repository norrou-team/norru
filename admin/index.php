<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
redirect(admin_is_logged() ? ADMIN_URL . '/dashboard.php' : ADMIN_URL . '/login.php');
