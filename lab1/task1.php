<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

function validatePositiveInteger(mixed $value): ?int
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

function getCellBgColor(int $row, int $col, int $totalRows, int $totalCols): string
{
	if ($row === 0 || $col === 0) {
		return 'yellow';
	}
	if ($totalRows === $totalCols && $row === $col) {
		return 'pink';
	}
	$product = $row * $col;
	if ($product % 2 === 0) {
		return 'green';
	}
	return 'blue';
}

$rowsInput = $_GET['rows'] ?? '';
$colsInput = $_GET['cols'] ?? '';

$rows = validatePositiveInteger($rowsInput);
$cols = validatePositiveInteger($colsInput);

$hasSubmitted = isset($_GET['rows']) || isset($_GET['cols']);
$isValidInput = ($rows !== null && $cols !== null);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Таблица умножения</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/task1.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
	<div class="container">
		<div class="nav-links">
			<a href="index.php">&larr; Лабораторная 1</a>
			<a href="task2.php">Задание 2 &rarr;</a>
		</div>

		<h1>Введите размерность таблицы</h1>

		<form method="GET">
			<label for="rows">Строки:</label>
			<input type="text" id="rows" name="rows" value="<?= htmlspecialchars((string)$rowsInput) ?>">
			<label for="cols">Столбцы:</label>
			<input type="text" id="cols" name="cols" value="<?= htmlspecialchars((string)$colsInput) ?>">
			<input type="submit" value="Отправить">
		</form>

		<?php if ($hasSubmitted && !$isValidInput) { ?>
			<div class="error-message">
				Пожалуйста, введите корректные целые положительные числа для размерности таблицы!
			</div>
		<?php } ?>

		<?php if ($isValidInput && $rows !== null && $cols !== null) { ?>
			<table class="matrix">
				<?php for ($i = 0; $i <= $rows; $i++) { ?>
					<tr>
						<?php for ($j = 0; $j <= $cols; $j++) { ?>
							<?php
							$cellBg = getCellBgColor($i, $j, $rows, $cols);
							$cellClass = 'bg-' . $cellBg;
							?>
							<td class="<?= $cellClass ?>">
								<?php if ($i === 0 && $j === 0) { ?>
									&nbsp;
								<?php } elseif ($i === 0) { ?>
									<?= $j ?>
								<?php } elseif ($j === 0) { ?>
									<?= $i ?>
								<?php } else { ?>
									<?= $i * $j ?>
								<?php } ?>
							</td>
						<?php } ?>
					</tr>
				<?php } ?>
			</table>
		<?php } ?>
	</div>
	</div>
</body>
</html>
