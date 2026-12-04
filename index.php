<?php
require __DIR__ . '/src/functions.php';

redirect(empty($_SESSION['user_id']) ? 'login.php' : 'dashboard.php');