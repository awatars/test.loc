<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — Типы объектов';

require __DIR__ . '/functions.php';

//Данные страницы: пока база недоступна — пустые
$pageData = getEmptyPageData(getPropertyTypeFormValues([]));
$propertyTypes = [];

//Сообщение после добавления, изменения или удаления типа (?message=added и т.д.)
$statusMessage = getStatusMessage([
	'added' => 'Тип объекта добавлен.',
	'updated' => 'Тип объекта изменён.',
	'deleted' => 'Тип объекта удалён.',
], getFormField($_GET, 'message'));

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Обработка действия из адреса: добавить, изменить или удалить тип. После успешной операции страница перенаправляется на себя без данных формы
		$pageData = processPropertyTypePage($_GET, $dbStatus['pdo']);
		if ($pageData['redirectUrl'] !== '') {
			redirectTo($pageData['redirectUrl']);
		}

		$propertyTypes = getPropertyTypesWithCounts($dbStatus['pdo']);
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}
}
$pageErrors = $pageData['errors'];

//Окно удаления: заголовок и скрытые поля формы подтверждения
$deleteTitle = '';
$deleteFields = [];
$cancelUrl = 'types.php';
if ($pageData['pageAction'] === 'delete') {
	$deleteTitle = 'Удаление типа «' . $pageData['currentRecord']['name'] . '»';
	$deleteFields = ['action' => 'confirm_delete', 'id' => $pageData['currentRecord']['id']];
}

require __DIR__ . '/includes/top.php';
?>
			<h1>Типы объектов</h1>
			<p class="task-desc">
				Справочник типов объекта заполняется при инициализации базы. Удалить тип нельзя, пока к нему относится
				хотя бы один объект аренды, — иначе нарушилась бы связь между таблицами.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<?php if ($pageData['pageAction'] === 'delete'): ?>

					<?php require __DIR__ . '/includes/delete-confirm.php'; ?>

				<?php endif; ?>

				<!--Справочник типов-->
				<h2>Справочник типов объекта</h2>
				<?php require __DIR__ . '/includes/types-table.php'; ?>

				<?php require __DIR__ . '/includes/type-form.php'; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
