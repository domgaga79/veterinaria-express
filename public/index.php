<?php
require_once __DIR__ . '/../app/auth.php';
if (is_logged()) {
    redirect('dashboard.php');
}
redirect('login.php');
