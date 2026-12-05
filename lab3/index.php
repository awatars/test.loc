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
	<title>Лабораторная работа №3</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/lab3.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Лабораторная работа №3</h1>
			<p>Тема: Работа со строками</p>
			<ul>
				<li>
					<a href="strings.php" class="task-link">Задание: Работа со строками</a>
					<div class="desc">Исправление ошибок в тексте, сортировка символов между элементами, поиск симметричных слов (палиндромов).</div>
				</li>
			</ul>
		</div>
	</div>
</body>
</html>
