<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

function validateDigitCount(mixed $value): ?int
{
	if ($value === null || $value === '') {
		return null;
	}
	if (!is_numeric($value)) {
		return null;
	}
	$intValue = (int)$value;
	if ($intValue <= 0 || $intValue > 6 || (string)$intValue !== trim((string)$value)) {
		return null;
	}
	return $intValue;
}

function isHexPalindrome(int $number): bool
{
	$hexString = dechex($number);
	return $hexString === strrev($hexString);
}

/**
 * @return array<int, array{decimal: int, hex: string}>
 */
function findHexPalindromes(int $digitCount): array
{
	$startNumber = 10 ** ($digitCount - 1);
	$endNumber = (10 ** $digitCount) - 1;
	$results = [];

	for ($i = $startNumber; $i <= $endNumber; $i++) {
		if (isHexPalindrome($i)) {
			$results[] = [
				'decimal' => $i,
				'hex' => strtoupper(dechex($i)),
			];
		}
	}

	return $results;
}

$digitCountInput = $_GET['digitCount'] ?? '';
$digitCount = validateDigitCount($digitCountInput);

$hasSubmitted = isset($_GET['digitCount']);
$isValidInput = ($digitCount !== null);

$palindromes = [];
if ($isValidInput && $digitCount !== null) {
	$palindromes = findHexPalindromes($digitCount);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Задание №2: Палиндромы в 16-ричной системе</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/task2.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
	<div class="container">
		<div class="nav-links">
			<a href="task1.php">&larr; Задание 1</a>
			<a href="index.php">Лабораторная 1</a>
			<a href="task3.php">Задание 3 &rarr;</a>
		</div>

		<h1>Поиск 16-ричных палиндромов среди n-значных чисел</h1>

		<form method="GET">
			<label for="digitCount">Количество знаков (n):</label>
			<input type="text" id="digitCount" name="digitCount" value="<?= htmlspecialchars((string)$digitCountInput) ?>" placeholder="Например: 2">
			<input type="submit" value="Найти">
		</form>

		<?php if ($hasSubmitted && !$isValidInput) { ?>
			<div class="error-message">
				Пожалуйста, введите целое положительное число n от 1 до 6!
			</div>
		<?php } ?>

		<?php if ($isValidInput && $digitCount !== null) { ?>
			<div class="summary">
				Среди <?= $digitCount ?>-значных чисел найдено чисел-палиндромов: <strong><?= count($palindromes) ?></strong>
			</div>

			<?php if (count($palindromes) > 0) { ?>
				<table class="result-table">
					<thead>
						<tr>
							<th>№</th>
							<th>Десятичное число (10)</th>
							<th>Шестнадцатеричное число (16)</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$index = 1;
						foreach ($palindromes as $item) {
						?>
							<tr>
								<td><?= $index++ ?></td>
								<td><?= $item['decimal'] ?></td>
								<td><code>0x<?= $item['hex'] ?></code></td>
							</tr>
						<?php } ?>
					</tbody>
				</table>
			<?php } ?>
		<?php } ?>
	</div>
	</div>
</body>
</html>
