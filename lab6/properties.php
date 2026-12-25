<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — Объекты аренды';

require __DIR__ . '/functions.php';

//Данные страницы: пока база недоступна — пустые
$pageData = getEmptyPageData(getPropertyFormValues([]));
$propertyTypes = [];
$properties = [];

//Сообщение после добавления, изменения или удаления объекта (?message=added и т.д.)
$statusMessage = getStatusMessage([
	'added' => 'Объект аренды добавлен.',
	'updated' => 'Объект аренды изменён.',
	'deleted' => 'Объект аренды удалён.',
], getFormField($_GET, 'message'));

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Обработка действия из адреса: добавить, изменить или удалить объект. После успешной операции страница перенаправляется на себя без данных формы
		$pageData = processPropertyPage($_GET, $dbStatus['pdo']);
		if ($pageData['redirectUrl'] !== '') {
			redirectTo($pageData['redirectUrl']);
		}

		$propertyTypes = getPropertyTypes($dbStatus['pdo']);
		$properties = getProperties($dbStatus['pdo']);
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}
}
$pageErrors = $pageData['errors'];

//Данные таблицы объектов
$propertyRows = $properties;
$showActions = true;
$emptyText = 'В базе нет ни одного объекта аренды';

//Для списка типов в форме: какой тип выбран и нужен ли пустой вариант «выберите тип» (он нужен только форме добавления)
$selectedTypeId = $pageData['formValues']['type_id'];
$hasEmptyOption = !$pageData['isEditForm'];

//Окно удаления: заголовок и скрытые поля формы подтверждения
$deleteTitle = '';
$deleteFields = [];
$cancelUrl = 'properties.php';
if ($pageData['pageAction'] === 'delete') {
	$deleteTitle = 'Удаление объекта «' . $pageData['currentRecord']['name'] . '»';
	$deleteFields = ['action' => 'confirm_delete', 'id' => $pageData['currentRecord']['id']];
}

require __DIR__ . '/includes/top.php';
?>
			<h1>Объекты аренды</h1>
			<p class="task-desc">
				Объект — это то, что сдаётся в аренду: у него есть тип из справочника, название и цена за месяц.
				Удалить объект нельзя, пока есть записи аренды с ним.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<?php if ($pageData['pageAction'] === 'delete'): ?>

					<?php require __DIR__ . '/includes/delete-confirm.php'; ?>

				<?php endif; ?>

				<!--Список объектов-->
				<h2>Список объектов аренды</h2>
				<?php require __DIR__ . '/includes/properties-table.php'; ?>

				<?php require __DIR__ . '/includes/property-form.php'; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
