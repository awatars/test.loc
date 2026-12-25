<?php
declare(strict_types=1);
//Константы и базовые пути
define('STORAGE_PATH', dirname(__DIR__) . '/uploads/storage');
define('INPUT_PATH', STORAGE_PATH . '/input');
define('OUTPUT_PATH', STORAGE_PATH . '/output');
define('ARTICLES_PATH', STORAGE_PATH . '/articles');

//Безопасность: валидация путей, проверка на допустимость введенных( приложенных ) файлов
function validateRelativePath(string $relativePath, string $basePath): string|false
{

	if ($relativePath === '' || $relativePath[0] === '/' || $relativePath[0] === '\\') {
		return false;
	}

	$lower = mb_strtolower($relativePath);
	if (str_starts_with($lower, 'input') || str_starts_with($lower, 'output')) {
		return false;
	}

	$realBase = realpath($basePath);
	if ($realBase === false) {
		return false;
	}

	//в Windows realpath возвращает путь с обратными слэшами, поэтому все пути приводим к одному виду — с /
	$realBase = str_replace('\\', '/', $realBase);

	$fullPath = realpath($basePath . '/' . $relativePath);

	if ($fullPath === false) {

		$parts = explode('/', str_replace('\\', '/', $relativePath));
		$normalized = [];
		foreach ($parts as $part) {
			if ($part === '' || $part === '.') {
				continue;
			}
			if ($part === '..') {
				if (empty($normalized)) {
					return false; 
				}
				array_pop($normalized);
			} else {
				$normalized[] = $part;
			}
		}
		//несуществующий путь строим от настоящего пути базового каталога, чтобы оба пути были записаны одинаково
		$fullPath = ($normalized === []) ? $realBase : $realBase . '/' . implode('/', $normalized);
	}

	$fullPath = str_replace('\\', '/', $fullPath);

	if (!str_starts_with($fullPath, $realBase . '/') && $fullPath !== $realBase) {
		return false;
	}

	return $fullPath;
}

function validateArticlesPath(string $relativePath): string|false
{
	return validateRelativePath($relativePath, ARTICLES_PATH);
}

function validateOutputFileName(string $filename): array
{
	$filename = trim($filename);
	if ($filename === '') {
		return [
			'valid' => false,
			'error' => 'Имя выходного файла не может быть пустым.'
		];
	}

	if (str_contains($filename, "\0")) {
		return [
			'valid' => false,
			'error' => 'Имя файла содержит недопустимые символы.'
		];
	}

	if (str_contains($filename, '/') || str_contains($filename, '\\') || str_contains($filename, '..')) {
		return [
			'valid' => false,
			'error' => 'Недопустимое имя файла: запрещено указывать пути и символы перехода по директориям ("..", "/", "\\"). Файл должен сохраняться только внутри каталога output.'
		];
	}

	if (basename($filename) !== $filename) {
		return [
			'valid' => false,
			'error' => 'Недопустимое имя файла. Укажите только имя файла без путей.'
		];
	}

	$ext = mb_strtolower(pathinfo($filename, PATHINFO_EXTENSION));
	if ($ext === '') {
		$filename .= '.txt';
	} elseif ($ext !== 'txt') {
		return [
			'valid' => false,
			'error' => 'Недопустимое расширение файла. Разрешены только текстовые файлы (.txt).'
		];
	}

	$targetPath = OUTPUT_PATH . '/' . $filename;
	$outputDir = realpath(OUTPUT_PATH);
	if ($outputDir === false) {
		return [
			'valid' => false,
			'error' => 'Каталог output не существует.'
		];
	}

	$targetDir = realpath(dirname($targetPath));
	if ($targetDir !== $outputDir) {
		return [
			'valid' => false,
			'error' => 'Попытка выхода за пределы каталога output запрещена.'
		];
	}

	return [
		'valid'    => true,
		'filename' => $filename,
		'path'     => $targetPath
	];
}
//Функция загрузки файла
function uploadFile(array $fileData, string $prefix = ''): array
{
	//поле пришло массивом (так бывает, если в форме поле названо main_file[]) — это не описание одного файла, такого файла нет
	if (!is_int($fileData['error'] ?? null) || !is_string($fileData['name'] ?? null) || !is_string($fileData['tmp_name'] ?? null)) {
		return ['success' => false, 'error' => 'Файл не был загружен.'];
	}

	if ($fileData['error'] !== UPLOAD_ERR_OK) {
		$messages = [
			UPLOAD_ERR_INI_SIZE   => 'Файл превышает допустимый размер (php.ini).',
			UPLOAD_ERR_FORM_SIZE  => 'Файл превышает допустимый размер (форма).',
			UPLOAD_ERR_PARTIAL    => 'Файл загружен лишь частично.',
			UPLOAD_ERR_NO_FILE    => 'Файл не был загружен.',
			UPLOAD_ERR_NO_TMP_DIR => 'Отсутствует временная директория.',
			UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск.',
		];
		$msg = $messages[$fileData['error']] ?? 'Неизвестная ошибка загрузки.';
		return ['success' => false, 'error' => $msg];
	}

	$originalName = $fileData['name'];
	$ext = mb_strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
	if ($ext !== 'txt') {
		return ['success' => false, 'error' => 'Разрешены только текстовые файлы (.txt).'];
	}

	$finfo = finfo_open(FILEINFO_MIME_TYPE);
	$mimeType = finfo_file($finfo, $fileData['tmp_name']);
	finfo_close($finfo);
	if (strpos($mimeType, 'text/') !== 0 && $mimeType !== 'application/octet-stream') {
		return ['success' => false, 'error' => 'Файл не является текстовым (MIME: ' . $mimeType . ').'];
	}

	$saveName = $prefix . basename($originalName);
	$savePath = INPUT_PATH . '/' . $saveName;

	if (!is_dir(INPUT_PATH)) {
		mkdir(INPUT_PATH, 0777, true);
		chmod(INPUT_PATH, 0777);
	}

	if (!move_uploaded_file($fileData['tmp_name'], $savePath)) {
		return ['success' => false, 'error' => 'Не удалось сохранить файл.'];
	}

	return ['success' => true, 'path' => $savePath, 'name' => $saveName];
}
//Загрузка словаря
function loadDictionary(string $filePath): array
{
	// читает содержимое файла
	$content = file_get_contents($filePath);
	if ($content === false) {
		return [];
	}

	//убирает байтовую пометку порядка
	$content = ltrim($content, "\xEF\xBB\xBF");

	// разбиение по строкам
	$words = [];
	$lines = explode("\n", $content);
	foreach ($lines as $line) {
		$line = trim(str_replace("\r", '', $line));
		if ($line === '') {
			continue;
		}

		// разделение слов пробелами и табуляцией и приведение к маленькому регистру
		$lineWords = explode(' ', str_replace("\t", ' ', $line));
		foreach ($lineWords as $w) {
			$w = trim($w);
			if ($w !== '') {
				$words[] = mb_strtolower($w);
			}
		}
	}

	return array_unique($words);
}
//Удаление слов из текста(по заданию)
function removeWordsFromText(string $textContent, array $dictWords): string
{

	//убирает байтовую пометку порядка
	$textContent = ltrim($textContent, "\xEF\xBB\xBF");

	//Разбивает текст по \n на массив строк
	$lines = explode("\n", $textContent);
	$resultLines = [];

	// обрабатывание каждой строки
	foreach ($lines as $line) {
		$line = str_replace("\r", '', $line);
		$resultLine = removeWordsFromLine($line, $dictWords);
		$resultLines[] = $resultLine;
	}

	return implode("\n", $resultLines);
}

//Удаление слов из строки( по заданию)
function removeWordsFromLine(string $line, array $dictWords): string
{
	if ($line === '') {
		return '';
	}

	// разбиение текста на слова и разделители, внизу эта самая проверка
	$tokens = [];
	$currentWord = '';
	$currentSep = '';
	$len = mb_strlen($line);

	for ($i = 0; $i < $len; $i++) {
		$char = mb_substr($line, $i, 1);
		if (isWordChar($char)) {
			if ($currentSep !== '') {
				$tokens[] = ['type' => 'sep', 'value' => $currentSep];
				$currentSep = '';
			}
			$currentWord .= $char;
		} else {
			if ($currentWord !== '') {
				$tokens[] = ['type' => 'word', 'value' => $currentWord];
				$currentWord = '';
			}
			$currentSep .= $char;
		}
	}
	if ($currentWord !== '') {
		$tokens[] = ['type' => 'word', 'value' => $currentWord];
	}
	if ($currentSep !== '') {
		$tokens[] = ['type' => 'sep', 'value' => $currentSep];
	}

	$result = '';
	$prevWasWord = false;

	for ($i = 0; $i < count($tokens); $i++) {
		$token = $tokens[$i];

		if ($token['type'] === 'word') {
			$lowerWord = mb_strtolower($token['value']);
			if (in_array($lowerWord, $dictWords, true)) {

				if (isset($tokens[$i + 1]) && $tokens[$i + 1]['type'] === 'sep') {
					$sep = $tokens[$i + 1]['value'];
					if (trim($sep) === '') {

						$i++;
					}
				}
				$prevWasWord = false;
			} else {
				$result .= $token['value'];
				$prevWasWord = true;
			}
		} else {
			$result .= $token['value'];
			$prevWasWord = false;
		}
	}

	while (mb_strpos($result, '  ') !== false) {
		$result = str_replace('  ', ' ', $result);
	}

	return trim($result);
}

// проверка является ли символ частью слова, если да то пропускаем слово, иначе добавляем токен к результату удаленных слов
function isWordChar(string $char): bool
{

	$code = mb_ord($char);

	if (($code >= 65 && $code <= 90) || ($code >= 97 && $code <= 122)) {
		return true;
	}

	if ($code >= 48 && $code <= 57) {
		return true;
	}

	if (($code >= 0x0410 && $code <= 0x044F) || $code === 0x0401 || $code === 0x0451) {
		return true;
	}

	if ($char === '-') {
		return true;
	}

	return false;
}

//Сохранение результата
function processFileTask(string $mainFilePath, string $dictFilePath, string $outputName): array
{
	$validOut = validateOutputFileName($outputName);
	if (!$validOut['valid']) {
		return ['success' => false, 'error' => $validOut['error']];
	}
	$outputName = $validOut['filename'];
	$outputPath = $validOut['path'];

	$textContent = file_get_contents($mainFilePath);
	if ($textContent === false) {
		return ['success' => false, 'error' => 'Не удалось прочитать основной файл.'];
	}

	$dictWords = loadDictionary($dictFilePath);
	if (empty($dictWords)) {
		return ['success' => false, 'error' => 'Словарь пуст или не удалось его прочитать.'];
	}

	$resultText = removeWordsFromText($textContent, $dictWords);

	if (!is_dir(OUTPUT_PATH)) {
		mkdir(OUTPUT_PATH, 0777, true);
		chmod(OUTPUT_PATH, 0777);
	}

	if (file_put_contents($outputPath, $resultText) === false) {
		return ['success' => false, 'error' => 'Не удалось сохранить выходной файл.'];
	}

	$originalLines = count(explode("\n", str_replace("\r", '', $textContent)));
	$resultLines = count(explode("\n", $resultText));

	return [
		'success'       => true,
		'originalText'  => $textContent,
		'resultText'    => $resultText,
		'dictWords'     => $dictWords,
		'originalLines' => $originalLines,
		'resultLines'   => $resultLines,
		'outputPath'    => $outputPath,
		'outputName'    => $outputName,
	];
}

//getArticleCategory, isDateDirectory, parseDateFromDir, formatDate нужны для построения отчета о файлах
//Определяет рубрику по имени файла
function getArticleCategory(string $filename): string
{
	$lower = mb_strtolower($filename);
	if (mb_strpos($lower, 'sport') === 0) {
		return 'спорт';
	}
	if (mb_strpos($lower, 'tech') === 0) {
		return 'технологии';
	}
	return 'другое';
}

//Проверяет формат DD_MM_YYYY и валидность даты
function isDateDirectory(string $dirName): bool
{
	$parts = explode('_', $dirName);
	if (count($parts) !== 3) {
		return false;
	}

	$day   = $parts[0];
	$month = $parts[1];
	$year  = $parts[2];

	if (strlen($day) !== 2 || strlen($month) !== 2 || strlen($year) !== 4) {
		return false;
	}

	if (!ctype_digit($day) || !ctype_digit($month) || !ctype_digit($year)) {
		return false;
	}

	return checkdate((int)$month, (int)$day, (int)$year);
}

//Преобразует имя каталога в UNIX timestamp для сортировки
function parseDateFromDir(string $dirName): int
{
	$parts = explode('_', $dirName);
	$day   = (int)$parts[0];
	$month = (int)$parts[1];
	$year  = (int)$parts[2];

	return mktime(0, 0, 0, $month, $day, $year);
}

//Преобразует DD_MM_YYYY в DD.MM.YYYY для отображения
function formatDate(string $dirName): string
{
	$parts = explode('_', $dirName);
	return $parts[0] . '.' . $parts[1] . '.' . $parts[2];
}

//Построение отчёта
function buildArticlesReport(string $articlesDir): array
{
	if (!is_dir($articlesDir)) {
		return ['success' => false, 'error' => 'Каталог не существует: ' . $articlesDir];
	}

	$report = [];
	$entries = scandir($articlesDir);

	foreach ($entries as $entry) {
		if ($entry === '.' || $entry === '..') {
			continue;
		}

		$datePath = $articlesDir . '/' . $entry;

		// Эта директория?
		if (!is_dir($datePath)) {
			continue;
		}

		// Соответствует ли правильному написанию даты 
		if (!isDateDirectory($entry)) {
			continue;
		}

		// это нужно для подсчета кол-во рубрик
		$sportCount = 0;
		$techCount  = 0;

		$files = scandir($datePath);
		foreach ($files as $file) {
			if ($file === '.' || $file === '..') {
				continue;
			}

			$filePath = $datePath . '/' . $file;

			if (!is_file($filePath)) {
				continue;
			}

			$ext = mb_strtolower(pathinfo($file, PATHINFO_EXTENSION));
			if ($ext !== 'txt') {
				continue;
			}

			$category = getArticleCategory($file);
			if ($category === 'спорт') {
				$sportCount++;
			} elseif ($category === 'технологии') {
				$techCount++;
			}
		}

		$report[] = [
			'dirName'    => $entry,
			'date'       => formatDate($entry),
			'timestamp'  => parseDateFromDir($entry),
			'sportCount' => $sportCount,
			'techCount'  => $techCount,
			'totalCount' => $sportCount + $techCount,
		];
	}

	usort($report, function ($a, $b) {
		return $a['timestamp'] - $b['timestamp'];
	});

	return ['success' => true, 'data' => $report];
}

//Сохранение отчёта
function saveReport(array $reportData, string $filename = 'report.txt'): string|false
{
	$validOut = validateOutputFileName($filename);
	if (!$validOut['valid']) {
		return false;
	}
	$outputPath = $validOut['path'];

	$lines = [];
	$lines[] = 'Отчёт по статьям';
	$lines[] = str_repeat('=', 60);
	$lines[] = '';
	$lines[] = sprintf('%-15s %-12s %-15s %-10s', 'Дата', 'Спорт', 'Технологии', 'Всего');
	$lines[] = str_repeat('-', 60);

	$totalSport = 0;
	$totalTech  = 0;

	foreach ($reportData as $row) {
		$lines[] = sprintf(
			'%-15s %-12d %-15d %-10d',
			$row['date'],
			$row['sportCount'],
			$row['techCount'],
			$row['totalCount']
		);
		$totalSport += $row['sportCount'];
		$totalTech  += $row['techCount'];
	}

	$lines[] = str_repeat('-', 60);
	$lines[] = sprintf(
		'%-15s %-12d %-15d %-10d',
		'ИТОГО:',
		$totalSport,
		$totalTech,
		$totalSport + $totalTech
	);

	if (!is_dir(OUTPUT_PATH)) {
		mkdir(OUTPUT_PATH, 0777, true);
		chmod(OUTPUT_PATH, 0777);
	}

	$content = implode("\n", $lines);
	if (file_put_contents($outputPath, $content) === false) {
		return false;
	}

	return $outputPath;
}

//Создание каталога
function createDirectory(string $relativePath): array
{
	$fullPath = validateArticlesPath($relativePath);
	if ($fullPath === false) {
		return ['success' => false, 'error' => 'Недопустимый путь. Разрешены только относительные пути внутри articles.'];
	}

	if (is_dir($fullPath)) {
		return ['success' => true, 'message' => 'Каталог уже существует: ' . $relativePath];
	}

	//по этому пути уже лежит файл — создать каталог с таким именем нельзя
	if (file_exists($fullPath)) {
		return ['success' => false, 'error' => 'По этому пути уже находится файл: ' . $relativePath];
	}

	if (mkdir($fullPath, 0777, true)) {
		chmod($fullPath, 0777);
		return ['success' => true, 'message' => 'Каталог создан: ' . $relativePath];
	}

	return ['success' => false, 'error' => 'Не удалось создать каталог.'];
}

//Перенос файла/каталога
function moveItem(string $sourceRelPath, string $destRelPath): array
{
	$sourceFull = validateArticlesPath($sourceRelPath);
	$destFull   = validateArticlesPath($destRelPath);

	if ($sourceFull === false) {
		return ['success' => false, 'error' => 'Недопустимый исходный путь.'];
	}
	if ($destFull === false) {
		return ['success' => false, 'error' => 'Недопустимый целевой путь.'];
	}

	if (!file_exists($sourceFull)) {
		return ['success' => false, 'error' => 'Исходный файл/каталог не существует: ' . $sourceRelPath];
	}

	if (is_file($sourceFull)) {
		$destDir = dirname($destFull);
		if (!is_dir($destDir)) {
			mkdir($destDir, 0755, true);
		}

		if (is_dir($destFull)) {
			$destFull = $destFull . '/' . basename($sourceFull);
		}

		//файл уже лежит в этом каталоге — копировать файл самого на себя нельзя
		if ($destFull === $sourceFull) {
			return ['success' => true, 'message' => 'Файл уже находится в этом каталоге: ' . $sourceRelPath];
		}

		if (copy($sourceFull, $destFull)) {
			unlink($sourceFull);
			return ['success' => true, 'message' => 'Файл перенесён: ' . $sourceRelPath . ' → ' . $destRelPath];
		}
		return ['success' => false, 'error' => 'Не удалось перенести файл.'];
	}

	if (is_dir($sourceFull)) {
		//корень articles переносить нельзя: после копирования он удалится вместе со всеми статьями
		if (realpath($sourceFull) === realpath(ARTICLES_PATH)) {
			return ['success' => false, 'error' => 'Нельзя перенести корневой каталог articles.'];
		}

		//каталог нельзя переносить в самого себя или в свой вложенный каталог — иначе после копирования он удалит сам себя вместе с копией
		if ($destFull === $sourceFull || str_starts_with($destFull, $sourceFull . '/')) {
			return ['success' => false, 'error' => 'Нельзя перенести каталог в самого себя или в его вложенный каталог.'];
		}

		//по целевому пути лежит файл — объединить с ним каталог нельзя
		if (file_exists($destFull) && !is_dir($destFull)) {
			return ['success' => false, 'error' => 'По целевому пути находится файл: ' . $destRelPath];
		}

		//до объединения проверяем имена: если файл из каталога совпадает по имени с каталогом в целевом пути (или наоборот), после копирования он потеряется
		$conflict = findMoveConflict($sourceFull, $destFull);
		if ($conflict !== false) {
			return ['success' => false, 'error' => 'Нельзя перенести каталог: «' . $conflict . '» не перенести в целевой каталог — там уже есть файл или каталог с таким же именем, но другого типа.'];
		}

		if (!is_dir($destFull)) {
			mkdir($destFull, 0755, true);
		}

		//исходный каталог удаляем только после успешного копирования
		if (!mergeDirectories($sourceFull, $destFull)) {
			return ['success' => false, 'error' => 'Не удалось перенести каталог: часть содержимого не скопировалась.'];
		}
		removeDirectoryRecursive($sourceFull);

		return ['success' => true, 'message' => 'Каталог перенесён (объединён): ' . $sourceRelPath . ' → ' . $destRelPath];
	}

	return ['success' => false, 'error' => 'Неизвестный тип объекта.'];
}

//Объединение каталогов. Возвращает true, если всё содержимое скопировалось
function mergeDirectories(string $src, string $dest): bool
{
	$copied = true;
	$entries = scandir($src);
	foreach ($entries as $entry) {
		if ($entry === '.' || $entry === '..') {
			continue;
		}

		$srcItem  = $src . '/' . $entry;
		$destItem = $dest . '/' . $entry;

		if (is_file($srcItem)) {
			if (!copy($srcItem, $destItem)) {
				$copied = false;
			}
		} elseif (is_dir($srcItem)) {
			if (!is_dir($destItem)) {
				mkdir($destItem, 0755, true);
			}
			if (!mergeDirectories($srcItem, $destItem)) {
				$copied = false;
			}
		}
	}

	return $copied;
}

//Проверка конфликта имён до переноса содержимого каталога в другой каталог: файл нельзя записать поверх каталога, а каталог — поверх файла
//Возвращает имя объекта, который не получится перенести, или false, если конфликтов нет
function findMoveConflict(string $srcDir, string $destDir): string|false
{
	$entries = scandir($srcDir);
	foreach ($entries as $entry) {
		if ($entry === '' || $entry === '.' || $entry === '..') {
			continue;
		}

		$srcItem  = $srcDir . '/' . $entry;
		$destItem = $destDir . '/' . $entry;

		//рядом уже есть объект с таким именем, но другого типа
		if (file_exists($destItem) && is_dir($srcItem) !== is_dir($destItem)) {
			return $entry;
		}

		//оба объекта — каталоги: то же сравнение нужно для их содержимого
		if (is_dir($srcItem) && is_dir($destItem)) {
			$conflict = findMoveConflict($srcItem, $destItem);
			if ($conflict !== false) {
				return $conflict;
			}
		}
	}

	return false;
}

//Удаление каталога
function deleteDirectory(string $relativePath): array
{
	$fullPath = validateArticlesPath($relativePath);
	if ($fullPath === false) {
		return ['success' => false, 'error' => 'Недопустимый путь.'];
	}

	if (!is_dir($fullPath)) {
		return ['success' => false, 'error' => 'Каталог не существует: ' . $relativePath];
	}

	$realArticles = realpath(ARTICLES_PATH);
	$realTarget   = realpath($fullPath);
	if ($realTarget === $realArticles) {
		return ['success' => false, 'error' => 'Нельзя удалить корневой каталог articles.'];
	}

	$parentDir = dirname($fullPath);

	//до переноса проверяем имена: если файл из каталога совпадает по имени с каталогом на уровне выше (или каталог — с файлом), после переноса он потеряется
	$conflict = findMoveConflict($fullPath, $parentDir);
	if ($conflict !== false) {
		return ['success' => false, 'error' => 'Каталог не удалён: «' . $conflict . '» не перенести на уровень выше — там уже есть файл или каталог с таким же именем, но другого типа. Ничего не перенесено.'];
	}

	$entries = scandir($fullPath);
	$items = array_diff($entries, ['.', '..']);

	if (empty($items)) {

		if (!rmdir($fullPath)) {
			return ['success' => false, 'error' => 'Не удалось удалить каталог: ' . $relativePath];
		}
		return ['success' => true, 'message' => 'Пустой каталог удалён: ' . $relativePath];
	}

	$movedAll = true;

	foreach ($items as $item) {
		$srcItem  = $fullPath . '/' . $item;
		$destItem = $parentDir . '/' . $item;

		if (is_file($srcItem)) {

			//исходный файл удаляем только после успешного копирования, иначе его содержимое потеряется
			if (copy($srcItem, $destItem)) {
				unlink($srcItem);
			} else {
				$movedAll = false;
			}
		} elseif (is_dir($srcItem)) {
			if (is_dir($destItem)) {

				//исходный каталог удаляем только после успешного копирования
				if (mergeDirectories($srcItem, $destItem)) {
					removeDirectoryRecursive($srcItem);
				} else {
					$movedAll = false;
				}
			} else {

				if (!rename($srcItem, $destItem)) {
					$movedAll = false;
				}
			}
		}
	}

	//в каталоге осталось содержимое — удалять его нельзя
	if (!$movedAll) {
		return ['success' => false, 'error' => 'Каталог не удалён: часть содержимого не удалось перенести на уровень выше.'];
	}

	if (!rmdir($fullPath)) {
		return ['success' => false, 'error' => 'Содержимое перенесено на уровень выше, но сам каталог удалить не удалось: ' . $relativePath];
	}

	return ['success' => true, 'message' => 'Каталог удалён, содержимое перенесено на уровень выше: ' . $relativePath];
}

//Рекурсивное удаление. Используется при переносе каталога (когда исходный каталог нужно полностью удалить после копирования).
function removeDirectoryRecursive(string $dir): void
{
	if (!is_dir($dir)) {
		return;
	}

	$entries = scandir($dir);
	foreach ($entries as $entry) {
		if ($entry === '.' || $entry === '..') {
			continue;
		}

		$path = $dir . '/' . $entry;
		if (is_dir($path)) {
			removeDirectoryRecursive($path);
		} else {
			unlink($path);
		}
	}

	rmdir($dir);
}

//Дерево каталогов
function getDirectoryTree(string $dir, string $prefix = '', int $maxDepth = 5, int $currentDepth = 0): array
{
	$result = [];

	if (!is_dir($dir) || $currentDepth >= $maxDepth) {
		return $result;
	}

	$entries = scandir($dir);
	$items = array_diff($entries, ['.', '..']);
	$items = array_values($items);
	$count = count($items);

	for ($i = 0; $i < $count; $i++) {
		$item = $items[$i];
		$path = $dir . '/' . $item;
		$isLast = ($i === $count - 1);
		$connector = $isLast ? '└── ' : '├── ';
		$subPrefix = $isLast ? '    ' : '│   ';

		$isDir = is_dir($path);
		$result[] = $prefix . $connector . $item . ($isDir ? '/' : '');

		if ($isDir) {
			$subTree = getDirectoryTree($path, $prefix . $subPrefix, $maxDepth, $currentDepth + 1);
			$result = array_merge($result, $subTree);
		}
	}

	return $result;
}

//Работа с полями формы
//Возвращает значение текстового поля без пробелов по краям (нужно, чтобы после отправки формы в поле остался введённый путь). Поле, пришедшее массивом, считает пустым
function getFormField(array $formData, string $fieldName): string
{
	$fieldValue = $formData[$fieldName] ?? '';

	return is_string($fieldValue) ? trim($fieldValue) : '';
}
?>
