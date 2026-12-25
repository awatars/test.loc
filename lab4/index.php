<?php
// буду писать коменты чтобы было легче вам объянсить на паре, потому что много кода

//Инициализация
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';

require __DIR__ . '/functions.php';

foreach ([STORAGE_PATH, INPUT_PATH, OUTPUT_PATH, ARTICLES_PATH] as $dir) {
	if (!is_dir($dir)) {
		mkdir($dir, 0777, true);
		chmod($dir, 0777);
	}
}

//Дальше по коду просто проверка на существо, вообще существует ли супер массив данных, если нет, то выводим ошибку или создаем пустой массив данных
$fileResult = null;
$fileErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_file') {
	$outputName = getFormField($_POST, 'output_name');

	$validOut = validateOutputFileName($outputName);
	if (!$validOut['valid']) {
		$fileErrors[] = $validOut['error'];
	} else {
		$outputName = $validOut['filename'];
	}

	if (!isset($_FILES['main_file']) || $_FILES['main_file']['error'] === UPLOAD_ERR_NO_FILE) {
		$fileErrors[] = 'Основной текстовый файл не загружен.';
	}

	if (!isset($_FILES['dict_file']) || $_FILES['dict_file']['error'] === UPLOAD_ERR_NO_FILE) {
		$fileErrors[] = 'Файл-словарь не загружен.';
	}

	if (empty($fileErrors)) {

		$mainUpload = uploadFile($_FILES['main_file'], 'main_');
		if (!$mainUpload['success']) {
			$fileErrors[] = 'Основной файл: ' . $mainUpload['error'];
		}

		$dictUpload = uploadFile($_FILES['dict_file'], 'dict_');
		if (!$dictUpload['success']) {
			$fileErrors[] = 'Словарь: ' . $dictUpload['error'];
		}

		if (empty($fileErrors)) {
			$fileResult = processFileTask($mainUpload['path'], $dictUpload['path'], $outputName);
			if (!$fileResult['success']) {
				$fileErrors[] = $fileResult['error'];
			}
		}
	}
}

$reportResult = null;
$reportErrors = [];

//Отчёт и работа с каталогами отправляются методом GET: по регламенту POST разрешён только форме с загрузкой файлов
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'build_report') {
	$articlesRelPath = getFormField($_GET, 'articles_path');
	$reportFileName  = getFormField($_GET, 'report_name');

	$validReport = validateOutputFileName($reportFileName);
	if (!$validReport['valid']) {
		$reportErrors[] = $validReport['error'];
	} else {
		$reportFileName = $validReport['filename'];
	}

	if ($articlesRelPath === '') {

		$articlesFullPath = ARTICLES_PATH;
	} else {
		$articlesFullPath = validateArticlesPath($articlesRelPath);
		if ($articlesFullPath === false) {
			$reportErrors[] = 'Недопустимый путь. Разрешены только относительные пути внутри articles.';
		}
	}

	if (empty($reportErrors)) {
		if (!is_dir($articlesFullPath)) {
			$reportErrors[] = 'Каталог не существует: ' . $articlesRelPath;
		} else {
			$reportResult = buildArticlesReport($articlesFullPath);
			if ($reportResult['success']) {
				$savedPath = saveReport($reportResult['data'], $reportFileName);
				if ($savedPath === false) {

					//файл не записался — результат сбрасываем, иначе страница покажет имя файла, которого нет
					$reportErrors[] = 'Не удалось сохранить отчёт в файл.';
					$reportResult = null;
				} else {
					$reportResult['savedPath'] = $savedPath;
					$reportResult['reportName'] = basename($savedPath);
				}
			} else {
				$reportErrors[] = $reportResult['error'];
			}
		}
	}
}

$dirResult  = null;
$dirErrors  = [];
$dirAction  = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
	$dirAction = $_GET['action'];

	if ($dirAction === 'create_dir') {
		$newDirPath = getFormField($_GET, 'new_dir_path');
		if ($newDirPath === '') {
			$dirErrors[] = 'Путь к каталогу не указан.';
		} else {
			$dirResult = createDirectory($newDirPath);
			if (!$dirResult['success']) {
				$dirErrors[] = $dirResult['error'];
			}
		}
	}

	if ($dirAction === 'move_item') {
		$srcPath  = getFormField($_GET, 'move_src');
		$destPath = getFormField($_GET, 'move_dest');
		if ($srcPath === '' || $destPath === '') {
			$dirErrors[] = 'Укажите исходный и целевой путь.';
		} else {
			$dirResult = moveItem($srcPath, $destPath);
			if (!$dirResult['success']) {
				$dirErrors[] = $dirResult['error'];
			}
		}
	}

	if ($dirAction === 'delete_dir') {
		$delPath = getFormField($_GET, 'del_dir_path');
		if ($delPath === '') {
			$dirErrors[] = 'Путь к каталогу не указан.';
		} else {
			$dirResult = deleteDirectory($delPath);
			if (!$dirResult['success']) {
				$dirErrors[] = $dirResult['error'];
			}
		}
	}
}

$directoryTree = getDirectoryTree(ARTICLES_PATH);

//Что показать в двух полях с именами файлов: введённое значение, а пока форму не отправляли — имя по умолчанию
$outputNameValue = isset($_POST['output_name']) ? getFormField($_POST, 'output_name') : 'result.txt';
$reportNameValue = isset($_GET['report_name']) ? getFormField($_GET, 'report_name') : 'report.txt';

?>
<!DOCTYPE html>
<html lang="ru">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Лаб. 4 — Файлы и каталоги</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="stylesheet" href="../css/menu.css">
	<link rel="stylesheet" href="../css/lab4.css">
</head>
<body>
	<?php require($menuBasePath . '/menu.php'); ?>
	<div class="page-content">
		<div class="container">
			<h1>Лабораторная работа №4 — Файлы и каталоги</h1>
			<p class="variant-info">Вариант 7</p>

			<h2>Часть 1. Обработка текстового файла</h2>
			<p class="task-desc">
				Загрузите основной текстовый файл и файл-словарь. Из основного текста будут удалены
				все слова, которые встречаются в файле-словаре. Результат сохраняется в файл.
			</p>
			<!--Форма загрузки-->
			<form method="POST" enctype="multipart/form-data">
				<input type="hidden" name="action" value="process_file">

				<div class="form-group">
					<label for="main_file">Основной текстовый файл (.txt):</label>
					<input type="file" id="main_file" name="main_file" accept=".txt">
				</div>

				<div class="form-group">
					<label for="dict_file">Файл-словарь (.txt):</label>
					<input type="file" id="dict_file" name="dict_file" accept=".txt">
				</div>

				<div class="form-group">
					<label for="output_name">Имя выходного файла:</label>
					<input type="text" id="output_name" name="output_name" value="<?= htmlspecialchars($outputNameValue) ?>"
						   placeholder="result.txt">
				</div>

				<div class="form-group">
					<input type="submit" value="Обработать файл">
				</div>
			</form>

			<!--Отображение результата-->
			<?php if (!empty($fileErrors)): ?>
				<?php foreach ($fileErrors as $err): ?>
					<div class="error-message"><?= htmlspecialchars($err) ?></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($fileResult !== null && $fileResult['success']): ?>
				<div class="result-box">
					<strong>Файл успешно обработан!</strong><br>
					Результат сохранён: <code><?= htmlspecialchars($fileResult['outputName']) ?></code><br>
					Строк в исходном файле: <strong><?= $fileResult['originalLines'] ?></strong><br>
					Строк в результирующем файле: <strong><?= $fileResult['resultLines'] ?></strong><br>
					Слова из словаря (<?= count($fileResult['dictWords']) ?>):
					<em><?= htmlspecialchars(implode(', ', $fileResult['dictWords'])) ?></em>
				</div>

				<div class="file-comparison">
					<div class="file-block">
						<h3>Исходный текст</h3>
						<pre><?= htmlspecialchars($fileResult['originalText']) ?></pre>
					</div>
					<div class="file-block">
						<h3>Результат (без слов из словаря)</h3>
						<pre><?= htmlspecialchars($fileResult['resultText']) ?></pre>
					</div>
				</div>
			<?php endif; ?>

			<h2>Часть 2. Отчёт по статьям</h2>
			<p class="task-desc">
				Укажите относительный путь к каталогу статей (внутри articles).
				Для каждой даты будет выведено количество статей по рубрикам «спорт» и «технологии».
				Даты отсортированы по возрастанию.
			</p>

			<!--Форма ввода-->
			<form method="GET">
				<input type="hidden" name="action" value="build_report">

				<div class="form-group">
					<label for="articles_path">Путь к каталогу статей (относительный, пустой = корень):</label>
					<input type="text" id="articles_path" name="articles_path"
						   placeholder="Пустое поле = весь каталог articles"
						   value="<?= htmlspecialchars(getFormField($_GET, 'articles_path')) ?>">
				</div>

				<div class="form-group">
					<label for="report_name">Имя файла отчёта:</label>
					<input type="text" id="report_name" name="report_name" value="<?= htmlspecialchars($reportNameValue) ?>"
						   placeholder="report.txt">
				</div>

				<div class="form-group">
					<input type="submit" value="Построить отчёт">
				</div>
			</form>

			<?php if (!empty($reportErrors)): ?>
				<?php foreach ($reportErrors as $err): ?>
					<div class="error-message"><?= htmlspecialchars($err) ?></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($reportResult !== null && $reportResult['success']): ?>
				<div class="result-box">
					<strong>Отчёт построен!</strong><br>
					Сохранён в файл: <code><?= htmlspecialchars($reportResult['reportName']) ?></code>
				</div>

				<table class="report-table">
					<thead>
						<tr>
							<th>Дата</th>
							<th>Спорт</th>
							<th>Технологии</th>
							<th>Всего</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$totalSport = 0;
						$totalTech  = 0;
						foreach ($reportResult['data'] as $row):
							$totalSport += $row['sportCount'];
							$totalTech  += $row['techCount'];
						?>
							<tr>
								<td><?= htmlspecialchars($row['date']) ?></td>
								<td><?= $row['sportCount'] ?></td>
								<td><?= $row['techCount'] ?></td>
								<td><?= $row['totalCount'] ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<td><strong>Итого</strong></td>
							<td><strong><?= $totalSport ?></strong></td>
							<td><strong><?= $totalTech ?></strong></td>
							<td><strong><?= $totalSport + $totalTech ?></strong></td>
						</tr>
					</tfoot>
				</table>
			<?php endif; ?>

			<h2>Общая задача. Управление каталогами</h2>

			<div class="tree-box">
				<h3>Текущая структура каталога articles/</h3>
				<pre><?php
					if (empty($directoryTree)) {
						echo '(каталог пуст)';
					} else {
						echo htmlspecialchars(implode("\n", $directoryTree));
					}
				?></pre>
			</div>

			<h3>Создать каталог</h3>
			<form method="GET">
				<input type="hidden" name="action" value="create_dir">
				<div class="form-group">
					<label for="new_dir_path">Относительный путь нового каталога:</label>
					<input type="text" id="new_dir_path" name="new_dir_path"
						   placeholder="например: 18_04_2019"
						   value="<?= htmlspecialchars(getFormField($_GET, 'new_dir_path')) ?>">
				</div>
				<div class="form-group">
					<input type="submit" value="Создать">
				</div>
			</form>

			<h3>Перенести файл или каталог</h3>
			<form method="GET">
				<input type="hidden" name="action" value="move_item">
				<div class="form-group">
					<label for="move_src">Исходный путь (относительный):</label>
					<input type="text" id="move_src" name="move_src"
						   placeholder="например: 15_04_2019/sport19.txt"
						   value="<?= htmlspecialchars(getFormField($_GET, 'move_src')) ?>">
				</div>
				<div class="form-group">
					<label for="move_dest">Целевой путь (относительный):</label>
					<input type="text" id="move_dest" name="move_dest"
						   placeholder="например: 17_04_2019/sport19.txt"
						   value="<?= htmlspecialchars(getFormField($_GET, 'move_dest')) ?>">
				</div>
				<div class="form-group">
					<input type="submit" value="Перенести">
				</div>
			</form>

			<h3>Удалить каталог</h3>
			<form method="GET">
				<input type="hidden" name="action" value="delete_dir">
				<div class="form-group">
					<label for="del_dir_path">Путь к каталогу для удаления:</label>
					<input type="text" id="del_dir_path" name="del_dir_path"
						   placeholder="например: 18_04_2019"
						   value="<?= htmlspecialchars(getFormField($_GET, 'del_dir_path')) ?>">
				</div>
				<div class="form-group">
					<input type="submit" value="Удалить">
				</div>
			</form>

			<?php if (!empty($dirErrors)): ?>
				<?php foreach ($dirErrors as $err): ?>
					<div class="error-message"><?= htmlspecialchars($err) ?></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ($dirResult !== null && isset($dirResult['success']) && $dirResult['success']): ?>
				<div class="result-box"><?= htmlspecialchars($dirResult['message']) ?></div>
			<?php endif; ?>

		</div>
	</div>
</body>
</html>
