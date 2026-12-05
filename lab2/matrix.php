<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

//Валидация 

function validateNatural(mixed $value): ?int
{
	if ($value === null || $value === '') {
		return null;
	}
	if (!is_numeric($value)) {
		return null;
	}
	$intValue = (int)$value;
	if ($intValue <= 0 || (string)$intValue !== trim((string)$value)) {
		return null;
	}
	return $intValue;
}

function validateInteger(mixed $value): ?int
{
	if ($value === null || $value === '') {
		return null;
	}
	$trimmed = trim((string)$value);
	if (!preg_match('/^-?\d+$/', $trimmed)) {
		return null;
	}
	return (int)$trimmed;
}

//Получение и валидация входных данных

$nInput   = $_GET['n'] ?? '';
$mInput   = $_GET['m'] ?? '';
$minInput = $_GET['min'] ?? '';
$maxInput = $_GET['max'] ?? '';

$hasSubmitted = isset($_GET['n']);

$n = validateNatural($nInput);
$m = validateNatural($mInput);
$rangeMin = validateInteger($minInput);
$rangeMax = validateInteger($maxInput);

$errors = [];

if ($hasSubmitted) {
	if ($n === null) {
		$errors[] = 'Количество строк (n) должно быть натуральным числом.';
	}
	if ($m === null) {
		$errors[] = 'Количество столбцов (m) должно быть натуральным числом.';
	}
	if ($rangeMin === null) {
		$errors[] = 'Нижняя граница диапазона должна быть целым числом.';
	}
	if ($rangeMax === null) {
		$errors[] = 'Верхняя граница диапазона должна быть целым числом.';
	}
	if ($rangeMin !== null && $rangeMax !== null && $rangeMin > $rangeMax) {
		$errors[] = 'Нижняя граница диапазона не должна быть больше верхней.';
	}
}

$isValidInput = $hasSubmitted && empty($errors) && $n !== null && $m !== null && $rangeMin !== null && $rangeMax !== null;

// Генерация матрицы

$originalMatrix = [];

if ($isValidInput) {
	for ($i = 0; $i < $n; $i++) {
		$row = [];
		for ($j = 0; $j < $m; $j++) {
			$row[] = rand($rangeMin, $rangeMax);
		}
		$originalMatrix[] = $row;
	}
}

//Вспомогательная функция для красивого вывода матрицы

function renderMatrix(array $matrix, string $caption = ''): void
{
	if (empty($matrix)) {
		echo '<div class="warning-box">Матрица пуста.</div>';
		return;
	}
	if ($caption !== '') {
		echo '<p><strong>' . htmlspecialchars($caption) . '</strong></p>';
	}
	$cols = count($matrix[0]);
	echo '<table class="matrix-table">';
	echo '<tr><th></th>';
	for ($j = 1; $j <= $cols; $j++) {
		echo '<th>Ст.' . $j . '</th>';
	}
	echo '</tr>';
	foreach ($matrix as $i => $row) {
		echo '<tr>';
		echo '<th>Стр.' . ($i + 1) . '</th>';
		foreach ($row as $val) {
			echo '<td>' . $val . '</td>';
		}
		echo '</tr>';
	}
	echo '</table>';
}

//Пункт 1: В каждой строке заменить максимальный по модулю элемент на противоположный по знаку
function task1_replaceMaxAbsWithOpposite(array $matrix): array
{
	foreach ($matrix as $i => $row) {
		$maxAbsVal = abs($row[0]);
		$maxAbsIdx = 0;
		for ($j = 1, $cols = count($row); $j < $cols; $j++) {
			if (abs($row[$j]) > $maxAbsVal) {
				$maxAbsVal = abs($row[$j]);
				$maxAbsIdx = $j;
			}
		}
		$matrix[$i][$maxAbsIdx] = -$matrix[$i][$maxAbsIdx];
	}
	return $matrix;
}

//Пункт 2: После каждой чётной строки вставить копию первой строки
function task2_insertFirstRowAfterEven(array $matrix): array
{
	$firstRow = $matrix[0];
	$result   = [];
	$originalRowCount = count($matrix);

	for ($i = 0; $i < $originalRowCount; $i++) {
		$result[] = $matrix[$i];
		// Строка номер (i+1). Чётная строка: (i+1) % 2 === 0
		if (($i + 1) % 2 === 0) {
			$result[] = $firstRow;
		}
	}

	return $result;
}

//Пункт 3: Удалить все строки, содержащие ноль
function task3_deleteRowsWithZero(array $matrix): array
{
	$result = [];
	foreach ($matrix as $row) {
		$hasZero = false;
		foreach ($row as $val) {
			if ($val === 0) {
				$hasZero = true;
				break;
			}
		}
		if (!$hasZero) {
			$result[] = $row;
		}
	}
	return $result;
}

//Пункт 4: Поменять местами два средних столбца
function task4_swapMiddleColumns(array $matrix, int $m): array
{
	if ($m % 2 !== 0) {
		return $matrix; // Не применимо
	}
	// Два средних столбца: индексы ($m/2 - 1) и ($m/2)
	$mid1 = intdiv($m, 2) - 1;
	$mid2 = intdiv($m, 2);

	foreach ($matrix as $i => $row) {
		$temp = $matrix[$i][$mid1];
		$matrix[$i][$mid1] = $matrix[$i][$mid2];
		$matrix[$i][$mid2] = $temp;
	}
	return $matrix;
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лаб. 2 — Матрица</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/matrix.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Матрица размером n × m</h1>

			<form method="GET">
				<label for="n">Строк (n):</label>
				<input type="text" id="n" name="n" value="<?= htmlspecialchars((string)$nInput) ?>" placeholder="n">

				<label for="m">Столбцов (m):</label>
				<input type="text" id="m" name="m" value="<?= htmlspecialchars((string)$mInput) ?>" placeholder="m">

				<label for="min">Мин:</label>
				<input type="text" id="min" name="min" value="<?= htmlspecialchars((string)$minInput) ?>" placeholder="Нижняя">

				<label for="max">Макс:</label>
				<input type="text" id="max" name="max" value="<?= htmlspecialchars((string)$maxInput) ?>" placeholder="Верхняя">

				<input type="submit" value="Сгенерировать">
			</form>

			<?php if ($hasSubmitted && !empty($errors)): ?>
				<?php foreach ($errors as $err): ?>
					<div class="error-message"><?= htmlspecialchars($err) ?></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($isValidInput): ?>
				<!-- Исходная матрица -->
				<h2>Исходная матрица (<?= $n ?> × <?= $m ?>)</h2>
				<?php renderMatrix($originalMatrix); ?>

				<!--Пункт 1-->
				<h2>Пункт 1. Замена максимального по модулю элемента на противоположный по знаку</h2>
				<?php
				$copy1  = $originalMatrix;
				$result1 = task1_replaceMaxAbsWithOpposite($copy1);
				renderMatrix($result1);
				?>
				<div class="info-box">
					В каждой строке найден элемент с наибольшим абсолютным значением и заменён на противоположный по знаку.
				</div>

				<!--Пункт 2-->
				<h2>Пункт 2. Вставка копии первой строки после каждой чётной строки</h2>
				<?php
				$copy2  = $originalMatrix;
				$result2 = task2_insertFirstRowAfterEven($copy2);
				renderMatrix($result2);
				?>
				<div class="info-box">
					После каждой чётной строки (2, 4, 6, ...) вставлена копия первой строки исходной матрицы.
				</div>

				<!--Пункт 3-->
				<h2>Пункт 3. Удаление всех строк, содержащих ноль</h2>
				<?php
				$copy3  = $originalMatrix;
				$result3 = task3_deleteRowsWithZero($copy3);
				?>
				<?php if (empty($result3)): ?>
					<div class="warning-box">Все строки содержали ноль и были удалены. Матрица пуста.</div>
				<?php elseif (count($result3) === count($originalMatrix)): ?>
					<div class="info-box">Ни одна строка не содержит ноль. Матрица не изменена.</div>
					<?php renderMatrix($result3); ?>
				<?php else: ?>
					<?php
					$deletedCount = count($originalMatrix) - count($result3);
					?>
					<div class="info-box">Удалено строк: <?= $deletedCount ?></div>
					<?php renderMatrix($result3); ?>
				<?php endif; ?>

				<!--Пункт 4-->
				<h2>Пункт 4. Перестановка двух средних столбцов</h2>
				<?php if ($m % 2 !== 0): ?>
					<div class="warning-box">
						Количество столбцов (<?= $m ?>) нечётное. Для выполнения этого пункта необходимо чётное количество столбцов.
					</div>
				<?php elseif ($m < 2): ?>
					<div class="warning-box">
						Количество столбцов (<?= $m ?>) меньше 2. Невозможно поменять средние столбцы.
					</div>
				<?php else: ?>
					<?php
					$copy4  = $originalMatrix;
					$result4 = task4_swapMiddleColumns($copy4, $m);
					$mid1 = intdiv($m, 2);
					$mid2 = intdiv($m, 2) + 1;
					?>
					<div class="info-box">
						Столбцы <?= $mid1 ?> и <?= $mid2 ?> (средние) поменяны местами.
					</div>
					<?php renderMatrix($result4); ?>
				<?php endif; ?>

			<?php endif; ?>
		</div>
	</div>
</body>
</html>
