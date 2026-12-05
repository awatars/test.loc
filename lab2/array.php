<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

//Валидация

/**
 * Валидация натурального числа (целое > 0).
 */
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

/**
 * Валидация целого числа (может быть отрицательным).
 */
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

// Получение и валидация входных данных

$nInput = $_GET['n'] ?? '';
$minInput = $_GET['min'] ?? '';
$maxInput = $_GET['max'] ?? '';

$hasSubmitted = isset($_GET['n']);

$n = validateNatural($nInput);
$rangeMin = validateInteger($minInput);
$rangeMax = validateInteger($maxInput);

$errors = [];

if ($hasSubmitted) {
	if ($n === null) {
		$errors[] = 'Размерность массива (n) должна быть натуральным числом.';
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

$isValidInput = $hasSubmitted && empty($errors) && $n !== null && $rangeMin !== null && $rangeMax !== null;

//Генерация и обработка массива

$originalArray = [];

if ($isValidInput) {
	// Генерация массива случайных целых чисел
	for ($i = 0; $i < $n; $i++) {
		$originalArray[] = rand($rangeMin, $rangeMax);
	}
}

//Пункт 1: Найти номер максимального элемента массива
function task1_findMaxIndex(array $arr): array
{
	$maxVal = $arr[0];
	$maxIdx = 0;
	for ($i = 1, $len = count($arr); $i < $len; $i++) {
		if ($arr[$i] > $maxVal) {
			$maxVal = $arr[$i];
			$maxIdx = $i;
		}
	}
	// Номер с 1
	return ['index' => $maxIdx + 1, 'value' => $maxVal];
}

//Пункт 2: Произведение элементов между первым и вторым нулевыми элементами
function task2_productBetweenZeros(array $arr): array
{
	$zeroPositions = [];
	for ($i = 0, $len = count($arr); $i < $len; $i++) {
		if ($arr[$i] === 0) {
			$zeroPositions[] = $i;
			if (count($zeroPositions) === 2) {
				break;
			}
		}
	}

	if (count($zeroPositions) < 2) {
		return [
			'found'   => false,
			'message' => 'В массиве менее двух нулевых элементов. Произведение не может быть вычислено.',
			'product' => null,
			'zeros'   => $zeroPositions,
		];
	}

	$first  = $zeroPositions[0];
	$second = $zeroPositions[1];

	// Элементы строго между позициями
	$betweenElements = [];
	for ($i = $first + 1; $i < $second; $i++) {
		$betweenElements[] = $arr[$i];
	}

	if (empty($betweenElements)) {
		return [
			'found'   => true,
			'message' => 'Между первым (позиция ' . ($first + 1) . ') и вторым (позиция ' . ($second + 1) . ') нулевыми элементами нет других элементов. Произведение равно 1.',
			'product' => 1,
			'zeros'   => $zeroPositions,
			'between' => $betweenElements,
		];
	}

	$product = 1;
	foreach ($betweenElements as $el) {
		$product *= $el;
	}

	return [
		'found'   => true,
		'message' => 'Первый нулевой элемент на позиции ' . ($first + 1) . ', второй — на позиции ' . ($second + 1) . '.',
		'product' => $product,
		'zeros'   => $zeroPositions,
		'between' => $betweenElements,
	];
}

// Пункт 3: Преобразование — в первой половине нечётные позиции, во второй — чётные
function task3_rearrangeByPosition(array $arr): array
{
	$oddPositionElements  = []; // Элементы с нечётных позиций 
	$evenPositionElements = []; // Элементы с чётных позиций 

	for ($i = 0, $len = count($arr); $i < $len; $i++) {
		// Позиция с 1: i+1
		if (($i + 1) % 2 !== 0) {
			$oddPositionElements[] = $arr[$i];
		} else {
			$evenPositionElements[] = $arr[$i];
		}
	}

	$result = array_merge($oddPositionElements, $evenPositionElements);

	return [
		'odd'    => $oddPositionElements,
		'even'   => $evenPositionElements,
		'result' => $result,
	];
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лаб. 2 — Одномерный массив</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/array.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Одномерный массив из n целых чисел</h1>

			<form method="GET">
				<label for="n">n:</label>
				<input type="text" id="n" name="n" value="<?= htmlspecialchars((string)$nInput) ?>" placeholder="Размер">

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
				<!-- Исходный массив -->
				<h2>Исходный массив (n = <?= $n ?>)</h2>
				<div class="array-display">
					<?php
					$parts = [];
					foreach ($originalArray as $idx => $val) {
						$parts[] = 'a[' . ($idx + 1) . ']=' . $val;
					}
					echo implode(', &nbsp; ', $parts);
					?>
				</div>
				<table class="arr-table">
					<tr>
						<th>Индекс</th>
						<?php for ($i = 1; $i <= $n; $i++): ?>
							<td><?= $i ?></td>
						<?php endfor; ?>
					</tr>
					<tr>
						<th>Значение</th>
						<?php foreach ($originalArray as $val): ?>
							<td><?= $val ?></td>
						<?php endforeach; ?>
					</tr>
				</table>

				<!--Пункт 1-->
				<h2>Пункт 1. Номер максимального элемента</h2>
				<?php
				$copy1 = $originalArray;
				$res1  = task1_findMaxIndex($copy1);
				?>
				<div class="result-box">
					Максимальный элемент: <strong><?= $res1['value'] ?></strong>, 
					его номер (с 1): <strong><?= $res1['index'] ?></strong>
				</div>

				<!--Пункт 2-->
				<h2>Пункт 2. Произведение элементов между первым и вторым нулевыми элементами</h2>
				<?php
				$copy2 = $originalArray;
				$res2  = task2_productBetweenZeros($copy2);
				?>

				<?php if (!$res2['found']): ?>
					<div class="warning-box"><?= htmlspecialchars($res2['message']) ?></div>
				<?php else: ?>
					<div class="info-box"><?= htmlspecialchars($res2['message']) ?></div>
					<?php if (!empty($res2['between'])): ?>
						<div class="array-display">
							Элементы между нулями: <?= implode(', ', $res2['between']) ?>
						</div>
					<?php endif; ?>
					<div class="result-box">
						Произведение: <strong><?= $res2['product'] ?></strong>
					</div>
				<?php endif; ?>

				<!--Пункт 3-->
				<h2>Пункт 3. Преобразование: нечётные позиции → первая половина, чётные → вторая</h2>
				<?php
				$copy3 = $originalArray;
				$res3  = task3_rearrangeByPosition($copy3);
				?>
				<div class="info-box">
					Элементы на нечётных позициях (1, 3, 5, ...): <?= implode(', ', $res3['odd']) ?><br>
					Элементы на чётных позициях (2, 4, 6, ...): <?= implode(', ', $res3['even']) ?>
				</div>
				<div class="result-box">
					<strong>Результат:</strong>
				</div>
				<table class="arr-table">
					<tr>
						<th>Индекс</th>
						<?php for ($i = 1; $i <= count($res3['result']); $i++): ?>
							<td><?= $i ?></td>
						<?php endfor; ?>
					</tr>
					<tr>
						<th>Значение</th>
						<?php foreach ($res3['result'] as $val): ?>
							<td><?= $val ?></td>
						<?php endforeach; ?>
					</tr>
				</table>

			<?php endif; ?>
		</div>
	</div>
</body>
</html>
