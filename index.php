<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '.';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лабораторные работы по PHP</title>
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/menu.css">
	<link rel="stylesheet" href="css/main.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Список лабораторных работ</h1>
			<ul>
				<li>
					<a href="lab1/index.php">Лабораторная работа №1: Условные конструкции и циклы в PHP</a>
				</li>
				<li>
					<a href="lab2/index.php">Лабораторная работа №2: Массивы и матрицы</a>
				</li>
				<li>
					<a href="lab3/index.php">Лабораторная работа №3: Работа со строками</a>
				</li>
				<li>
					<a href="lab4/index.php">Лабораторная работа №4: Файлы и каталоги</a>
				</li>
				<li>
					<a href="lab5/index.php">Лабораторная работа №5: Псевдосайт, облако тегов и баннерная статистика</a>
				</li>
				<li>
					<a href="lab6/index.php">Лабораторная работа №6: Работа с SQL. Структура базы данных и CRUD</a>
				</li>
				<li>
					<a href="lab7/import.php">Лабораторная работа №7: Импорт CSV, исправление данных и XML</a>
				</li>
			</ul>
		</div>
	</div>
</body>
</html>
