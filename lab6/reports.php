<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 6 — Запросы выборки';

require __DIR__ . '/functions.php';

//Данные страницы: пока база недоступна — пустые
$reportsData = getEmptyReportsData();
$statusMessage = '';

$dbStatus = getDatabaseStatus();
if ($dbStatus['isReady']) {
	try {
		//Четыре запроса выборки выполняются функциями, эта страница только выводит их результаты
		$reportsData = getReportsData($_GET, $dbStatus['pdo']);
	} catch (PDOException $exception) {
		$reportsData['errors'][] = getQueryErrorMessage($exception);
	}
}
$pageErrors = $reportsData['errors'];

//Данные для списков и таблиц страницы: типы — для списка в форме первого запроса, остальные — строки таблиц
$propertyTypes = $reportsData['propertyTypes'];
$oftenRentedProperties = $reportsData['oftenRentedProperties'];
$tenantStatistics = $reportsData['tenantStatistics'];

//Для списка типов в форме первого запроса: пустой вариант не нужен — какой-то тип выбран всегда
$selectedTypeId = $reportsData['selectedTypeId'];
$hasEmptyOption = false;

//Два запроса дают таблицу объектов, но с разными строками. Колонка «Действия» в запросах не нужна
$propertyTables = [
	'byType' => ['rows' => $reportsData['propertiesByType'], 'emptyText' => 'Нет объектов выбранного типа'],
	'neverRented' => ['rows' => $reportsData['neverRentedProperties'], 'emptyText' => 'Все объекты хотя бы раз сдавались'],
];
$showActions = false;

require __DIR__ . '/includes/top.php';
?>
			<h1>Запросы выборки</h1>
			<p class="task-desc">
				Запросы из задания к варианту. Под заголовком каждого запроса показан его текст: слово после двоеточия
				(например, :type_id) — именованный параметр, вместо него PDO подставляет значение при выполнении запроса.
			</p>

			<?php if (!$dbStatus['isReady']): ?>

				<?php require __DIR__ . '/includes/db-not-ready.php'; ?>

			<?php else: ?>
				<?php require __DIR__ . '/includes/messages.php'; ?>

				<!--Запрос 1: объекты указанного типа по возрастанию цены-->
				<h2>1. Объекты указанного типа, упорядоченные по возрастанию цены</h2>
				<?php if ($reportsData['propertyTypes'] === []): ?>
					<p>В справочнике нет ни одного типа объекта — запрос выполнять не с чем.</p>
				<?php else: ?>
					<!--Форма выбора типа-->
					<form method="GET" class="filter-form">
						<div class="form-group">
							<label for="type_id">Тип объекта:</label>
							<select id="type_id" name="type_id">
								<?php require __DIR__ . '/includes/type-options.php'; ?>
							</select>
						</div>
						<div class="form-group">
							<input type="submit" value="Показать">
						</div>
					</form>

					<pre class="sql-code"><?= htmlspecialchars(REPORT_BY_TYPE_SQL) ?></pre>

					<?php
					$propertyRows = $propertyTables['byType']['rows'];
					$emptyText = $propertyTables['byType']['emptyText'];
					require __DIR__ . '/includes/properties-table.php';
					?>
				<?php endif; ?>

				<!--Запрос 2: объекты, которые не сдавались-->
				<h2>2. Объекты, которые не сдавались</h2>
				<pre class="sql-code"><?= htmlspecialchars(REPORT_NEVER_RENTED_SQL) ?></pre>

				<?php
				$propertyRows = $propertyTables['neverRented']['rows'];
				$emptyText = $propertyTables['neverRented']['emptyText'];
				require __DIR__ . '/includes/properties-table.php';
				?>

				<!--Запрос 3: объекты, которые сдавались более 3 раз-->
				<h2>3. Объекты, которые сдавались более 3 раз</h2>
				<pre class="sql-code"><?= htmlspecialchars(REPORT_OFTEN_RENTED_SQL) ?></pre>
				<?php require __DIR__ . '/includes/report-often-rented-table.php'; ?>

				<!--Запрос 4: арендаторы с числом аренд и средним сроком-->
				<h2>4. Арендаторы: сколько раз арендовал объекты и средний срок аренды</h2>
				<pre class="sql-code"><?= htmlspecialchars(REPORT_TENANT_STATS_SQL) ?></pre>
				<?php require __DIR__ . '/includes/report-tenant-stats-table.php'; ?>

				<p class="note">
					Прочерк в среднем сроке — арендатор ещё ничего не арендовал: LEFT JOIN оставляет его в списке,
					а AVG по пустому набору сроков возвращает NULL.
				</p>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
