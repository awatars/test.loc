<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

require __DIR__ . '/functions.php';

$inputText  = $_GET['text'] ?? '';
$element1   = $_GET['el1'] ?? '';
$element2   = $_GET['el2'] ?? '';

$hasSubmitted = isset($_GET['text']);

$errors = [];

if ($hasSubmitted) {
	if ($inputText === '') {
		$errors[] = 'Строка не может быть пустой.';
	} elseif (mb_substr($inputText, -1) !== '.') {
		$errors[] = 'Строка должна заканчиваться точкой.';
	}
}

$isValidInput = $hasSubmitted && empty($errors) && $inputText !== '';

$textWithoutDot = '';
if ($isValidInput) {
	$textWithoutDot = mb_substr($inputText, 0, mb_strlen($inputText) - 1);
}

$result1 = null;
$result2 = null;
$result3 = null;

if ($isValidInput) {
	$result1 = task1_correctText($inputText);

	if ($element1 !== '' && $element2 !== '') {
		$result2 = task2_sortBetween($inputText, $element1, $element2);
	}

	$result3 = task3_findPalindromes($textWithoutDot);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лаб. 3 — Работа со строками</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/lab3.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Работа со строками</h1>

			<form method="GET">
				<div class="form-group full-width">
					<label for="text">Введите строку (должна заканчиваться точкой):</label>
					<input type="text" id="text" name="text"
						   value="<?= htmlspecialchars($inputText) ?>"
						   placeholder="Пример: Шалаш стоит у реки казак."
						   class="input-wide">
				</div>
				<div class="form-group">
					<label for="el1">Элемент 1 (для задания 2):</label>
					<input type="text" id="el1" name="el1"
						   value="<?= htmlspecialchars($element1) ?>"
						   placeholder="Первый элемент">
				</div>
				<div class="form-group">
					<label for="el2">Элемент 2 (для задания 2):</label>
					<input type="text" id="el2" name="el2"
						   value="<?= htmlspecialchars($element2) ?>"
						   placeholder="Второй элемент">
				</div>
				<div class="form-group">
					<input type="submit" value="Обработать">
				</div>
			</form>

			<?php if ($hasSubmitted && !empty($errors)): ?>
				<?php foreach ($errors as $err): ?>
					<div class="error-message"><?= htmlspecialchars($err) ?></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($isValidInput && $result1 !== null): ?>

				<h2>Задание 1. Исправление ошибок в тексте</h2>

				<div class="string-display">
					<strong>Исходный текст:</strong><br>
					<?= htmlspecialchars($result1['original']) ?>
				</div>
				<div class="string-display corrected">
					<strong>Исправленный текст (все буквы строчные):</strong><br>
					<?= htmlspecialchars($result1['corrected']) ?>
				</div>
				<div class="result-box">
					Количество слов: <strong><?= $result1['wordCount'] ?></strong><br>
					Количество предложений: <strong><?= $result1['sentenceCount'] ?></strong>
				</div>

				<h2>Задание 2. Сортировка строк</h2>

				<?php if ($element1 === '' || $element2 === ''): ?>
					<div class="info-box">
						Для выполнения задания 2 введите оба элемента (Элемент 1 и Элемент 2) в форме выше.
					</div>
				<?php elseif ($result2 !== null): ?>
					<?php if ($result2['error'] !== ''): ?>
						<div class="warning-box"><?= htmlspecialchars($result2['error']) ?></div>
					<?php else: ?>
						<div class="string-display">
							<strong>Исходная строка:</strong><br>
							<?= htmlspecialchars($result2['original']) ?>
						</div>
						<div class="info-box">
							Элемент 1: «<strong><?= htmlspecialchars($element1) ?></strong>» — позиция <?= $result2['pos1'] + 1 ?><br>
							Элемент 2: «<strong><?= htmlspecialchars($element2) ?></strong>» — позиция <?= $result2['pos2'] + 1 ?>
						</div>
						<div class="string-display">
							<strong>Символы между элементами:</strong><br>
							«<?= htmlspecialchars($result2['between']) ?>»
						</div>
						<div class="string-display corrected">
							<strong>Отсортированные символы:</strong><br>
							«<?= htmlspecialchars($result2['sorted']) ?>»
						</div>
						<div class="result-box">
							<strong>Результат:</strong><br>
							<?= htmlspecialchars($result2['result']) ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<h2>Задание 3. Строка как текст</h2>

				<?php if ($result3 !== null): ?>
					<?php if (!empty($result3['message'])): ?>
						<div class="warning-box"><?= htmlspecialchars($result3['message']) ?></div>
					<?php endif; ?>

					<?php if (!empty($result3['words'])): ?>
						<div class="info-box">
							<strong>Найденные слова:</strong>
							<?= htmlspecialchars(implode(', ', $result3['words'])) ?><br>
							<strong>Последнее слово:</strong>
							«<?= htmlspecialchars($result3['lastWord']) ?>»
						</div>
					<?php endif; ?>

					<?php if (!empty($result3['palindromes'])): ?>
						<div class="string-display corrected">
							<strong>Симметричные слова (отличные от последнего):</strong><br>
							<?= htmlspecialchars(implode(', ', $result3['palindromes'])) ?>
						</div>
						<div class="result-box">
							<strong>Результат:</strong><br>
							<?= htmlspecialchars($result3['result']) ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>

			<?php endif; ?>
		</div>
	</div>
</body>
</html>
