<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лабораторная работа №1</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/lab1.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
	<div class="container">
		<div class="nav-links">
			<a href="../index.php" class="back">&larr; На главную страницу</a>
		</div>
		<h1>Лабораторная работа №1</h1>
		<p>Тема: Условные конструкции и циклы языка PHP</p>
		<ul>
			<li>
				<a href="task1.php" class="task-link">Задание №1: Таблица умножения</a>
				<div class="desc">Генерация таблицы умножения с динамическим выделением главной диагонали, нечётных и чётных значений.</div>
			</li>
			<li>
				<a href="task2.php" class="task-link">Задание №2: Палиндромы в 16-ричной системе</a>
				<div class="desc">Поиск натуральных n-значных десятичных чисел, являющихся палиндромами в 16-ричной системе счисления.</div>
			</li>
			<li>
				<a href="task3.php" class="task-link">Задание №3: Проверка контрольного числа СНИЛС</a>
				<div class="desc">Алгоритм проверки валидности страхового номера индивидуального лицевого счёта (СНИЛС).</div>
			</li>
		</ul>
	</div>
	</div>
</body>
</html>
