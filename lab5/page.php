<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 5 — Страница сайта';

require __DIR__ . '/functions.php';

//$uploadErrors нужна для формы загрузки (она подключается, если сайт не установлен)
//$errors — ошибки в GET-параметрах (пока они есть, страница не показывается), $warnings — некритичные предупреждения
$uploadErrors = [];
$errors = [];
$warnings = [];

$siteProblems = findSiteProblems(SITE_PATH, true);
$isSiteInstalled = ($siteProblems === []);

//Данные страницы. Заполняются, только если сайт установлен и GET-параметры верные
$sitePage = null;
$paragraphs = [];
$visitSource = '';
$visitSourceLabel = '';
$tagName = '';
$actionMessage = '';

if ($isSiteInstalled) {
	$siteData = loadSiteData(SITE_PATH);

	// id — номер страницы, который нужно показать (обязательный параметр)
	$pageId = parsePositiveInt(getStringParam($_GET, 'id') ?? '');
	if ($pageId === null) {
		$errors[] = 'Параметр id не указан или не является целым положительным числом.';
	} elseif (!isset($siteData['pages'][$pageId])) {
		$errors[] = 'Страница с id = ' . $pageId . ' не найдена в pages.json.';
	}

	// from — откуда пришёл посетитель: banner (по баннеру), tag (из списка тега) или пусто (прямой визит)
	$visitSource = getStringParam($_GET, 'from');
	if ($visitSource === null || !in_array($visitSource, ['', 'banner', 'tag'], true)) {
		$errors[] = 'Недопустимое значение параметра from: «' . ($visitSource ?? 'массив') . '». Разрешены только banner и tag.';
	}

	// tag — имя тега, из списка которого пришли. Обязателен, только если from=tag
	$tagName = getStringParam($_GET, 'tag');
	if ($visitSource === 'tag' && ($tagName === null || $tagName === '')) {
		$errors[] = 'При from=tag нужно указать параметр tag — тег, из списка которого пришёл посетитель.';
	} elseif ($visitSource === 'tag' && !isset($siteData['tagMap'][$tagName])) {
		$errors[] = 'Тег «' . $tagName . '» не найден в tags.json.';
	}

	// action — работа с кнопкой: press — нажали кнопку, done — сообщение после нажатия. Без параметра — обычный визит
	$actionName = getStringParam($_GET, 'action');
	if ($actionName === null || !in_array($actionName, ['', 'press', 'done'], true)) {
		$errors[] = 'Недопустимое значение параметра action: «' . ($actionName ?? 'массив') . '». Разрешены только press и done.';
	}

	if ($errors === []) {
		$sitePage = $siteData['pages'][$pageId];
		$visitSourceLabel = ($visitSource === 'banner') ? 'переход по баннеру' : 'прямой визит';

		if ($actionName === 'press') {
			// нажали кнопку: это не новый визит, поэтому посещение не считаем — увеличиваем только счётчик действий, и только если пришли по баннеру
			$isActionSaved = true;
			if ($visitSource === 'banner') {
				$isActionSaved = incrementBannerStat($pageId, 'actions');
			}

			if ($isActionSaved) {
				// после нажатия перенаправляем на эту же страницу, но с action=done — иначе обновление страницы засчитало бы нажатие ещё раз
				$redirectUrl = ($visitSource === 'banner')
					? 'page.php?id=' . $pageId . '&from=banner&action=done'
					: 'page.php?id=' . $pageId . '&action=done';
				header('Location: ' . $redirectUrl);
				exit;
			}

			$warnings[] = 'Не удалось записать нажатие кнопки в файл статистики.';
		} elseif ($actionName === '') {
			// обычный визит: переход по баннеру считаем в clicks, любой другой визит (прямой или из облака тегов) — в directVisits
			$visitCounterName = ($visitSource === 'banner') ? 'clicks' : 'directVisits';
			if (!incrementBannerStat($pageId, $visitCounterName)) {
				$warnings[] = 'Не удалось записать визит в файл статистики.';
			}

			if ($visitSource === 'tag' && !incrementTagStat($tagName, 'pageTransitions')) {
				$warnings[] = 'Не удалось записать переход по тегу в файл статистики.';
			}
		} else {
			$actionMessage = ($visitSource === 'banner')
				? 'Действие выполнено! Нажатие кнопки после перехода по баннеру записано в статистику.'
				: 'Действие выполнено! Переход на страницу был прямым, поэтому в статистике баннеров оно не учитывается.';
		}

		$textResult = loadPageText(SITE_PATH, $sitePage);
		if ($textResult['success']) {
			$paragraphs = $textResult['paragraphs'];
		} else {
			$errors[] = $textResult['error'];
		}
	}

	if ($errors !== []) {
		http_response_code(400);
	}
}

require __DIR__ . '/includes/top.php';
?>
			<!--Форма загрузки (сайт не установлен), ошибки в адресе или сама страница-->
			<?php if (!$isSiteInstalled): ?>
				<h1>Страница сайта</h1>

				<?php require __DIR__ . '/includes/upload-form.php'; ?>
			<?php elseif ($errors !== []): ?>
				<h1>Ошибка</h1>

				<?php foreach ($errors as $errorMessage): ?>
					<div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
				<?php endforeach; ?>

				<p><a class="back-link" href="index.php">← Вернуться на главную страницу</a></p>
			<?php else: ?>
				<h1><?= htmlspecialchars($sitePage['title']) ?></h1>
				<p class="visit-source">Этот визит: <?= $visitSourceLabel ?></p>

				<?php foreach ($warnings as $warning): ?>
					<div class="warning-box"><?= htmlspecialchars($warning) ?></div>
				<?php endforeach; ?>

				<!--Текст страницы-->
				<div class="page-text">
					<?php foreach ($paragraphs as $paragraph): ?>
						<p><?= htmlspecialchars($paragraph) ?></p>
					<?php endforeach; ?>
				</div>

				<!--Кнопка действия и сообщение после нажатия-->
				<div class="action-box">
					<form method="GET" class="action-form">
						<input type="hidden" name="id" value="<?= $sitePage['id'] ?>">
						<?php if ($visitSource === 'banner'): ?>
							<input type="hidden" name="from" value="banner">
						<?php endif; ?>
						<input type="hidden" name="action" value="press">
						<input type="submit" value="Оставить заявку">
					</form>

					<?php if ($actionMessage !== ''): ?>
						<div class="result-box"><?= htmlspecialchars($actionMessage) ?></div>
					<?php endif; ?>
				</div>

				<p><a class="back-link" href="index.php">← Вернуться на главную страницу</a></p>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
