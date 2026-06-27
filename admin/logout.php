<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

session_destroy();
redirect(SITE_URL . '/admin/login.php');
