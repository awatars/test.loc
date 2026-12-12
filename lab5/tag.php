<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 5 — Страницы по тегу';

require __DIR__ . '/functions.php';

//$uploadErrors нужна для формы загрузки, $errors — ошибки в GET-параметрах, $warnings — некритичные предупреждения
$uploadErrors = [];
$errors = [];
$warnings = [];

$siteProblems = findSiteProblems(SITE_PATH, true);
$isSiteInstalled = ($siteProblems === []);

//Данные страницы: тег из адреса и страницы, у которых он есть
$tagName = getStringParam($_GET, 'tag');
$tagPages = [];

if ($isSiteInstalled) {
	$siteData = loadSiteData(SITE_PATH);

	// tag — обязательный параметр: имя тега, по которому кликнули в облаке
	if ($tagName === null || $tagName === '') {
		$errors[] = 'Параметр tag не указан. Откройте эту страницу, кликнув по тегу в облаке.';
	} elseif (!isset($siteData['tagMap'][$tagName])) {
		$errors[] = 'Тег «' . $tagName . '» не найден в tags.json.';
	} else {
		if (!incrementTagStat($tagName, 'clicks')) {
			$warnings[] = 'Не удалось записать клик по тегу в файл статистики.';
		}

		foreach ($siteData['tagMap'][$tagName] as $tagPageId) {
			$tagPages[] = $siteData['pages'][$tagPageId];
		}
	}

	if ($errors !== []) {
		http_response_code(400);
	}
}

require __DIR__ . '/includes/top.php';
?>
			<!--Форма загрузки (сайт не установлен), ошибки в адресе или список страниц-->
			<?php if (!$isSiteInstalled): ?>
				<h1>Страницы по тегу</h1>

				<?php require __DIR__ . '/includes/upload-form.php'; ?>
			<?php elseif ($errors !== []): ?>
				<h1>Ошибка</h1>

				<?php foreach ($errors as $errorMessage): ?>
					<div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
				<?php endforeach; ?>

				<p><a class="back-link" href="index.php">← Вернуться на главную страницу</a></p>
			<?php else: ?>
				<h1>Страницы по тегу «<?= htmlspecialchars($tagName) ?>»</h1>
				<p class="task-desc">
					Найдено страниц: <?= count($tagPages) ?>.
					Переход к странице из этого списка считается прямым визитом и увеличивает счётчик переходов тега.
				</p>

				<?php foreach ($warnings as $warning): ?>
					<div class="warning-box"><?= htmlspecialchars($warning) ?></div>
				<?php endforeach; ?>

				<!--Список страниц по тегу-->
				<ul class="page-list">
					<?php foreach ($tagPages as $tagPage): ?>
						<li>
							<a href="page.php?id=<?= $tagPage['id'] ?>&amp;from=tag&amp;tag=<?= urlencode($tagName) ?>"><?= htmlspecialchars($tagPage['title']) ?></a>
						</li>
					<?php endforeach; ?>
				</ul>

				<p><a class="back-link" href="index.php">← Вернуться на главную страницу</a></p>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
