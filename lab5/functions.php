<?php
declare(strict_types=1);

//Константы и базовые пути
define('SITE_PATH', __DIR__ . '/site');
define('STATISTICS_DIR', SITE_PATH . '/statistics');
define('BANNER_STATS_FILE', STATISTICS_DIR . '/banner_stats.json');
define('TAG_STATS_FILE', STATISTICS_DIR . '/tag_stats.json');
define('TMP_PATH', __DIR__ . '/tmp');

//Общие помощники: JSON-файлы, проверка путей, работа с каталогами
//Чтение JSON-файла в массив PHP
function readJsonFile(string $filePath): array|null
{
	if (!is_file($filePath)) {
		return null;
	}

	$jsonText = file_get_contents($filePath);
	if ($jsonText === false) {
		return null;
	}

	// ltrim убирает метку BOM в начале файла, true — вернуть массив, а не объект
	$decodedData = json_decode(ltrim($jsonText, "\xEF\xBB\xBF"), true);
	if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedData)) {
		return null;
	}

	return $decodedData;
}

//Сохранение массива в JSON-файл
function writeJsonFile(string $filePath, array $data): bool
{
	$jsonText = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
	if ($jsonText === false) {
		return false;
	}

	return file_put_contents($filePath, $jsonText . "\n", LOCK_EX) !== false;
}

//Проверка, что массив — это список: в JSON он записан в [ ] и ключи у него 0, 1, 2..., а не объект в { } с именами
function isListArray(array $items): bool
{
	$expectedIndex = 0;
	foreach ($items as $itemIndex => $item) {
		if ($itemIndex !== $expectedIndex) {
			return false;
		}
		$expectedIndex++;
	}

	return true;
}

//Русское название типа значения из JSON. Нужно только для понятного текста ошибок
function describeJsonValue(mixed $value): string
{
	if (is_array($value)) {
		return isListArray($value) ? 'список [ ]' : 'объект { }';
	}

	$typeNames = [
		'string'  => 'строка',
		'integer' => 'число',
		'double'  => 'число',
		'boolean' => 'true или false',
		'NULL'    => 'null',
	];

	return $typeNames[gettype($value)] ?? gettype($value);
}

//Безопасность: проверка пути (не абсолютный, без "..", внутри каталога site)
function isSafeRelativePath(string $relativePath): bool
{
	if ($relativePath === '' || str_contains($relativePath, "\0") || str_contains($relativePath, '\\')) {
		return false;
	}
	if (str_starts_with($relativePath, '/')) {
		return false;
	}

	foreach (explode('/', $relativePath) as $pathSegment) {
		if ($pathSegment === '..' || str_contains($pathSegment, ':')) {
			return false;
		}
	}

	return true;
}

//Рекурсивное удаление каталога со всем содержимым
function removeDirectory(string $dirPath): bool
{
	// файл или символическая ссылка удаляется одной командой unlink
	if (is_link($dirPath) || is_file($dirPath)) {
		return unlink($dirPath);
	}
	if (!is_dir($dirPath)) {
		return true;
	}

	$itemNames = scandir($dirPath);
	if ($itemNames === false) {
		return false;
	}

	foreach ($itemNames as $itemName) {
		if ($itemName === '.' || $itemName === '..') {
			continue;
		}

		$itemPath = $dirPath . '/' . $itemName;
		if (is_dir($itemPath)) {
			if (!removeDirectory($itemPath)) {
				return false;
			}
		} elseif (!unlink($itemPath)) {
			return false;
		}
	}

	return rmdir($dirPath);
}

//Создание пустого каталога (если он уже был — сначала удаляется)
function resetDirectory(string $dirPath): bool
{
	if (!removeDirectory($dirPath)) {
		return false;
	}

	return mkdir($dirPath, 0775, true);
}

//Данные сайта: pages.json, tags.json, подбор баннера
//Извлекает число из строки имени файла ('banner01.gif' -> 1)
function extractNumber(string $text): int|null
{
	$digits = '';
	foreach (str_split($text) as $char) {
		if (ctype_digit($char)) {
			$digits .= $char;
		}
	}

	return $digits === '' ? null : (int) $digits;
}

//Подбор файла баннера: сначала точное имя из pages.json, потом файл с тем же номером
function resolveBannerFile(string $sitePath, string $bannerFile): string|false
{
	if (isSafeRelativePath($bannerFile) && is_file($sitePath . '/' . $bannerFile)) {
		return $bannerFile;
	}

	$bannersDir = $sitePath . '/banners';
	$bannerNumber = extractNumber(basename($bannerFile));
	$bannerExtension = pathinfo($bannerFile, PATHINFO_EXTENSION);
	if ($bannerNumber === null || $bannerExtension === '' || !is_dir($bannersDir)) {
		return false;
	}

	$bannerFiles = scandir($bannersDir) ?: [];
	foreach ($bannerFiles as $candidateName) {
		$candidateExtension = pathinfo($candidateName, PATHINFO_EXTENSION);
		if (strcasecmp($candidateExtension, $bannerExtension) === 0 && extractNumber($candidateName) === $bannerNumber) {
			return 'banners/' . $candidateName;
		}
	}

	return false;
}

//Чтение pages.json и проверка каждой записи (поля, id, текстовый файл, баннер)
function loadPages(string $sitePath): array
{
	$pagesFilePath = $sitePath . '/pages.json';

	if (!is_file($pagesFilePath)) {
		return ['success' => false, 'error' => 'Отсутствует файл pages.json.', 'pages' => []];
	}

	$pagesData = readJsonFile($pagesFilePath);
	if ($pagesData === null) {
		return ['success' => false, 'error' => 'Файл pages.json пуст или содержит ошибки JSON.', 'pages' => []];
	}
	if (!isset($pagesData['pages']) || !is_array($pagesData['pages'])) {
		return ['success' => false, 'error' => 'В файле pages.json нет массива pages — описания страниц.', 'pages' => []];
	}
	// pages должен быть списком записей: [ {...}, {...} ]. Номер записи берётся из её ключа, поэтому объект с именованными записями не подходит
	if (!isListArray($pagesData['pages'])) {
		return ['success' => false, 'error' => 'Массив pages в файле pages.json должен быть списком страниц: [ {...}, {...} ], а не объектом с именованными записями.', 'pages' => []];
	}

	$pages = [];
	foreach ($pagesData['pages'] as $pageIndex => $pageData) {
		$pageNumber = $pageIndex + 1;

		if (!is_array($pageData)) {
			return ['success' => false, 'error' => "Запись №$pageNumber в pages.json не является объектом.", 'pages' => []];
		}

		$hasRequiredFields = true;
		foreach (['id', 'title', 'textFile', 'bannerFile'] as $requiredField) {
			if (!array_key_exists($requiredField, $pageData)) {
				$hasRequiredFields = false;
			}
		}
		if (!$hasRequiredFields) {
			return ['success' => false, 'error' => "В записи №$pageNumber в pages.json не хватает одного из полей: id, title, textFile, bannerFile.", 'pages' => []];
		}

		// id в JSON может быть числом (3) или строкой ("3") — принимаем оба варианта
		$idValue = $pageData['id'];
		$isIntegerId = is_int($idValue) || (is_string($idValue) && ctype_digit($idValue));
		if (!$isIntegerId || (int) $idValue < 1) {
			return ['success' => false, 'error' => "В записи №$pageNumber в pages.json поле id должно быть целым положительным числом.", 'pages' => []];
		}
		$pageId = (int) $idValue;
		if (isset($pages[$pageId])) {
			return ['success' => false, 'error' => "В pages.json поле id = $pageId встречается больше одного раза, а id должны быть уникальными.", 'pages' => []];
		}

		$textFile = is_string($pageData['textFile']) ? trim($pageData['textFile']) : '';
		$bannerFile = is_string($pageData['bannerFile']) ? trim($pageData['bannerFile']) : '';
		if ($textFile === '' || $bannerFile === '') {
			return ['success' => false, 'error' => "В записи №$pageNumber в pages.json поля textFile и bannerFile должны быть заполнены.", 'pages' => []];
		}
		if (!isSafeRelativePath($textFile) || !is_file($sitePath . '/' . $textFile)) {
			// переменная в фигурных скобках: без них PHP примет первый байт следующего символа за часть имени переменной
			return ['success' => false, 'error' => "Не найден текстовый файл «{$textFile}» (запись №{$pageNumber} в pages.json).", 'pages' => []];
		}

		// реальный путь к баннеру может отличаться от имени в pages.json (banner01.gif -> 01.gif)
		$bannerPath = resolveBannerFile($sitePath, $bannerFile);
		if ($bannerPath === false) {
			return ['success' => false, 'error' => "Не найден баннер «{$bannerFile}» (запись №{$pageNumber} в pages.json).", 'pages' => []];
		}

		$pages[$pageId] = [
			'id' => $pageId,
			'title' => is_string($pageData['title']) ? trim($pageData['title']) : '',
			'textFile' => $textFile,
			'bannerFile' => $bannerFile,
			'bannerPath' => $bannerPath,
		];
	}

	if ($pages === []) {
		return ['success' => false, 'error' => 'Массив pages в pages.json пуст — в нём нет ни одной страницы.', 'pages' => []];
	}

	return ['success' => true, 'error' => '', 'pages' => $pages];
}

//Чтение tags.json и построение карты тегов ("тег" => id страниц)
function loadTags(string $sitePath, array $pages): array
{
	$tagsFilePath = $sitePath . '/tags.json';

	if (!is_file($tagsFilePath)) {
		return ['success' => false, 'error' => 'Отсутствует файл tags.json.', 'tagMap' => []];
	}

	$tagsData = readJsonFile($tagsFilePath);
	if ($tagsData === null) {
		return ['success' => false, 'error' => 'Файл tags.json пуст или содержит ошибки JSON.', 'tagMap' => []];
	}
	// файл должен быть объектом {"имя файла": ["тег1", "тег2"]}, а не списком. Пустой массив — это пустой объект {}, в нём просто нет тегов
	if ($tagsData !== [] && isListArray($tagsData)) {
		return ['success' => false, 'error' => 'Файл tags.json должен быть объектом вида {"имя текстового файла": ["тег1", "тег2"]}, а не списком.', 'tagMap' => []];
	}

	// шаг 1. "имя текстового файла" => id страницы
	$pageIdsByFileName = [];
	foreach ($pages as $page) {
		$pageIdsByFileName[basename($page['textFile'])] = $page['id'];
	}

	// шаг 2. "тег" => список id страниц, у которых есть этот тег
	$tagMap = [];
	foreach ($tagsData as $textFileName => $tagNames) {
		$linkedPageId = $pageIdsByFileName[basename((string) $textFileName)] ?? null;
		// файла нет среди страниц pages.json — его теги показывать не на чем
		if ($linkedPageId === null) {
			continue;
		}

		// теги страницы должны быть списком ["тег1", "тег2"]. Строка, число или объект вместо списка — ошибка, такой архив не принимаем
		if (!is_array($tagNames) || !isListArray($tagNames)) {
			return ['success' => false, 'error' => "В файле tags.json у файла «{$textFileName}» вместо списка тегов стоит " . describeJsonValue($tagNames) . ". Правильно так: \"{$textFileName}\": [\"тег1\", \"тег2\"].", 'tagMap' => []];
		}

		foreach ($tagNames as $tagIndex => $tagName) {
			// тег — это строка. Число без кавычек (2026) тоже годится: ниже оно превращается в строку
			if (!is_string($tagName) && !is_int($tagName) && !is_float($tagName)) {
				return ['success' => false, 'error' => "В файле tags.json у файла «{$textFileName}» тег №" . ($tagIndex + 1) . " должен быть строкой в кавычках, а там стоит " . describeJsonValue($tagName) . '.', 'tagMap' => []];
			}

			$tagName = trim((string) $tagName);
			if ($tagName === '') {
				continue;
			}

			if (!in_array($linkedPageId, $tagMap[$tagName] ?? [], true)) {
				$tagMap[$tagName][] = $linkedPageId;
			}
		}
	}

	return ['success' => true, 'error' => '', 'tagMap' => $tagMap];
}

//Загрузка всех данных сайта одним вызовом (страницы и карта тегов)
function loadSiteData(string $sitePath): array
{
	$pagesResult = loadPages($sitePath);
	$tagsResult = loadTags($sitePath, $pagesResult['pages']);

	return [
		'pages' => $pagesResult['pages'],
		'tagMap' => $tagsResult['tagMap'],
	];
}

//Проверка, установлен ли сайт
//Проверяет, что сайт готов к работе, и возвращает список проблем (пустой массив = всё в порядке)
function findSiteProblems(string $sitePath, bool $checkStatistics = false): array
{
	if (!is_dir($sitePath)) {
		return ['Каталог site отсутствует.'];
	}

	$problems = [];
	$requiredItems = ['pages' => 'каталог', 'banners' => 'каталог', 'pages.json' => 'файл', 'tags.json' => 'файл'];
	foreach ($requiredItems as $itemName => $itemType) {
		$itemPath = $sitePath . '/' . $itemName;
		$isItemExists = ($itemType === 'каталог') ? is_dir($itemPath) : is_file($itemPath);
		if (!$isItemExists) {
			$problems[] = 'Отсутствует ' . $itemType . ' ' . $itemName . '.';
		}
	}

	// содержимое JSON-файлов проверяем, только если оба файла на месте
	if ($problems === []) {
		$pagesResult = loadPages($sitePath);
		if (!$pagesResult['success']) {
			$problems[] = $pagesResult['error'];
		} else {
			$tagsResult = loadTags($sitePath, $pagesResult['pages']);
			if (!$tagsResult['success']) {
				$problems[] = $tagsResult['error'];
			}
		}
	}

	if ($checkStatistics) {
		foreach (['banner_stats.json', 'tag_stats.json'] as $statsFileName) {
			if (readJsonFile($sitePath . '/statistics/' . $statsFileName) === null) {
				$problems[] = 'Отсутствует или повреждён файл статистики statistics/' . $statsFileName . '.';
			}
		}
	}

	return $problems;
}

//Загрузка и распаковка ZIP-архива
//Возвращает понятный текст ошибки загрузки файла по её коду из $_FILES
function getUploadErrorMessage(array $fileData): string
{
	$errorMessages = [
		UPLOAD_ERR_INI_SIZE   => 'Файл превышает допустимый размер (директива upload_max_filesize в php.ini).',
		UPLOAD_ERR_FORM_SIZE  => 'Файл превышает допустимый размер, заданный в форме.',
		UPLOAD_ERR_PARTIAL    => 'Файл загрузился только частично.',
		UPLOAD_ERR_NO_FILE    => 'Файл не выбран.',
		UPLOAD_ERR_NO_TMP_DIR => 'На сервере нет временной папки для загрузки файлов.',
		UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск.',
		UPLOAD_ERR_EXTENSION  => 'Загрузка файла остановлена каким-то расширением PHP.',
	];

	$errorCode = $fileData['error'] ?? UPLOAD_ERR_NO_FILE;

	return $errorMessages[$errorCode] ?? 'Неизвестная ошибка загрузки (код ' . $errorCode . ').';
}

//Текст ошибки по коду, который вернул ZipArchive::open()
function getZipOpenErrorMessage(int|false $openResult): string
{
	$errorMessages = [
		ZipArchive::ER_NOZIP         => 'Файл не является ZIP-архивом или архив повреждён.',
		ZipArchive::ER_NOENT         => 'Файл архива не найден на сервере.',
		ZipArchive::ER_INCONS        => 'ZIP-архив повреждён (нарушена внутренняя структура).',
		ZipArchive::ER_ENCRNOTSUPP   => 'Архив зашифрован паролем — такие архивы не поддерживаются.',
	];

	return $errorMessages[$openResult] ?? 'Не удалось открыть ZIP-архив (код ошибки ' . (int) $openResult . ').';
}

//Проверка на скрытый элемент в пути (имя начинается с точки: .DS_Store, .htaccess)
function hasHiddenSegment(string $path): bool
{
	foreach (explode('/', $path) as $pathSegment) {
		if ($pathSegment !== '.' && str_starts_with($pathSegment, '.')) {
			return true;
		}
	}

	return false;
}

//Проверка файла по расширению (PHP-скрипты и исполняемые файлы распаковывать нельзя)
function isForbiddenFile(string $fileName): bool
{
	$forbiddenExtensions = ['php', 'phtml', 'phar', 'phps', 'cgi', 'pl', 'py', 'sh', 'exe', 'bat', 'cmd'];

	return in_array(strtolower(pathinfo($fileName, PATHINFO_EXTENSION)), $forbiddenExtensions, true);
}

//Распаковка ZIP-архива с проверкой каждого файла
function extractZipArchive(string $archivePath, string $targetDir): array
{
	$zip = new ZipArchive();
	$openResult = $zip->open($archivePath, ZipArchive::RDONLY);
	if ($openResult !== true) {
		return ['success' => false, 'errors' => [getZipOpenErrorMessage($openResult)]];
	}

	if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
		$zip->close();
		return ['success' => false, 'errors' => ['Не удалось создать папку для распаковки архива.']];
	}

	$errors = [];
	$fileCount = 0;
	for ($entryIndex = 0; $entryIndex < $zip->numFiles; $entryIndex++) {
		$entryName = $zip->getNameIndex($entryIndex);
		if ($entryName === false || str_ends_with($entryName, '/') || str_starts_with($entryName, '__MACOSX/')) {
			continue;
		}

		// опасный путь проверяем раньше пропуска скрытых файлов
		if (!isSafeRelativePath($entryName)) {
			$errors[] = 'В архиве найден файл с опасным путём «' . $entryName . '». Такой архив загружать нельзя.';
		} elseif (hasHiddenSegment($entryName)) {
			continue;
		} elseif (isForbiddenFile($entryName)) {
			$errors[] = 'В архиве найден запрещённый файл «' . $entryName . '». PHP-скрипты и исполняемые файлы загружать нельзя.';
		} elseif ($zip->extractTo($targetDir, $entryName)) {
			$fileCount++;
		} else {
			$errors[] = 'Не удалось распаковать файл «' . $entryName . '».';
		}
	}
	$zip->close();

	if ($errors !== []) {
		return ['success' => false, 'errors' => $errors];
	}
	if ($fileCount === 0) {
		return ['success' => false, 'errors' => ['Архив пуст — в нём нет ни одного файла.']];
	}

	return ['success' => true, 'errors' => [], 'fileCount' => $fileCount];
}

//Определяет, в какой папке лежат данные сайта после распаковки
function findSiteRoot(string $extractedDir): string
{
	$itemNames = scandir($extractedDir) ?: [];
	$itemNames = array_diff($itemNames, ['.', '..']);

	if (in_array('pages.json', $itemNames, true)) {
		return $extractedDir;
	}

	$subDirectories = [];
	foreach ($itemNames as $itemName) {
		if (is_dir($extractedDir . '/' . $itemName)) {
			$subDirectories[] = $itemName;
		}
	}
	// архив сделан вместе с родительской папкой («Исходники/pages.json») — спускаемся на уровень ниже
	if (count($subDirectories) === 1) {
		return $extractedDir . '/' . $subDirectories[0];
	}

	return $extractedDir;
}

//Замена каталога: старый удаляется, новый переносится на его место
function replaceDirectory(string $sourceDir, string $targetDir): bool
{
	if (!removeDirectory($targetDir)) {
		return false;
	}

	return rename($sourceDir, $targetDir);
}

//Установка сайта из архива по шагам. Работает во временной папке, поэтому при ошибке старый сайт остаётся на месте
function processUploadedArchive(array $fileData): array
{
	// шаг 1. проверяем расширение файла
	$fileExtension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
	if ($fileExtension !== 'zip') {
		return ['success' => false, 'errors' => ['Разрешено загружать только ZIP-архивы. Вы выбрали файл «' . basename($fileData['name']) . '».']];
	}

	// шаг 2. переносим загруженный файл во временную папку (move_uploaded_file не примет файл, подставленный в обход формы)
	$tempArchivePath = TMP_PATH . '/archive.zip';
	if (!move_uploaded_file($fileData['tmp_name'], $tempArchivePath)) {
		return ['success' => false, 'errors' => ['Не удалось сохранить загруженный файл на сервере.']];
	}

	// шаг 3. распаковываем архив
	$extractedDir = TMP_PATH . '/extracted';
	$extractResult = extractZipArchive($tempArchivePath, $extractedDir);
	if (!$extractResult['success']) {
		return $extractResult;
	}

	// шаг 4. проверяем, что в архиве полный набор данных сайта
	$newSiteDir = findSiteRoot($extractedDir);
	$siteProblems = findSiteProblems($newSiteDir);
	if ($siteProblems !== []) {
		return ['success' => false, 'errors' => $siteProblems];
	}

	// шаг 5. удаляем старый сайт вместе со статистикой и переносим на его место новый
	if (!replaceDirectory($newSiteDir, SITE_PATH)) {
		return ['success' => false, 'errors' => ['Не удалось заменить каталог site. Проверьте права доступа к папке lab5.']];
	}

	// шаг 6. создаём файлы статистики с нулевыми счётчиками
	$siteData = loadSiteData(SITE_PATH);
	$statsResult = createStatisticsFiles($siteData['pages'], $siteData['tagMap']);
	if (!$statsResult['success']) {
		return $statsResult;
	}

	return ['success' => true, 'errors' => []];
}

//Главная функция загрузки: принимает $_FILES['site_archive'] и руководит всем процессом
function installSiteFromUpload(array|null $fileData): array
{
	if ($fileData === null || ($fileData['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
		return ['success' => false, 'errors' => [getUploadErrorMessage($fileData ?? [])]];
	}

	// временная папка всегда должна начинаться с чистого состояния
	if (!resetDirectory(TMP_PATH)) {
		return ['success' => false, 'errors' => ['Не удалось создать временную папку. Проверьте права доступа к папке lab5.']];
	}

	// временные файлы удаляем и при успехе, и при ошибке
	$installResult = processUploadedArchive($fileData);
	removeDirectory(TMP_PATH);

	return $installResult;
}

//Статистика: файлы, счётчики, метрики CTR / CTB / CTI
//Создание файлов статистики с нулевыми счётчиками
function createStatisticsFiles(array $pages, array $tagMap): array
{
	// счётчики баннера страницы: shows — показы, clicks — переходы по баннеру, directVisits — прямые визиты, actions — нажатия кнопки
	$bannerStats = [];
	foreach ($pages as $page) {
		$bannerStats[$page['id']] = [
			'file' => $page['bannerPath'],
			'shows' => 0,
			'clicks' => 0,
			'directVisits' => 0,
			'actions' => 0,
		];
	}

	// счётчики тега: clicks — клики по тегу, pageTransitions — переходы к страницам из списка
	$tagStats = [];
	foreach (array_keys($tagMap) as $tagName) {
		// тег из одних цифр («2026») PHP превращает в ключ-число, поэтому название тега всегда приводим к строке
		$tagStats[(string) $tagName] = [
			'clicks' => 0,
			'pageTransitions' => 0,
		];
	}

	if (!is_dir(STATISTICS_DIR) && !mkdir(STATISTICS_DIR, 0775, true)) {
		return ['success' => false, 'errors' => ['Не удалось создать каталог statistics.']];
	}

	$isBannerSaved = writeJsonFile(BANNER_STATS_FILE, ['banners' => $bannerStats]);
	$isTagSaved = writeJsonFile(TAG_STATS_FILE, ['tags' => $tagStats]);
	if (!$isBannerSaved || !$isTagSaved) {
		return ['success' => false, 'errors' => ['Не удалось записать файлы статистики.']];
	}

	return ['success' => true, 'errors' => []];
}

//Увеличивает на 1 один счётчик в файле статистики: читает файл, меняет число и сохраняет заново
function incrementCounter(string $statsFilePath, string $sectionName, int|string $itemKey, string $counterName): bool
{
	// структура файла: { "banners": { "1": { "shows": 5 } } } — раздел, ключ записи, имя счётчика
	$statsData = readJsonFile($statsFilePath);
	if ($statsData === null || !isset($statsData[$sectionName][$itemKey][$counterName])) {
		return false;
	}

	$statsData[$sectionName][$itemKey][$counterName]++;

	return writeJsonFile($statsFilePath, $statsData);
}

//Увеличивает счётчик баннера страницы (shows, clicks, directVisits или actions)
function incrementBannerStat(int $pageId, string $counterName): bool
{
	return incrementCounter(BANNER_STATS_FILE, 'banners', $pageId, $counterName);
}

//Увеличивает счётчик тега (clicks или pageTransitions)
function incrementTagStat(string $tagName, string $counterName): bool
{
	return incrementCounter(TAG_STATS_FILE, 'tags', $tagName, $counterName);
}

//Считает процент: часть / итог * 100, округлённый до двух знаков. Одна функция для CTR, CTB и CTI
function calculatePercent(float $part, float $total): float
{
	// на ноль делить нельзя — возвращаем 0
	if ($total == 0.0) {
		return 0.0;
	}

	return round($part / $total * 100, 2);
}

//Построение таблицы по баннерам и страницам: счётчики из banner_stats.json и метрики CTR, CTB, CTI
function buildBannerReport(array $pages, array|null $bannerStats): array
{
	$counterNames = ['shows', 'clicks', 'directVisits', 'actions'];
	$zeroCounters = ['shows' => 0, 'clicks' => 0, 'directVisits' => 0, 'actions' => 0];

	$rows = [];
	$totals = $zeroCounters;
	foreach ($pages as $page) {
		$counters = $bannerStats['banners'][$page['id']] ?? $zeroCounters;

		$rows[] = [
			'id' => $page['id'],
			'title' => $page['title'],
			'bannerPath' => $page['bannerPath'],
			'shows' => $counters['shows'],
			'clicks' => $counters['clicks'],
			'directVisits' => $counters['directVisits'],
			'actions' => $counters['actions'],
			'ctr' => calculatePercent($counters['clicks'], $counters['shows']),
			'ctb' => calculatePercent($counters['actions'], $counters['clicks']),
			'cti' => calculatePercent($counters['clicks'], $counters['clicks'] + $counters['directVisits']),
		];

		foreach ($counterNames as $counterName) {
			$totals[$counterName] += $counters[$counterName];
		}
	}

	$totals['ctr'] = calculatePercent($totals['clicks'], $totals['shows']);
	$totals['ctb'] = calculatePercent($totals['actions'], $totals['clicks']);
	$totals['cti'] = calculatePercent($totals['clicks'], $totals['clicks'] + $totals['directVisits']);

	return ['rows' => $rows, 'totals' => $totals];
}

//Построение таблицы по облаку тегов: тег, его страницы и счётчики из tag_stats.json
function buildTagReport(array $tagMap, array $pages, array|null $tagStats): array
{
	// названия тегов приводим к строкам (тег «2026» PHP превращает в ключ-число) и сортируем по алфавиту
	$tagNames = array_map('strval', array_keys($tagMap));
	usort($tagNames, 'compareTagNames');

	$rows = [];
	foreach ($tagNames as $tagName) {
		$pageTitles = [];
		foreach ($tagMap[$tagName] as $pageId) {
			$pageTitles[] = $pages[$pageId]['title'];
		}

		$counters = $tagStats['tags'][$tagName] ?? ['clicks' => 0, 'pageTransitions' => 0];
		$rows[] = [
			'name' => $tagName,
			'pageTitles' => $pageTitles,
			'clicks' => $counters['clicks'],
			'pageTransitions' => $counters['pageTransitions'],
		];
	}

	return $rows;
}

//Облако тегов
//Сравнивает два тега по алфавиту без учёта регистра. Используется как правило сортировки в usort()
function compareTagNames(string $firstTag, string $secondTag): int
{
	return strcmp(mb_strtolower($firstTag), mb_strtolower($secondTag));
}

//Подбирает размер шрифта тега: самый редкий — 12px, самый частый — 26px, остальные между ними
function getTagFontSize(int $tagWeight, int $minWeight, int $maxWeight): int
{
	$minFontSize = 12;
	$maxFontSize = 26;

	// у всех тегов одинаковый вес — возвращаем средний размер
	if ($maxWeight === $minWeight) {
		return (int) (($minFontSize + $maxFontSize) / 2);
	}

	$weightShare = ($tagWeight - $minWeight) / ($maxWeight - $minWeight);

	return (int) round($minFontSize + $weightShare * ($maxFontSize - $minFontSize));
}

//Построение облака тегов: вес тега (у скольких страниц он есть), размер шрифта и сортировка по алфавиту
function buildTagCloud(array $tagMap): array
{
	// количество страниц у каждого тега
	$weights = array_map('count', $tagMap);
	$minWeight = $weights === [] ? 0 : min($weights);
	$maxWeight = $weights === [] ? 0 : max($weights);

	$tagCloud = [];
	foreach ($tagMap as $tagName => $pageIds) {
		// тег из одних цифр («2026») PHP превращает в ключ-число, поэтому название тега приводим к строке
		$tagName = (string) $tagName;
		$weight = count($pageIds);
		$tagCloud[] = [
			'name' => $tagName,
			'pageIds' => $pageIds,
			'weight' => $weight,
			'fontSize' => getTagFontSize($weight, $minWeight, $maxWeight),
		];
	}

	usort($tagCloud, function (array $firstTag, array $secondTag) {
		return compareTagNames($firstTag['name'], $secondTag['name']);
	});

	return $tagCloud;
}

//GET-параметры и текст страницы
//Возвращает строковый GET-параметр (нет параметра — пустая строка, пришёл массивом — null)
function getStringParam(array $queryParams, string $paramName): string|null
{
	if (!array_key_exists($paramName, $queryParams)) {
		return '';
	}

	$paramValue = $queryParams[$paramName];

	// адрес вида ?from[]=1 — параметр пришёл массивом, это ошибка в адресе
	return is_string($paramValue) ? trim($paramValue) : null;
}

//Превращает значение GET-параметра в целое положительное число ('3' -> 3), иначе null
function parsePositiveInt(string $paramValue): int|null
{
	if (!ctype_digit($paramValue)) {
		return null;
	}

	$parsedValue = (int) $paramValue;

	return $parsedValue > 0 ? $parsedValue : null;
}

//Разбивает текст страницы на абзацы по пустой строке
function getPageParagraphs(string $text, string $pageTitle): array
{
	$text = str_replace(["\r\n", "\r"], "\n", $text);

	$paragraphs = [];
	foreach (explode("\n\n", $text) as $paragraph) {
		$paragraph = trim($paragraph);
		if ($paragraph !== '') {
			$paragraphs[] = $paragraph;
		}
	}

	// первый абзац часто повторяет заголовок страницы — не выводим его второй раз
	if (isset($paragraphs[0]) && mb_strtolower($paragraphs[0]) === mb_strtolower(trim($pageTitle))) {
		array_shift($paragraphs);
	}

	return $paragraphs;
}

//Чтение текстового файла страницы и разбиение его на абзацы
function loadPageText(string $sitePath, array $sitePage): array
{
	$text = file_get_contents($sitePath . '/' . $sitePage['textFile']);
	if ($text === false) {
		return ['success' => false, 'error' => 'Не удалось прочитать текстовый файл «' . $sitePage['textFile'] . '».', 'paragraphs' => []];
	}

	return ['success' => true, 'error' => '', 'paragraphs' => getPageParagraphs($text, $sitePage['title'])];
}
?>
