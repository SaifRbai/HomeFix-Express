<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_unset();
session_destroy();

redirect(BASE_URL . '/index.php');
