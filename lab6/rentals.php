<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — Аренда';

require __DIR__ . '/functions.php';

//Данные страницы: пока база недоступна — пустые
$pageData = getEmptyPageData(getRentalFormValues([]));
$properties = [];
$tenants = [];
$rentals = [];

//Сообщение после добавления, изменения или удаления записи (?message=added и т.д.)
$statusMessage = getStatusMessage([
	'added' => 'Запись об аренде добавлена.',
	'updated' => 'Запись об аренде изменена.',
	'deleted' => 'Запись об аренде удалена.',
], getFormField($_GET, 'message'));

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Обработка действия из адреса: добавить, изменить или удалить запись. После успешной операции страница перенаправляется на себя без данных формы
		$pageData = processRentalPage($_GET, $dbStatus['pdo']);
		if ($pageData['redirectUrl'] !== '') {
			redirectTo($pageData['redirectUrl']);
		}

		$properties = getProperties($dbStatus['pdo']);
		$tenants = getTenants($dbStatus['pdo']);
		$rentals = getRentals($dbStatus['pdo']);
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}
}
$pageErrors = $pageData['errors'];

//Данные таблицы аренды
$showActions = true;
$emptyText = 'В базе нет ни одной записи об аренде';

//Для списков в форме: какие объект и арендатор выбраны и нужны ли пустые варианты «выберите» (они нужны только форме добавления)
$selectedPropertyId = $pageData['formValues']['property_id'];
$selectedTenantId = $pageData['formValues']['tenant_id'];
$hasEmptyOption = !$pageData['isEditForm'];

//Окно удаления: заголовок и скрытые поля формы подтверждения
$deleteTitle = '';
$deleteFields = [];
$cancelUrl = 'rentals.php';
if ($pageData['pageAction'] === 'delete') {
	$deleteTitle = 'Удаление записи об аренде №' . $pageData['currentRecord']['id'];
	$deleteFields = ['action' => 'confirm_delete', 'id' => $pageData['currentRecord']['id']];
}

require __DIR__ . '/includes/top.php';
?>
			<h1>Сведения об аренде</h1>
			<p class="task-desc">
				Запись об аренде связывает объект и арендатора: дата начала и продолжительность в месяцах.
				Дата окончания и полная стоимость считаются запросом: начало + срок и цена за месяц × срок.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<?php if ($pageData['pageAction'] === 'delete'): ?>

					<?php require __DIR__ . '/includes/delete-confirm.php'; ?>

				<?php endif; ?>

				<!--Список записей об аренде-->
				<h2>Список записей об аренде</h2>
				<?php require __DIR__ . '/includes/rentals-table.php'; ?>

				<?php require __DIR__ . '/includes/rental-form.php'; ?>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
