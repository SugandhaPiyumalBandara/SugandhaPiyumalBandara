<?php
declare(strict_types=1);
require_once __DIR__ . '/config/auth.php';
student_logout();
flash_set('info', 'You have been signed out. Sign in again to access the portal.');
header('Location: ' . url('login.php?tab=login'));
exit;
