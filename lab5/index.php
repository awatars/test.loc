<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 5 — Псевдосайт';

require __DIR__ . '/functions.php';

//$uploadErrors — ошибки последней попытки загрузить архив, $warnings — некритичные предупреждения (например, не записался счётчик)
$uploadErrors = [];
$warnings = [];

//Обработка формы загрузки архива (метод POST разрешён только для форм с загрузкой файлов)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$uploadResult = installSiteFromUpload($_FILES['site_archive'] ?? null);
	if ($uploadResult['success']) {
		// после успешной загрузки перенаправляем на главную: в адресе нет POST-данных, поэтому обновление страницы не отправит архив повторно
		header('Location: index.php?installed=1');
		exit;
	}
	$uploadErrors = $uploadResult['errors'];
}

//Проверка, установлен ли сайт (пустой список проблем = каталог site на месте и файлы статистики в порядке)
$siteProblems = findSiteProblems(SITE_PATH, true);
$isSiteInstalled = ($siteProblems === []);
$isJustInstalled = isset($_GET['installed']);

//Что показывать: форму загрузки или баннер с облаком тегов
$isUploadFormShown = !$isSiteInstalled || isset($_GET['upload']) || $_SERVER['REQUEST_METHOD'] === 'POST';
$isBannerShown = !$isUploadFormShown;

//Случайный баннер и облако тегов
$randomPage = null;
$tagCloud = [];
if ($isBannerShown) {
	$siteData = loadSiteData(SITE_PATH);

	// array_rand выбирает один случайный ключ массива — это id страницы, чей баннер сейчас покажем
	$randomPageId = array_rand($siteData['pages']);
	$randomPage = $siteData['pages'][$randomPageId];

	if (!incrementBannerStat($randomPage['id'], 'shows')) {
		$warnings[] = 'Не удалось записать показ баннера в файл статистики.';
	}

	$tagCloud = buildTagCloud($siteData['tagMap']);
}

require __DIR__ . '/includes/top.php';
?>
			<h1>Псевдосайт</h1>

			<!--Форма загрузки архива или баннер с облаком тегов-->
			<?php if ($isUploadFormShown): ?>

				<?php require __DIR__ . '/includes/upload-form.php'; ?>

			<?php else: ?>
				<p class="task-desc">
					При каждом открытии этой страницы показывается случайный баннер и увеличивается счётчик его показов.
					Клик по баннеру открывает связанную страницу, клик по тегу — список страниц с этим тегом.
				</p>

				<?php if ($isJustInstalled): ?>
					<div class="result-box">
						Архив успешно загружен и распакован. Структура сайта и файлы статистики созданы заново.
					</div>
				<?php endif; ?>

				<?php foreach ($warnings as $warning): ?>
					<div class="warning-box"><?= htmlspecialchars($warning) ?></div>
				<?php endforeach; ?>

				<div class="toolbar">
					<a href="stats.php">Статистика</a>
					<a href="index.php?upload=1">Загрузить архив заново</a>
				</div>

				<h2>Случайный баннер</h2>
				<div class="banner-box">
					<a href="page.php?id=<?= $randomPage['id'] ?>&amp;from=banner">
						<img src="site/<?= htmlspecialchars($randomPage['bannerPath']) ?>" alt="<?= htmlspecialchars($randomPage['title']) ?>" width="125" height="125">
					</a>
					<p class="banner-caption">Баннер ведёт на страницу «<?= htmlspecialchars($randomPage['title']) ?>»</p>
				</div>

				<h2>Облако тегов</h2>
				<?php if ($tagCloud === []): ?>
					<p>В файле tags.json нет тегов.</p>
				<?php else: ?>
					<div class="tag-cloud">
						<?php foreach ($tagCloud as $tag): ?>
							<a href="tag.php?tag=<?= urlencode($tag['name']) ?>" style="font-size: <?= $tag['fontSize'] ?>px;"><?= htmlspecialchars($tag['name']) ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
