<?php
require __DIR__ . '/src/functions.php';

$_SESSION = [];
session_destroy();
redirect('login.php');