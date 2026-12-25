<?php
declare(strict_types=1);

//Начало HTML-страницы: <head>, общее меню проекта, меню разделов лабораторной работы, открытие контейнера. Использует $pageTitle и $menuBasePath, заданные в странице, которая подключает этот файл
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($pageTitle) ?></title>
	<link rel="stylesheet" href="<?= $menuBasePath ?>/css/style.css">
	<link rel="stylesheet" href="<?= $menuBasePath ?>/css/menu.css">
	<link rel="stylesheet" href="<?= $menuBasePath ?>/css/lab6.css">
</head>
<body>
	<?php require(dirname(__DIR__, 2) . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<?php require __DIR__ . '/nav.php'; ?>
