<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — База данных «Аренда»';

require __DIR__ . '/functions.php';

$pageErrors = [];
$tableRowCounts = [];

//Сообщение после успешной инициализации (?message=initialized)
$statusMessage = getStatusMessage([
	'initialized' => 'База данных инициализирована: таблицы созданы, начальные данные записаны.',
], getFormField($_GET, 'message'));

//Назначение таблиц — для отчёта о состоянии базы
$tableDescriptions = [
	'property_types' => 'Справочник типов объекта',
	'tenants' => 'Арендаторы',
	'properties' => 'Объекты аренды',
	'rentals' => 'Сведения об аренде',
];

//Действие init — инициализация базы. Если база уже инициализирована, вместо выполнения показывается подтверждение, его отправляет действие confirm_init: повторная инициализация удаляет все данные
$pageAction = getFormField($_GET, 'action');
$isInitRequested = ($pageAction === 'init' || $pageAction === 'confirm_init');
$isInitConfirmed = ($pageAction === 'confirm_init');
if ($pageAction !== '' && !$isInitRequested) {
	$pageErrors[] = 'Неизвестное действие «' . $pageAction . '».';
}

$dbStatus = getDatabaseStatus();

//Инициализация не требует готовой базы: первый раз её запускают на пустом сервере
if ($isInitRequested && (!$dbStatus['isReady'] || $isInitConfirmed)) {
	$initResult = initializeDatabase();
	if ($initResult['success']) {
		redirectTo('index.php?message=initialized');
	}
	$pageErrors[] = $initResult['error'];

	// после ошибки состояние могло измениться (например, база создана, а таблицы — нет), поэтому проверяем его заново
	$dbStatus = getDatabaseStatus();
}

//Число записей в каждой таблице — для отчёта о состоянии базы
if ($dbStatus['isReady']) {
	try {
		$tableRowCounts = getTableRowCounts($dbStatus['pdo']);
	} catch (PDOException $exception) {
		$pageErrors[] = getQueryErrorMessage($exception);
	}
}

//Форма инициализации: на пустой базе она создаёт базу сразу, на готовой базе сначала просит подтвердить пересоздание
$isReinitConfirmShown = ($isInitRequested && !$isInitConfirmed);
$initAction = 'init';
$submitButtonLabel = 'Инициализировать базу данных';
if ($dbStatus['isReady']) {
	$initAction = $isReinitConfirmShown ? 'confirm_init' : 'init';
	$submitButtonLabel = $isReinitConfirmShown ? 'Да, пересоздать базу заново' : 'Инициализировать заново';
}

require __DIR__ . '/includes/top.php';
?>
			<h1>База данных «Аренда»</h1>
			<p class="variant-info">Вариант 2</p>
			<p class="task-desc">
				Лабораторная работа №6: работа с SQL, структура базы данных и CRUD.
				База данных <code>rental</code> хранит типы объектов, объекты аренды, арендаторов и сведения об аренде.
				Записи просматривают, добавляют, изменяют и удаляют через формы на страницах разделов.
			</p>

			<?php require __DIR__ . '/includes/messages.php'; ?>

			<?php require __DIR__ . '/includes/db-status.php'; ?>

			<?php require __DIR__ . '/includes/db-structure.php'; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
