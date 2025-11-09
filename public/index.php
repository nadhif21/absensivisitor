<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (currentUser()) {
    redirectTo('dashboard.php');
}

redirectTo('login.php');


