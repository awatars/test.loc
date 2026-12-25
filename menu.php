<?php
/**
 * Общее боковое меню проекта.
 * Подключается через require() на каждой странице.
 *
 * Переменная $menuBasePath должна быть определена до подключения этого файла.
 * Она задаёт относительный путь от текущего файла до корня проекта.
 * Например:
 *   - из index.php в корне: $menuBasePath = '.';
 *   - из lab1/index.php:    $menuBasePath = '..';
 *   - из lab2/array.php:    $menuBasePath = '..';
 */

if (!isset($menuBasePath)) {
	$menuBasePath = '.';
}
?>

<nav class="side-menu">
	<div class="menu-title">Лабораторные работы</div>
	<ul>
		<li><a href="<?= $menuBasePath ?>/index.php">🏠 Главная</a></li>

		<li class="menu-section">Лаб. работа №1</li>
		<li><a href="<?= $menuBasePath ?>/lab1/index.php">Обзор</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab1/task1.php">Таблица умножения</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab1/task2.php">Палиндромы (HEX)</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab1/task3.php">Проверка СНИЛС</a>
		</li>

		<li class="menu-section">Лаб. работа №2</li>
		<li><a href="<?= $menuBasePath ?>/lab2/index.php">Обзор</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab2/array.php">Одномерный массив</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab2/matrix.php">Матрица</a>
		</li>

		<li class="menu-section">Лаб. работа №3</li>
		<li><a href="<?= $menuBasePath ?>/lab3/index.php">Обзор</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab3/strings.php">Работа со строками</a>
		</li>

		<li class="menu-section">Лаб. работа №4</li>
		<li><a href="<?= $menuBasePath ?>/lab4/index.php">Файлы и каталоги</a></li>

		<li class="menu-section">Лаб. работа №5</li>
		<li><a href="<?= $menuBasePath ?>/lab5/index.php">Псевдосайт</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab5/stats.php">Статистика</a>
		</li>

		<li class="menu-section">Лаб. работа №6</li>
		<li><a href="<?= $menuBasePath ?>/lab6/index.php">База данных «Аренда»</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab6/types.php">Типы объектов</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab6/properties.php">Объекты аренды</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab6/tenants.php">Арендаторы</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab6/rentals.php">Аренда</a>
		</li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab6/reports.php">Запросы выборки</a>
		</li>

		<li class="menu-section">Лаб. работа №7</li>
		<li><a href="<?= $menuBasePath ?>/lab7/import.php">Импорт CSV</a></li>
		<li class="submenu">
			<a href="<?= $menuBasePath ?>/lab7/xml.php">XML-выгрузка</a>
		</li>
	</ul>
</nav>
