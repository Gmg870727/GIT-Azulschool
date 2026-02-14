<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: /index.php');
exit;
