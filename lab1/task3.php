<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

/**
 * @return array{
 *     isValidFormat: bool,
 *     errorMessage: string,
 *     isCheckRequired: bool,
 *     mainDigits: string,
 *     givenControl: int,
 *     sum: int,
 *     calculatedControl: int,
 *     isControlValid: bool,
 *     calculations: array<int, array{digit: int, weight: int, product: int}>
 * }
 */
function verifySnils(string $rawInput): array
{
	$digits = str_replace(['-', ' '], '', $rawInput);

	if (strlen($digits) !== 11) {
		return [
			'isValidFormat' => false,
			'errorMessage' => 'Номер СНИЛС должен содержать ровно 11 цифр (9 цифр номера и 2 цифры контрольного числа).',
			'isCheckRequired' => false,
			'mainDigits' => '',
			'givenControl' => 0,
			'sum' => 0,
			'calculatedControl' => 0,
			'isControlValid' => false,
			'calculations' => [],
		];
	}

	$mainDigits = substr($digits, 0, 9);
	$givenControl = (int)substr($digits, 9, 2);
	$mainNumber = (int)$mainDigits;

	// Проверка проводится только для номеров больше 001-001-998
	if ($mainNumber <= 1001998) {
		return [
			'isValidFormat' => true,
			'errorMessage' => '',
			'isCheckRequired' => false,
			'mainDigits' => $mainDigits,
			'givenControl' => $givenControl,
			'sum' => 0,
			'calculatedControl' => 0,
			'isControlValid' => true,
			'calculations' => [],
		];
	}

	$sum = 0;
	$calculations = [];
	for ($i = 0; $i < 9; $i++) {
		$digit = (int)$mainDigits[$i];
		$weight = 9 - $i;
		$product = $digit * $weight;
		$sum += $product;
		$calculations[] = [
			'digit' => $digit,
			'weight' => $weight,
			'product' => $product,
		];
	}

	$calculatedControl = 0;
	if ($sum < 100) {
		$calculatedControl = $sum;
	} elseif ($sum === 100 || $sum === 101) {
		$calculatedControl = 0;
	} else {
		$remainder = $sum % 101;
		if ($remainder < 100) {
			$calculatedControl = $remainder;
		} elseif ($remainder === 100 || $remainder === 101) {
			$calculatedControl = 0;
		}
	}

	$isControlValid = ($calculatedControl === $givenControl);

	return [
		'isValidFormat' => true,
		'errorMessage' => '',
		'isCheckRequired' => true,
		'mainDigits' => $mainDigits,
		'givenControl' => $givenControl,
		'sum' => $sum,
		'calculatedControl' => $calculatedControl,
		'isControlValid' => $isControlValid,
		'calculations' => $calculations,
	];
}

$snilsInput = $_GET['snils'] ?? '';
$hasSubmitted = isset($_GET['snils']);

$verificationResult = null;
if ($hasSubmitted && trim($snilsInput) !== '') {
	$verificationResult = verifySnils($snilsInput);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Задание №3: Проверка контрольного числа СНИЛС</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/task3.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
	<div class="container">
		<div class="nav-links">
			<a href="task2.php">&larr; Задание 2</a>
			<a href="index.php">Лабораторная 1</a>
		</div>

		<h1>Проверка контрольного числа СНИЛС</h1>

		<form method="GET">
			<label for="snils">Введите СНИЛС (например, 112-233-445 95):</label>
			<input type="text" id="snils" name="snils" value="<?= htmlspecialchars((string)$snilsInput) ?>" placeholder="XXX-XXX-XXX YY" maxlength="14">
			<input type="submit" value="Проверить">
		</form>

		<?php if ($verificationResult !== null) { ?>
			<?php if (!$verificationResult['isValidFormat']) { ?>
				<div class="error-message">
					<?= $verificationResult['errorMessage'] ?>
				</div>
			<?php } elseif (!$verificationResult['isCheckRequired']) { ?>
				<div class="status-box status-info">
					Номер СНИЛС меньше или равен 001-001-998. Проверка контрольного числа для таких номеров не проводится.
				</div>
			<?php } else { ?>
				<h3>Детализация расчёта:</h3>
				<table class="calc-table">
					<thead>
						<tr>
							<th>Цифра номера</th>
							<?php foreach ($verificationResult['calculations'] as $calc) { ?>
								<td><?= $calc['digit'] ?></td>
							<?php } ?>
						</tr>
					</thead>
					<tbody>
						<tr>
							<th>Номер позиции (вес)</th>
							<?php foreach ($verificationResult['calculations'] as $calc) { ?>
								<td><?= $calc['weight'] ?></td>
							<?php } ?>
						</tr>
						<tr>
							<th>Произведение</th>
							<?php foreach ($verificationResult['calculations'] as $calc) { ?>
								<td><?= $calc['product'] ?></td>
							<?php } ?>
						</tr>
					</tbody>
				</table>

				<p><strong>Сумма произведений:</strong> <?= $verificationResult['sum'] ?></p>
				<p><strong>Расчётное контрольное число:</strong> <?= sprintf('%02d', $verificationResult['calculatedControl']) ?></p>
				<p><strong>Указанное контрольное число:</strong> <?= sprintf('%02d', $verificationResult['givenControl']) ?></p>

				<?php if ($verificationResult['isControlValid']) { ?>
					<div class="status-box status-success">
						&check; Контрольное число указано верно! СНИЛС валиден.
					</div>
				<?php } else { ?>
					<div class="status-box status-fail">
						&#10007; Контрольное число указано неверно!
					</div>
				<?php } ?>
			<?php } ?>
		<?php } ?>
	</div>
	</div>
	<script>
		document.getElementById('snils').addEventListener('input', function () {
			var raw = this.value.replace(/[^0-9]/g, '');
			var formatted = '';
			for (var i = 0; i < raw.length && i < 11; i++) {
				if (i === 3 || i === 6) {
					formatted += '-';
				}
				if (i === 9) {
					formatted += ' ';
				}
				formatted += raw[i];
			}
			this.value = formatted;
		});
	</script>
</body>
</html>
