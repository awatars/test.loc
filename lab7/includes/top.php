<?php
declare(strict_types=1);

//Начало HTML-страницы: <head>, общее меню проекта, меню страниц лабораторной работы, открытие контейнера. Использует $pageTitle и $menuBasePath, заданные в странице, которая подключает этот файл
//Стили lab6.css — таблицы, формы и сообщения лабораторной работы №6. Страницы №7 пользуются теми же классами, поэтому файл подключается вместе с lab7.css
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
	<link rel="stylesheet" href="<?= $menuBasePath ?>/css/lab7.css">
</head>
<body>
	<?php require(dirname(__DIR__, 2) . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<?php require __DIR__ . '/nav.php'; ?>
