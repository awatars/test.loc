<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 7 — XML-выгрузка';

require __DIR__ . '/xml-functions.php';

//Сообщение после формирования выгрузки или сохранения изменений (?message=exported, ?message=updated)
$statusMessage = getStatusMessage([
	'exported' => 'XML-выгрузка сформирована: файл rentals.xml.',
	'updated' => 'Изменения элемента записаны в файл rentals.xml.',
], getFormField($_GET, 'message'));

//Обработка действия из адреса: сформировать выгрузку, открыть форму редактирования элемента, сохранить изменения.
//Для формирования нужна готовая база; просмотр и редактирование файла работают и без неё
$dbStatus = getDatabaseStatus();
try {
	$pageData = processXmlPage($_GET, $dbStatus['isReady'] ? $dbStatus['pdo'] : null);
} catch (PDOException $exception) {
	$pageData = getEmptyXmlPageData();
	$pageData['errors'][] = getQueryErrorMessage($exception);
}

//После успешной операции страница перенаправляется на себя без данных формы — обновление страницы не повторит её
if ($pageData['redirectUrl'] !== '') {
	redirectTo($pageData['redirectUrl']);
}
$pageErrors = $pageData['errors'];

//Содержимое файла выгрузки через SimpleXML и сведения о файле. Файла ещё нет — это не ошибка, он просто не сформирован
$xmlData = readRentalsXmlFile();
$xmlTuples = $xmlData['tuples'];
$isXmlFileCreated = $xmlData['isCreated'];
if ($isXmlFileCreated && $xmlData['error'] !== '') {
	$pageErrors[] = $xmlData['error'];
}

//Число кортежей, размер и дата изменения файла — для сведения; первые строки файла — чтобы показать его структуру
$xmlFileInfo = $isXmlFileCreated ? getXmlFileInfo($xmlTuples) : ['sizeInBytes' => 0, 'modifiedAt' => '', 'tupleCount' => 0];
$xmlSourceExcerpt = ($isXmlFileCreated && $xmlData['error'] === '') ? getXmlSourceExcerpt(14) : '';

//Готовые атрибуты maxlength для текстовых полей формы редактирования ('' — ограничения по длине нет)
$maxLengthAttributes = [];
foreach (XML_FIELDS as $fieldName => $fieldParameters) {
	$maxLengthAttributes[$fieldName] = ($fieldParameters['maxLength'] === null) ? '' : ' maxlength="' . $fieldParameters['maxLength'] . '"';
}

require __DIR__ . '/includes/top.php';
?>
			<h1>XML-выгрузка данных об аренде</h1>
			<p class="variant-info">Лабораторная работа №7</p>
			<p class="task-desc">
				Выгрузка читает текущие записи об аренде из базы и записывает их в плоский XML-файл.
				Таблица ниже построена по содержимому этого файла, прочитанного через SimpleXML.
				Кнопка «Изменить» открывает форму: новые значения записываются в элемент XML-документа через DOM-парсер.
			</p>

			<?php require __DIR__ . '/includes/messages.php'; ?>

			<?php require __DIR__ . '/includes/xml-export-form.php'; ?>

			<?php if ($pageData['isEditForm']): ?>

				<?php require __DIR__ . '/includes/xml-edit-form.php'; ?>

			<?php endif; ?>

			<?php if ($isXmlFileCreated && $xmlData['error'] === ''): ?>

				<?php require __DIR__ . '/includes/xml-source.php'; ?>

				<?php require __DIR__ . '/includes/xml-data-table.php'; ?>

			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
