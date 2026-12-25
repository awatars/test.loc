<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — Арендаторы';

require __DIR__ . '/functions.php';

//Данные страницы: пока база недоступна — пустые
$pageData = getEmptyPageData(getTenantFormValues([]));
$tenants = [];

//Сообщение после добавления, изменения или удаления арендатора (?message=added и т.д.)
$statusMessage = getStatusMessage([
	'added' => 'Арендатор добавлен.',
	'updated' => 'Арендатор изменён.',
	'deleted' => 'Арендатор удалён.',
], getFormField($_GET, 'message'));

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Обработка действия из адреса: добавить, изменить или удалить арендатора. После успешной операции страница перенаправляется на себя без данных формы
		$pageData = processTenantPage($_GET, $dbStatus['pdo']);
		if ($pageData['redirectUrl'] !== '') {
			redirectTo($pageData['redirectUrl']);
		}

		$tenants = getTenants($dbStatus['pdo']);
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}
}
$pageErrors = $pageData['errors'];

//Данные таблицы арендаторов
$tenantRows = $tenants;
$showActions = true;
$emptyText = 'В базе нет ни одного арендатора';

//Окно удаления: заголовок и скрытые поля формы подтверждения
$deleteTitle = '';
$deleteFields = [];
$cancelUrl = 'tenants.php';
if ($pageData['pageAction'] === 'delete') {
	$deleteTitle = 'Удаление арендатора ' . $pageData['currentRecord']['last_name'] . ' ' . $pageData['currentRecord']['first_name'];
	$deleteFields = ['action' => 'confirm_delete', 'id' => $pageData['currentRecord']['id']];
}

require __DIR__ . '/includes/top.php';
?>
			<h1>Арендаторы</h1>
			<p class="task-desc">
				Арендатор — человек, который снимает объект. Удалить арендатора нельзя, пока есть записи аренды с ним.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<?php if ($pageData['pageAction'] === 'delete'): ?>

					<?php require __DIR__ . '/includes/delete-confirm.php'; ?>

				<?php endif; ?>

				<!--Список арендаторов-->
				<h2>Список арендаторов</h2>
				<?php require __DIR__ . '/includes/tenants-table.php'; ?>

				<?php require __DIR__ . '/includes/tenant-form.php'; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
