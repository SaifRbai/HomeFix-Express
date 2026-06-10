<?php
// includes/head.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/security.php';

?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= clean($pageTitle ?? 'Homefix-Express') ?></title>
<link rel="icon" href="<?= BASE_URL ?>/assets/logo.svg">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
