<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 7 — Импорт CSV';

require __DIR__ . '/import-functions.php';

//Отчёт об импорте (null — импорт ещё не запускали), ошибки страницы
//и сообщение об успешной операции ('' — на этой странице результат показывается отчётом, а не сообщением)
$importReport = null;
$pageErrors = [];
$statusMessage = '';

//Файл, выбранный в списке «выбор файла», — остаётся выбранным и после отправки формы
$selectedFileName = '';

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Загрузка файла через форму. Метод POST разрешён регламентом только для форм с загрузкой файлов
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$importReport = importUploadedCsvFile($_FILES['csv_file'] ?? null, $dbStatus['pdo']);
		} else {
			//Выбор файла из папки csv — GET-форма с action=import
			$pageAction = getFormField($_GET, 'action');
			if ($pageAction === 'import') {
				$selectedFileName = getFormField($_GET, 'file');
				$importReport = importCsvFileFromFolder($selectedFileName, $dbStatus['pdo']);
			} elseif ($pageAction !== '') {
				$pageErrors[] = 'Неизвестное действие «' . $pageAction . '».';
			}
		}
	} catch (PDOException $exception) {
		$pageErrors[] = 'Импорт не выполнен, изменения в базе не сохранены. ' . getQueryErrorMessage($exception);
	}
}

//Файлы папки csv — для списка «выбор файла»
$availableFileNames = getAvailableCsvFileNames();

//Текст отчёта о новых записях справочников ('' — импорт не запускали или ничего не создано)
$createdReferencesText = ($importReport === null) ? '' : getCreatedReferencesText($importReport);

require __DIR__ . '/includes/top.php';
?>
			<h1>Импорт CSV-файла</h1>
			<p class="variant-info">Лабораторная работа №7</p>
			<p class="task-desc">
				CSV-файл читается построчно, значение каждой строки проверяется и исправляется регулярными выражениями.
				Строка, которую нельзя исправить однозначно, пропускается. Исправленные строки попадают в базу: тип, объект и арендатор
				сверяются со справочниками (нет записи — создаётся), сама аренда записывается в таблицу <code>rentals</code>.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<?php require __DIR__ . '/includes/import-form.php'; ?>

				<?php if ($importReport !== null): ?>

					<?php require __DIR__ . '/includes/import-report.php'; ?>

				<?php endif; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
