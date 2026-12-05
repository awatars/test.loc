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
	<title>Лабораторная работа №2</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/lab2.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Лабораторная работа №2</h1>
			<p>Тема: Работа с одномерными массивами и матрицами</p>
			<ul>
				<li>
					<a href="array.php" class="task-link">Задание: Одномерный массив</a>
					<div class="desc">Поиск максимума, произведение элементов между нулевыми элементами, преобразование массива (нечётные/чётные позиции).</div>
				</li>
				<li>
					<a href="matrix.php" class="task-link">Задание: Матрица</a>
					<div class="desc">Замена максимального по модулю, вставка строк, удаление строк с нулём, перестановка средних столбцов.</div>
				</li>
			</ul>
		</div>
	</div>
</body>
</html>
