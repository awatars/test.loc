<?php
declare(strict_types=1);

//Настройки подключения к MySQL лежат в отдельном файле — их можно поменять, не трогая функции
require_once __DIR__ . '/config.php';

//Константы
//Таблицы базы в порядке создания: сначала родительские, затем дочерние, которые ссылаются на них внешними ключами
const TABLE_NAMES = ['property_types', 'tenants', 'properties', 'rentals'];

//Действия страниц: '' и add — список и форма добавления, create — сохранить новую запись, edit — форма редактирования, update — сохранить изменения, delete — подтверждение удаления, confirm_delete — удалить
const PAGE_ACTIONS = ['', 'add', 'create', 'edit', 'update', 'delete', 'confirm_delete'];

//Действия, для которых нужна существующая запись — её id приходит в адресе
const RECORD_ACTIONS = ['edit', 'update', 'delete', 'confirm_delete'];

//Тексты запросов выборки для страницы reports.php: функции выполняют эти запросы, а страница показывает текст запроса рядом с результатом
//Объекты указанного типа по возрастанию цены (:type_id — id выбранного типа)
const REPORT_BY_TYPE_SQL = 'SELECT p.id, p.name, p.price, t.name AS type_name
FROM properties p
JOIN property_types t ON t.id = p.type_id
WHERE p.type_id = :type_id
ORDER BY p.price ASC';

//Объекты, которые не сдавались: LEFT JOIN оставляет все объекты, а условие r.id IS NULL — только те, у которых нет записей об аренде
const REPORT_NEVER_RENTED_SQL = 'SELECT p.id, p.name, p.price, t.name AS type_name
FROM properties p
JOIN property_types t ON t.id = p.type_id
LEFT JOIN rentals r ON r.property_id = p.id
WHERE r.id IS NULL
ORDER BY p.name';

//Объекты, которые сдавались более 3 раз: GROUP BY собирает записи аренды по объектам, HAVING отбирает объекты с числом аренд больше 3
const REPORT_OFTEN_RENTED_SQL = 'SELECT p.id, p.name, p.price, t.name AS type_name, COUNT(r.id) AS rentals_count
FROM properties p
JOIN property_types t ON t.id = p.type_id
JOIN rentals r ON r.property_id = p.id
GROUP BY p.id, p.name, p.price, t.name
HAVING COUNT(r.id) > 3
ORDER BY rentals_count DESC, p.name';

//Арендаторы с числом аренд и средним сроком аренды: LEFT JOIN оставляет и тех, кто ничего не арендовал (0 аренд, среднего срока нет)
const REPORT_TENANT_STATS_SQL = 'SELECT tn.id, tn.last_name, tn.first_name, COUNT(r.id) AS rentals_count, AVG(r.duration_months) AS avg_duration
FROM tenants tn
LEFT JOIN rentals r ON r.tenant_id = tn.id
GROUP BY tn.id, tn.last_name, tn.first_name
ORDER BY tn.last_name, tn.first_name';

//Начальные данные базы. Справочник типов заполняется всегда; объекты, арендаторы и аренда — демонстрационные записи, чтобы сразу видеть списки и результаты запросов выборки
const PROPERTY_TYPE_NAMES = ['Квартира', 'Дом', 'Гараж', 'Офис', 'Склад'];

//type — название типа из PROPERTY_TYPE_NAMES
const DEMO_PROPERTIES = [
	['type' => 'Квартира', 'name' => '1-комнатная квартира на Ленина, 12', 'price' => '25000.00'],
	['type' => 'Квартира', 'name' => '2-комнатная квартира на Пушкина, 5', 'price' => '34000.00'],
	['type' => 'Дом', 'name' => 'Дом на Набережной, 21', 'price' => '75000.00'],
	['type' => 'Гараж', 'name' => 'Гараж на Садовой, 3', 'price' => '5000.00'],
	['type' => 'Офис', 'name' => 'Офис в БЦ «Вектор», 3 этаж', 'price' => '120000.00'],
	['type' => 'Склад', 'name' => 'Склад на Заводской, 8', 'price' => '90000.00'],
	['type' => 'Квартира', 'name' => '3-комнатная квартира на Мира, 44', 'price' => '45000.00'],
];

//lastName, firstName — фамилия и имя арендатора
const DEMO_TENANTS = [
	['lastName' => 'Иванов', 'firstName' => 'Пётр'],
	['lastName' => 'Петрова', 'firstName' => 'Анна'],
	['lastName' => 'Сидоров', 'firstName' => 'Олег'],
	['lastName' => 'Козлова', 'firstName' => 'Мария'],
	['lastName' => 'Смирнов', 'firstName' => 'Алексей'],
];

//propertyIndex, tenantIndex — номера записей в списках DEMO_PROPERTIES и DEMO_TENANTS (счёт с нуля).
//Первый объект сдаётся 4 раза — для запроса «сдавались более 3 раз»; гараж и квартира на Мира не сдавались ни разу, Смирнов ничего не арендовал
const DEMO_RENTALS = [
	['propertyIndex' => 0, 'tenantIndex' => 3, 'startDate' => '2021-09-01', 'durationMonths' => 24],
	['propertyIndex' => 0, 'tenantIndex' => 2, 'startDate' => '2023-10-01', 'durationMonths' => 9],
	['propertyIndex' => 0, 'tenantIndex' => 1, 'startDate' => '2024-08-01', 'durationMonths' => 6],
	['propertyIndex' => 0, 'tenantIndex' => 0, 'startDate' => '2025-03-01', 'durationMonths' => 12],
	['propertyIndex' => 1, 'tenantIndex' => 2, 'startDate' => '2025-01-15', 'durationMonths' => 4],
	['propertyIndex' => 1, 'tenantIndex' => 0, 'startDate' => '2025-07-01', 'durationMonths' => 11],
	['propertyIndex' => 2, 'tenantIndex' => 1, 'startDate' => '2025-04-01', 'durationMonths' => 36],
	['propertyIndex' => 4, 'tenantIndex' => 0, 'startDate' => '2024-05-01', 'durationMonths' => 18],
	['propertyIndex' => 5, 'tenantIndex' => 3, 'startDate' => '2024-02-15', 'durationMonths' => 12],
];

//Подключение к MySQL и состояние базы
//Создаёт подключение PDO. $dsnSuffix — часть строки подключения с именем базы; пустая строка — подключение к серверу без выбора базы
function createConnection(string $dsnSuffix = ''): PDO
{
	// DSN — строка подключения: сервер, порт и кодировка utf8mb4 (в ней есть русские буквы)
	$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4' . $dsnSuffix;
	$options = [
		// при ошибке запроса PDO бросает исключение PDOException — страница его перехватывает и показывает понятное сообщение
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		// fetch() и fetchAll() возвращают строку таблицы как массив вида ['id' => 1, 'name' => '...']
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		// подготовленные выражения выполняет сам MySQL: текст запроса и данные уходят на сервер по отдельности
		PDO::ATTR_EMULATE_PREPARES => false,
	];

	return new PDO($dsn, DB_USER, DB_PASS, $options);
}

//Подключение к серверу MySQL без выбора базы — нужно, чтобы создать базу данных
function connectToServer(): PDO
{
	return createConnection();
}

//Подключение к базе rental
function connectToDatabase(): PDO
{
	return createConnection(';dbname=' . DB_NAME);
}

//Код ошибки MySQL из исключения PDO (например, 1062 — повторяющееся уникальное значение, 1451 — нарушение внешнего ключа)
function getMysqlErrorCode(PDOException $exception): int
{
	// errorInfo — массив [SQLSTATE-код, код ошибки MySQL, текст ошибки]; у ошибки подключения код лежит в нём же
	return (int) ($exception->errorInfo[1] ?? $exception->getCode());
}

//Понятный текст ошибки подключения к MySQL по её коду
function getConnectionErrorMessage(PDOException $exception): string
{
	$mysqlErrorCode = getMysqlErrorCode($exception);
	$errorMessages = [
		2002 => 'Сервер MySQL не отвечает. Запустите модуль MySQL (MariaDB) в панели управления XAMPP.',
		2003 => 'Сервер MySQL не отвечает. Запустите модуль MySQL (MariaDB) в панели управления XAMPP.',
		1044 => 'У пользователя «' . DB_USER . '» нет прав на работу с базой данных «' . DB_NAME . '».',
		1045 => 'MySQL не принял пользователя «' . DB_USER . '»: неверное имя или пароль. Проверьте настройки в config.php.',
		1049 => 'База данных «' . DB_NAME . '» ещё не создана. Нажмите «Инициализировать базу данных» на главной странице лабораторной работы.',
	];

	return $errorMessages[$mysqlErrorCode] ?? ('Ошибка подключения к MySQL (код ' . $mysqlErrorCode . '): ' . $exception->getMessage());
}

//Понятный текст ошибки запроса к MySQL по её коду. Эти ошибки срабатывают только в обход проверки формы (например, при изменении базы напрямую в phpMyAdmin)
function getQueryErrorMessage(PDOException $exception): string
{
	$mysqlErrorCode = getMysqlErrorCode($exception);
	$errorMessages = [
		1044 => 'У пользователя «' . DB_USER . '» нет прав на это действие. Создайте базу данных «' . DB_NAME . '» вручную в phpMyAdmin или дайте пользователю права.',
		1062 => 'Запись не сохранена: такое значение уже есть в таблице, оно должно быть уникальным.',
		1146 => 'Таблица не найдена: база данных не инициализирована. Нажмите «Инициализировать базу данных» на главной странице лабораторной работы.',
		1264 => 'Запись не сохранена: число в одном из полей слишком велико.',
		1406 => 'Запись не сохранена: текст в одном из полей слишком длинный.',
		1451 => 'Нельзя удалить или изменить запись: на неё ссылаются записи других таблиц.',
		1452 => 'Связанная запись не найдена: проверьте значения, выбранные в списках.',
		3819 => 'Значение одного из полей выходит за допустимые пределы.',
		4025 => 'Значение одного из полей выходит за допустимые пределы.',
	];

	return $errorMessages[$mysqlErrorCode] ?? ('Ошибка базы данных (код ' . $mysqlErrorCode . '): ' . $exception->getMessage());
}

//Состояние базы данных: pdo — подключение (null, если сервер недоступен или база не создана), isReady — в базе есть все таблицы, error — текст ошибки подключения ('' — ошибки нет: база просто ещё не инициализирована)
function getDatabaseStatus(): array
{
	try {
		$pdo = connectToDatabase();
	} catch (PDOException $exception) {
		// 1049 — базы ещё нет. Это не ошибка, а состояние «база не инициализирована» (например, на только что установленном XAMPP)
		$isDatabaseMissing = (getMysqlErrorCode($exception) === 1049);

		return ['pdo' => null, 'isReady' => false, 'error' => $isDatabaseMissing ? '' : getConnectionErrorMessage($exception)];
	}

	return ['pdo' => $pdo, 'isReady' => isDatabaseInitialized($pdo), 'error' => ''];
}

//Проверяет, что в базе есть все таблицы из TABLE_NAMES
function isDatabaseInitialized(PDO $pdo): bool
{
	$tableNames = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

	return array_diff(TABLE_NAMES, $tableNames) === [];
}

//Число записей в каждой таблице базы: ['property_types' => 5, 'tenants' => 5, ...]. Нужно для отчёта о состоянии базы на главной странице
function getTableRowCounts(PDO $pdo): array
{
	$rowCounts = [];
	foreach (TABLE_NAMES as $tableName) {
		// имя таблицы подставляется из константы TABLE_NAMES, а не из формы: имя таблицы нельзя передать параметром в подготовленное выражение
		$rowCounts[$tableName] = (int) $pdo->query('SELECT COUNT(*) FROM ' . $tableName)->fetchColumn();
	}

	return $rowCounts;
}

//Инициализация базы данных
//Создаёт базу и таблицы, заполняет справочник типов и демонстрационные данные. Повторный вызов возвращает базу к начальному состоянию
function initializeDatabase(): array
{
	try {
		$serverPdo = connectToServer();
	} catch (PDOException $exception) {
		return ['success' => false, 'error' => getConnectionErrorMessage($exception)];
	}

	try {
		// IF NOT EXISTS — база создаётся, только если её ещё нет
		$serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

		$pdo = connectToDatabase();
		createTables($pdo);
		seedInitialData($pdo);
	} catch (PDOException $exception) {
		return ['success' => false, 'error' => 'Не удалось инициализировать базу данных. ' . getQueryErrorMessage($exception)];
	}

	return ['success' => true, 'error' => ''];
}

//Создаёт таблицы. Сначала удаляет старые — поэтому после инициализации база всегда в одном и том же состоянии
function createTables(PDO $pdo): void
{
	// удаляем в порядке, обратном созданию: таблицу, на которую ссылаются внешние ключи, удалить нельзя
	foreach (array_reverse(TABLE_NAMES) as $tableName) {
		$pdo->exec('DROP TABLE IF EXISTS ' . $tableName);
	}

	// id — первичный ключ; AUTO_INCREMENT — MySQL сам назначает каждой новой записи очередной номер; UNIQUE — названия типов не повторяются
	$pdo->exec('CREATE TABLE property_types (
		id INT AUTO_INCREMENT PRIMARY KEY,
		name VARCHAR(50) NOT NULL UNIQUE
	) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

	$pdo->exec('CREATE TABLE tenants (
		id INT AUTO_INCREMENT PRIMARY KEY,
		last_name VARCHAR(50) NOT NULL,
		first_name VARCHAR(50) NOT NULL
	) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

	// FOREIGN KEY ... REFERENCES — внешний ключ: type_id обязан быть id существующего типа. ON DELETE RESTRICT — удалить тип, на который есть ссылка, нельзя (каскадное удаление запрещено заданием)
	$pdo->exec('CREATE TABLE properties (
		id INT AUTO_INCREMENT PRIMARY KEY,
		type_id INT NOT NULL,
		name VARCHAR(100) NOT NULL,
		price DECIMAL(10,2) NOT NULL,
		CONSTRAINT fk_properties_type FOREIGN KEY (type_id) REFERENCES property_types (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
		CONSTRAINT chk_properties_price CHECK (price > 0)
	) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

	// CHECK — ограничение на значение: срок аренды от 1 до 1200 месяцев (100 лет)
	$pdo->exec('CREATE TABLE rentals (
		id INT AUTO_INCREMENT PRIMARY KEY,
		property_id INT NOT NULL,
		tenant_id INT NOT NULL,
		start_date DATE NOT NULL,
		duration_months INT NOT NULL,
		CONSTRAINT fk_rentals_property FOREIGN KEY (property_id) REFERENCES properties (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
		CONSTRAINT fk_rentals_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
		CONSTRAINT chk_rentals_duration CHECK (duration_months BETWEEN 1 AND 1200)
	) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}

//Заполняет таблицы начальными данными внутри одной транзакции: либо запишутся все записи, либо ни одной
function seedInitialData(PDO $pdo): void
{
	// prepare — готовит запрос один раз, execute — выполняет его для каждой записи со своими значениями
	$pdo->beginTransaction();

	try {
		// id типов по названиям — нужны объектам аренды
		$typeIds = [];
		$statement = $pdo->prepare('INSERT INTO property_types (name) VALUES (:name)');
		foreach (PROPERTY_TYPE_NAMES as $typeName) {
			$statement->execute(['name' => $typeName]);
			$typeIds[$typeName] = (int) $pdo->lastInsertId();
		}

		// id созданных объектов и арендаторов в том же порядке, что и в DEMO_PROPERTIES и DEMO_TENANTS, — нужны записям об аренде
		$propertyIds = [];
		$statement = $pdo->prepare('INSERT INTO properties (type_id, name, price) VALUES (:type_id, :name, :price)');
		foreach (DEMO_PROPERTIES as $propertyData) {
			$statement->execute(['type_id' => $typeIds[$propertyData['type']], 'name' => $propertyData['name'], 'price' => $propertyData['price']]);
			$propertyIds[] = (int) $pdo->lastInsertId();
		}

		$tenantIds = [];
		$statement = $pdo->prepare('INSERT INTO tenants (last_name, first_name) VALUES (:last_name, :first_name)');
		foreach (DEMO_TENANTS as $tenantData) {
			$statement->execute(['last_name' => $tenantData['lastName'], 'first_name' => $tenantData['firstName']]);
			$tenantIds[] = (int) $pdo->lastInsertId();
		}

		$statement = $pdo->prepare('INSERT INTO rentals (property_id, tenant_id, start_date, duration_months) VALUES (:property_id, :tenant_id, :start_date, :duration_months)');
		foreach (DEMO_RENTALS as $rentalData) {
			$statement->execute([
				'property_id' => $propertyIds[$rentalData['propertyIndex']],
				'tenant_id' => $tenantIds[$rentalData['tenantIndex']],
				'start_date' => $rentalData['startDate'],
				'duration_months' => $rentalData['durationMonths'],
			]);
		}
	} catch (PDOException $exception) {
		// при ошибке отменяем все вставки этой транзакции и передаём ошибку дальше
		$pdo->rollBack();
		throw $exception;
	}

	$pdo->commit();
}

//Работа с полями формы (все формы отправляются методом GET, поэтому данные формы приходят в $_GET)
//Возвращает значение текстового поля без пробелов по краям (нужно, чтобы после отправки формы в поле остался введённый текст). Нет поля или пришло массивом — пустая строка
function getFormField(array $formData, string $fieldName): string
{
	$fieldValue = $formData[$fieldName] ?? '';

	return is_string($fieldValue) ? trim($fieldValue) : '';
}

//Значение списка (select) или поля с номером: целое положительное число ('3' -> 3). Нет поля, пустое значение или пришло массивом — null
function getFormInt(array $formData, string $fieldName): int|null
{
	$fieldValue = getFormField($formData, $fieldName);
	if (!ctype_digit($fieldValue) || strlen($fieldValue) > 9) {
		return null;
	}

	$intValue = (int) $fieldValue;

	return $intValue > 0 ? $intValue : null;
}

//Общие помощники: сообщения, переходы, форматирование
//Текст сообщения о результате операции по коду из адреса (?message=added). Код ищется только в списке $messageTexts страницы — произвольный текст из адреса не выводится
function getStatusMessage(array $messageTexts, string $messageKey): string
{
	return $messageTexts[$messageKey] ?? '';
}

//Перенаправляет браузер на другой адрес и останавливает скрипт. После добавления или удаления записи в адресе не должно остаться данных формы, иначе обновление страницы повторит операцию
function redirectTo(string $url): void
{
	header('Location: ' . $url);
	exit;
}

//Проверяет, что для действия нужна существующая запись (её id приходит в адресе)
function isRecordAction(string $pageAction): bool
{
	return in_array($pageAction, RECORD_ACTIONS, true);
}

//Выбирает форму слова по числу: 1 запись, 2 записи, 5 записей
function getPluralForm(int $count, string $one, string $few, string $many): string
{
	$lastTwoDigits = $count % 100;
	$lastDigit = $count % 10;

	// числа 11–19 всегда требуют формы «много»: 11 записей, 15 объектов
	if ($lastTwoDigits >= 11 && $lastTwoDigits <= 19) {
		return $many;
	}
	if ($lastDigit === 1) {
		return $one;
	}
	if ($lastDigit >= 2 && $lastDigit <= 4) {
		return $few;
	}

	return $many;
}

//Возвращает ' selected', если вариант списка $optionValue — выбранный, иначе пустую строку. Нужно, чтобы после отправки формы в списке осталось выбранное значение
function getSelectedAttribute(int $optionValue, int $selectedValue): string
{
	return $optionValue === $selectedValue ? ' selected' : '';
}

//Дата из базы в русском формате: '2025-03-01' -> '01.03.2025'
function formatDate(string $date): string
{
	return implode('.', array_reverse(explode('-', $date)));
}

//Цена для вывода: '35000.50' -> '35 000,50'
function formatPrice(string $price): string
{
	return number_format((float) $price, 2, ',', ' ');
}

//Средний срок аренды для вывода с двумя знаками после запятой. null — арендатор ещё ничего не арендовал, выводим прочерк
function formatAverage(string|null $average): string
{
	return $average === null ? '—' : number_format((float) $average, 2, ',', ' ');
}

//Начальные данные страницы, пока ничего не найдено и не отправлено. $formValues — пустые значения полей формы этой страницы
function getEmptyPageData(array $formValues): array
{
	return [
		'errors' => [],
		'redirectUrl' => '',
		'pageAction' => '',
		'currentRecord' => null,
		'deleteText' => '',
		'isDeleteAllowed' => false,
		'isEditForm' => false,
		'formTitle' => 'Добавление записи',
		'formAction' => 'create',
		'formValues' => $formValues,
	];
}

//Проверка введённых значений (срабатывает до обращения к базе, поэтому пользователь сразу получает понятное сообщение)
//Проверяет обязательное текстовое поле: не пустое и не длиннее $maxLength символов (столько вмещает колонка таблицы). Возвращает текст ошибки или пустую строку
function validateRequiredText(string $value, string $fieldLabel, int $maxLength): string
{
	if ($value === '') {
		return 'Поле «' . $fieldLabel . '» не заполнено.';
	}

	$textLength = mb_strlen($value);
	if ($textLength > $maxLength) {
		return 'Поле «' . $fieldLabel . '» длиннее ' . $maxLength . ' символов (сейчас ' . $textLength . ').';
	}

	return '';
}

//Превращает цену из формы в число с точкой: до 8 цифр до запятой и до 2 после (столько вмещает колонка DECIMAL(10,2)), разделитель — точка или запятая. Неверная запись — null
function parsePrice(string $priceText): string|null
{
	// в русской раскладке дробную часть отделяют запятой — приводим её к точке
	$priceText = str_replace(',', '.', $priceText);
	$priceParts = explode('.', $priceText);
	$integerPart = $priceParts[0];
	$fractionPart = $priceParts[1] ?? '';

	// ctype_digit проверяет, что строка состоит только из цифр; после точки должна быть хотя бы одна цифра, второй точки быть не может
	$isIntegerValid = ctype_digit($integerPart) && strlen($integerPart) <= 8;
	$isFractionValid = (count($priceParts) === 1) || (ctype_digit($fractionPart) && strlen($fractionPart) <= 2);
	if (!$isIntegerValid || !$isFractionValid || count($priceParts) > 2 || (float) $priceText <= 0.0) {
		return null;
	}

	return $priceText;
}

//Превращает продолжительность аренды из формы в целое число месяцев от 1 до 1200. Неверная запись — null
function parseDurationMonths(string $monthsText): int|null
{
	if (!ctype_digit($monthsText) || strlen($monthsText) > 4) {
		return null;
	}

	$durationMonths = (int) $monthsText;

	return $durationMonths >= 1 && $durationMonths <= 1200 ? $durationMonths : null;
}

//Проверяет дату из формы в формате ГГГГ-ММ-ДД (так её отправляет поле type="date"). Возвращает настоящую дату или null. Границы 1000–9999 годы — диапазон типа DATE в MySQL
function parseDate(string $dateText): string|null
{
	$dateParts = explode('-', $dateText);
	if (count($dateParts) !== 3 || strlen($dateParts[0]) !== 4 || strlen($dateParts[1]) !== 2 || strlen($dateParts[2]) !== 2) {
		return null;
	}
	if (!ctype_digit(implode('', $dateParts))) {
		return null;
	}

	// checkdate проверяет дату по календарю: 31 февраля не бывает
	$year = (int) $dateParts[0];
	$month = (int) $dateParts[1];
	$day = (int) $dateParts[2];

	return ($year >= 1000 && checkdate($month, $day, $year)) ? $dateText : null;
}

//Общие помощники запросов
//Выполняет подготовленный запрос с параметром :id и возвращает одну строку или null, если строки с таким id нет
function fetchRowById(PDO $pdo, string $sql, int $id): array|null
{
	$statement = $pdo->prepare($sql);
	$statement->execute(['id' => $id]);

	return $statement->fetch() ?: null;
}

//Выполняет запрос вида SELECT COUNT(*) ... WHERE колонка = :id и возвращает полученное число строк
function countRows(PDO $pdo, string $sql, int $id): int
{
	$statement = $pdo->prepare($sql);
	$statement->execute(['id' => $id]);

	return (int) $statement->fetchColumn();
}

//Типы объекта (справочник)
//Все типы объекта по алфавиту: [['id' => 1, 'name' => 'Дом'], ...]
function getPropertyTypes(PDO $pdo): array
{
	return $pdo->query('SELECT id, name FROM property_types ORDER BY name')->fetchAll();
}

//Все типы объекта с числом объектов аренды каждого типа (0, если объектов нет). LEFT JOIN оставляет и типы, у которых нет объектов
function getPropertyTypesWithCounts(PDO $pdo): array
{
	return $pdo->query('SELECT t.id, t.name, COUNT(p.id) AS property_count
		FROM property_types t
		LEFT JOIN properties p ON p.type_id = t.id
		GROUP BY t.id, t.name
		ORDER BY t.name')->fetchAll();
}

//Тип объекта по его id или null, если типа с таким id нет
function getPropertyTypeById(PDO $pdo, int $typeId): array|null
{
	return fetchRowById($pdo, 'SELECT id, name FROM property_types WHERE id = :id', $typeId);
}

//Тип объекта с таким названием или null, если названия нет. Сравнение проводит MySQL: в кодировке базы оно не зависит от регистра букв
function findPropertyTypeByName(PDO $pdo, string $typeName): array|null
{
	$statement = $pdo->prepare('SELECT id, name FROM property_types WHERE name = :name');
	$statement->execute(['name' => $typeName]);

	return $statement->fetch() ?: null;
}

//Добавляет тип объекта и возвращает id новой записи
function addPropertyType(PDO $pdo, string $name): int
{
	$statement = $pdo->prepare('INSERT INTO property_types (name) VALUES (:name)');
	$statement->execute(['name' => $name]);

	return (int) $pdo->lastInsertId();
}

//Переименовывает тип объекта и возвращает число изменённых строк (0 — название не менялось)
function updatePropertyType(PDO $pdo, int $typeId, string $name): int
{
	$statement = $pdo->prepare('UPDATE property_types SET name = :name WHERE id = :id');
	$statement->execute(['name' => $name, 'id' => $typeId]);

	return $statement->rowCount();
}

//Число объектов аренды данного типа
function countPropertiesByType(PDO $pdo, int $typeId): int
{
	return countRows($pdo, 'SELECT COUNT(*) FROM properties WHERE type_id = :id', $typeId);
}

//Причина, по которой тип объекта нельзя удалить ('' — препятствий нет): тип не удаляют, пока есть объекты этого типа
function getPropertyTypeDeleteBlocker(PDO $pdo, int $typeId, string $typeName): string
{
	$dependentCount = countPropertiesByType($pdo, $typeId);
	if ($dependentCount === 0) {
		return '';
	}

	return 'Тип «' . $typeName . '» нельзя удалить: к нему относятся ' . $dependentCount . ' ' . getPluralForm($dependentCount, 'объект аренды', 'объекта аренды', 'объектов аренды') . '. Сначала удалите эти объекты или измените их тип.';
}

//Удаляет тип объекта, если в нём нет ни одного объекта аренды. Каскадное удаление запрещено заданием
function deletePropertyType(PDO $pdo, int $typeId): array
{
	$propertyType = getPropertyTypeById($pdo, $typeId);
	if ($propertyType === null) {
		return ['success' => false, 'error' => 'Тип объекта с id = ' . $typeId . ' не найден.'];
	}

	// пока есть связанные записи, тип не удаляем — иначе нарушились бы связи с другими таблицами
	$deleteBlocker = getPropertyTypeDeleteBlocker($pdo, $typeId, $propertyType['name']);
	if ($deleteBlocker !== '') {
		return ['success' => false, 'error' => $deleteBlocker];
	}

	$statement = $pdo->prepare('DELETE FROM property_types WHERE id = :id');
	$statement->execute(['id' => $typeId]);

	return ['success' => true, 'error' => ''];
}

//Объекты аренды
//Все объекты аренды вместе с названиями их типов. p и t — короткие имена таблиц, чтобы не писать properties.id
function getProperties(PDO $pdo): array
{
	return $pdo->query('SELECT p.id, p.type_id, t.name AS type_name, p.name, p.price
		FROM properties p
		JOIN property_types t ON t.id = p.type_id
		ORDER BY p.id')->fetchAll();
}

//Объект аренды по его id или null, если объекта с таким id нет
function getPropertyById(PDO $pdo, int $propertyId): array|null
{
	return fetchRowById($pdo, 'SELECT p.id, p.type_id, t.name AS type_name, p.name, p.price
		FROM properties p
		JOIN property_types t ON t.id = p.type_id
		WHERE p.id = :id', $propertyId);
}

//Добавляет объект аренды ($price — строка с точкой, например '35000.50') и возвращает id новой записи
function addProperty(PDO $pdo, int $typeId, string $name, string $price): int
{
	$statement = $pdo->prepare('INSERT INTO properties (type_id, name, price) VALUES (:type_id, :name, :price)');
	$statement->execute(['type_id' => $typeId, 'name' => $name, 'price' => $price]);

	return (int) $pdo->lastInsertId();
}

//Изменяет объект аренды и возвращает число изменённых строк (0 — значения не менялись)
function updateProperty(PDO $pdo, int $propertyId, int $typeId, string $name, string $price): int
{
	$statement = $pdo->prepare('UPDATE properties SET type_id = :type_id, name = :name, price = :price WHERE id = :id');
	$statement->execute(['type_id' => $typeId, 'name' => $name, 'price' => $price, 'id' => $propertyId]);

	return $statement->rowCount();
}

//Число записей об аренде, в которых указан данный объект
function countRentalsByProperty(PDO $pdo, int $propertyId): int
{
	return countRows($pdo, 'SELECT COUNT(*) FROM rentals WHERE property_id = :id', $propertyId);
}

//Причина, по которой объект аренды нельзя удалить ('' — препятствий нет): объект не удаляют, пока есть записи аренды с ним
function getPropertyDeleteBlocker(PDO $pdo, int $propertyId): string
{
	$dependentCount = countRentalsByProperty($pdo, $propertyId);
	if ($dependentCount === 0) {
		return '';
	}

	return 'Объект нельзя удалить: в таблице аренды есть ' . $dependentCount . ' ' . getPluralForm($dependentCount, 'запись', 'записи', 'записей') . ', где он указан. Сначала удалите эти записи.';
}

//Удаляет объект аренды, если нет записей аренды с ним. Каскадное удаление запрещено заданием
function deleteProperty(PDO $pdo, int $propertyId): array
{
	// пока есть связанные записи, объект не удаляем — иначе нарушились бы связи с другими таблицами
	$deleteBlocker = getPropertyDeleteBlocker($pdo, $propertyId);
	if ($deleteBlocker !== '') {
		return ['success' => false, 'error' => $deleteBlocker];
	}

	$statement = $pdo->prepare('DELETE FROM properties WHERE id = :id');
	$statement->execute(['id' => $propertyId]);

	// rowCount — сколько строк удалил запрос; 0 означает, что объекта с таким id уже не было
	$isDeleted = ($statement->rowCount() > 0);

	return ['success' => $isDeleted, 'error' => $isDeleted ? '' : 'Объект аренды с id = ' . $propertyId . ' не найден.'];
}

//Арендаторы
//Все арендаторы в порядке добавления
function getTenants(PDO $pdo): array
{
	return $pdo->query('SELECT id, last_name, first_name FROM tenants ORDER BY id')->fetchAll();
}

//Арендатор по его id или null, если арендатора с таким id нет
function getTenantById(PDO $pdo, int $tenantId): array|null
{
	return fetchRowById($pdo, 'SELECT id, last_name, first_name FROM tenants WHERE id = :id', $tenantId);
}

//Добавляет арендатора и возвращает id новой записи
function addTenant(PDO $pdo, string $lastName, string $firstName): int
{
	$statement = $pdo->prepare('INSERT INTO tenants (last_name, first_name) VALUES (:last_name, :first_name)');
	$statement->execute(['last_name' => $lastName, 'first_name' => $firstName]);

	return (int) $pdo->lastInsertId();
}

//Изменяет арендатора и возвращает число изменённых строк (0 — значения не менялись)
function updateTenant(PDO $pdo, int $tenantId, string $lastName, string $firstName): int
{
	$statement = $pdo->prepare('UPDATE tenants SET last_name = :last_name, first_name = :first_name WHERE id = :id');
	$statement->execute(['last_name' => $lastName, 'first_name' => $firstName, 'id' => $tenantId]);

	return $statement->rowCount();
}

//Число записей об аренде арендатора
function countRentalsByTenant(PDO $pdo, int $tenantId): int
{
	return countRows($pdo, 'SELECT COUNT(*) FROM rentals WHERE tenant_id = :id', $tenantId);
}

//Причина, по которой арендатора нельзя удалить ('' — препятствий нет): арендатора не удаляют, пока есть записи аренды с ним
function getTenantDeleteBlocker(PDO $pdo, int $tenantId): string
{
	$dependentCount = countRentalsByTenant($pdo, $tenantId);
	if ($dependentCount === 0) {
		return '';
	}

	return 'Арендатора нельзя удалить: в таблице аренды есть ' . $dependentCount . ' ' . getPluralForm($dependentCount, 'запись', 'записи', 'записей') . ', где он указан. Сначала удалите эти записи.';
}

//Удаляет арендатора, если нет записей аренды с ним. Каскадное удаление запрещено заданием
function deleteTenant(PDO $pdo, int $tenantId): array
{
	// пока есть связанные записи, арендатора не удаляем — иначе нарушились бы связи с другими таблицами
	$deleteBlocker = getTenantDeleteBlocker($pdo, $tenantId);
	if ($deleteBlocker !== '') {
		return ['success' => false, 'error' => $deleteBlocker];
	}

	$statement = $pdo->prepare('DELETE FROM tenants WHERE id = :id');
	$statement->execute(['id' => $tenantId]);

	$isDeleted = ($statement->rowCount() > 0);

	return ['success' => $isDeleted, 'error' => $isDeleted ? '' : 'Арендатор с id = ' . $tenantId . ' не найден.'];
}

//Аренда
//Все записи об аренде с названиями объектов и именами арендаторов. total_price — полная стоимость (цена за месяц × срок), end_date — дата окончания (начало + срок)
function getRentals(PDO $pdo): array
{
	return $pdo->query('SELECT r.id, r.property_id, r.tenant_id, r.start_date, r.duration_months,
		p.name AS property_name, p.price, t.name AS type_name, tn.last_name, tn.first_name,
		p.price * r.duration_months AS total_price,
		DATE_ADD(r.start_date, INTERVAL r.duration_months MONTH) AS end_date
		FROM rentals r
		JOIN properties p ON p.id = r.property_id
		JOIN property_types t ON t.id = p.type_id
		JOIN tenants tn ON tn.id = r.tenant_id
		ORDER BY r.id')->fetchAll();
}

//Запись об аренде по её id или null, если записи с таким id нет
function getRentalById(PDO $pdo, int $rentalId): array|null
{
	return fetchRowById($pdo, 'SELECT r.id, r.property_id, r.tenant_id, r.start_date, r.duration_months,
		p.name AS property_name, tn.last_name, tn.first_name
		FROM rentals r
		JOIN properties p ON p.id = r.property_id
		JOIN tenants tn ON tn.id = r.tenant_id
		WHERE r.id = :id', $rentalId);
}

//Добавляет запись об аренде и возвращает id новой записи
function addRental(PDO $pdo, int $propertyId, int $tenantId, string $startDate, int $durationMonths): int
{
	$statement = $pdo->prepare('INSERT INTO rentals (property_id, tenant_id, start_date, duration_months) VALUES (:property_id, :tenant_id, :start_date, :duration_months)');
	$statement->execute(['property_id' => $propertyId, 'tenant_id' => $tenantId, 'start_date' => $startDate, 'duration_months' => $durationMonths]);

	return (int) $pdo->lastInsertId();
}

//Изменяет запись об аренде и возвращает число изменённых строк (0 — значения не менялись)
function updateRental(PDO $pdo, int $rentalId, int $propertyId, int $tenantId, string $startDate, int $durationMonths): int
{
	$statement = $pdo->prepare('UPDATE rentals SET property_id = :property_id, tenant_id = :tenant_id, start_date = :start_date, duration_months = :duration_months WHERE id = :id');
	$statement->execute(['property_id' => $propertyId, 'tenant_id' => $tenantId, 'start_date' => $startDate, 'duration_months' => $durationMonths, 'id' => $rentalId]);

	return $statement->rowCount();
}

//Удаляет запись об аренде. На неё не ссылаются другие таблицы, поэтому препятствий для удаления нет
function deleteRental(PDO $pdo, int $rentalId): array
{
	$statement = $pdo->prepare('DELETE FROM rentals WHERE id = :id');
	$statement->execute(['id' => $rentalId]);

	$isDeleted = ($statement->rowCount() > 0);

	return ['success' => $isDeleted, 'error' => $isDeleted ? '' : 'Запись об аренде с id = ' . $rentalId . ' не найдена.'];
}

//Проверка форм (читают поля из адреса и проверяют их; values — проверенные значения для сохранения, errors — список ошибок)
//Читает поля формы типа объекта из адреса
function getPropertyTypeFormValues(array $queryParams): array
{
	return ['name' => getFormField($queryParams, 'name')];
}

//Проверяет название типа: не пустое, до 50 символов (длина колонки name) и не совпадает с названием другого типа. $currentTypeId — id редактируемого типа (0 — тип добавляют)
function validatePropertyTypeValues(array $formValues, PDO $pdo, int $currentTypeId): array
{
	$errors = [];
	$typeName = $formValues['name'];

	$nameError = validateRequiredText($typeName, 'Название типа', 50);
	if ($nameError !== '') {
		$errors[] = $nameError;
	} else {
		// своё название типу оставляем — повтором считается название другого типа
		$sameType = findPropertyTypeByName($pdo, $typeName);
		if ($sameType !== null && (int) $sameType['id'] !== $currentTypeId) {
			$errors[] = 'Тип объекта с названием «' . $typeName . '» уже существует.';
		}
	}

	return ['values' => ['name' => $typeName], 'errors' => $errors];
}

//Читает поля формы объекта аренды из адреса. type_id — id выбранного типа (0 — тип не выбран)
function getPropertyFormValues(array $queryParams): array
{
	return [
		'type_id' => getFormInt($queryParams, 'type_id') ?? 0,
		'name' => getFormField($queryParams, 'name'),
		'price' => getFormField($queryParams, 'price'),
	];
}

//Проверяет значения объекта аренды: тип выбран и существует в справочнике, название не длиннее 100 символов (длина колонки name), цена — положительное число
function validatePropertyValues(array $formValues, PDO $pdo): array
{
	$errors = [];

	// тип нельзя ввести руками — его выбирают из справочника, поэтому проверяем, что такой тип существует
	if ($formValues['type_id'] === 0) {
		$errors[] = 'Выберите тип объекта из списка.';
	} elseif (getPropertyTypeById($pdo, $formValues['type_id']) === null) {
		$errors[] = 'Тип объекта с id = ' . $formValues['type_id'] . ' не найден в справочнике.';
	}

	$nameError = validateRequiredText($formValues['name'], 'Название объекта', 100);
	if ($nameError !== '') {
		$errors[] = $nameError;
	}

	$priceValue = parsePrice($formValues['price']);
	if ($priceValue === null) {
		$errors[] = 'Поле «Цена аренды за месяц» должно быть положительным числом: до 8 цифр до запятой и до 2 после (например, 35000 или 35000,50).';
	}

	return [
		'values' => ['type_id' => $formValues['type_id'], 'name' => $formValues['name'], 'price' => $priceValue ?? ''],
		'errors' => $errors,
	];
}

//Читает поля формы арендатора из адреса
function getTenantFormValues(array $queryParams): array
{
	return [
		'last_name' => getFormField($queryParams, 'last_name'),
		'first_name' => getFormField($queryParams, 'first_name'),
	];
}

//Проверяет фамилию и имя: не пустые и не длиннее 50 символов (длина колонок last_name и first_name)
function validateTenantValues(array $formValues): array
{
	$errors = [];

	$lastNameError = validateRequiredText($formValues['last_name'], 'Фамилия', 50);
	if ($lastNameError !== '') {
		$errors[] = $lastNameError;
	}

	$firstNameError = validateRequiredText($formValues['first_name'], 'Имя', 50);
	if ($firstNameError !== '') {
		$errors[] = $firstNameError;
	}

	return ['values' => $formValues, 'errors' => $errors];
}

//Читает поля формы аренды из адреса. property_id и tenant_id — id выбранных в списках объекта и арендатора (0 — ничего не выбрано)
function getRentalFormValues(array $queryParams): array
{
	return [
		'property_id' => getFormInt($queryParams, 'property_id') ?? 0,
		'tenant_id' => getFormInt($queryParams, 'tenant_id') ?? 0,
		'start_date' => getFormField($queryParams, 'start_date'),
		'duration_months' => getFormField($queryParams, 'duration_months'),
	];
}

//Проверяет значения записи об аренде: объект и арендатор выбраны и существуют, дата начала — настоящая дата, продолжительность — целое число месяцев от 1 до 1200
function validateRentalValues(array $formValues, PDO $pdo): array
{
	$errors = [];

	if ($formValues['property_id'] === 0) {
		$errors[] = 'Выберите объект аренды из списка.';
	} elseif (getPropertyById($pdo, $formValues['property_id']) === null) {
		$errors[] = 'Объект аренды с id = ' . $formValues['property_id'] . ' не найден.';
	}

	if ($formValues['tenant_id'] === 0) {
		$errors[] = 'Выберите арендатора из списка.';
	} elseif (getTenantById($pdo, $formValues['tenant_id']) === null) {
		$errors[] = 'Арендатор с id = ' . $formValues['tenant_id'] . ' не найден.';
	}

	$startDateValue = parseDate($formValues['start_date']);
	if ($startDateValue === null) {
		$errors[] = 'Поле «Дата начала аренды» должно быть настоящей датой от 01.01.1000 до 31.12.9999 в формате ГГГГ-ММ-ДД.';
	}

	$durationMonthsValue = parseDurationMonths($formValues['duration_months']);
	if ($durationMonthsValue === null) {
		$errors[] = 'Поле «Продолжительность аренды» должно быть целым числом месяцев от 1 до 1200.';
	}

	return [
		'values' => [
			'property_id' => $formValues['property_id'],
			'tenant_id' => $formValues['tenant_id'],
			'start_date' => $startDateValue ?? '',
			'duration_months' => $durationMonthsValue ?? 0,
		],
		'errors' => $errors,
	];
}

//Запросы выборки для страницы reports.php
//Объекты указанного типа по возрастанию цены
function getPropertiesByType(PDO $pdo, int $typeId): array
{
	$statement = $pdo->prepare(REPORT_BY_TYPE_SQL);
	$statement->execute(['type_id' => $typeId]);

	return $statement->fetchAll();
}

//Объекты, которые не сдавались ни разу
function getNeverRentedProperties(PDO $pdo): array
{
	return $pdo->query(REPORT_NEVER_RENTED_SQL)->fetchAll();
}

//Объекты, которые сдавались более 3 раз, с числом аренд каждого
function getOftenRentedProperties(PDO $pdo): array
{
	return $pdo->query(REPORT_OFTEN_RENTED_SQL)->fetchAll();
}

//Арендаторы с числом аренд и средним сроком аренды каждого (avg_duration — null, если арендатор ничего не арендовал)
function getTenantStatistics(PDO $pdo): array
{
	return $pdo->query(REPORT_TENANT_STATS_SQL)->fetchAll();
}

//Пустые данные страницы reports.php — пока база недоступна
function getEmptyReportsData(): array
{
	return [
		'errors' => [],
		'propertyTypes' => [],
		'selectedTypeId' => 0,
		'propertiesByType' => [],
		'neverRentedProperties' => [],
		'oftenRentedProperties' => [],
		'tenantStatistics' => [],
	];
}

//Данные страницы reports.php: выбранный тип и результаты всех четырёх запросов
function getReportsData(array $queryParams, PDO $pdo): array
{
	$reportsData = getEmptyReportsData();
	$reportsData['propertyTypes'] = getPropertyTypes($pdo);

	// тип для первого запроса — выбранный в списке; если в адресе его нет или такого типа нет — первый по алфавиту
	$requestedTypeId = getFormInt($queryParams, 'type_id');
	$selectedTypeId = ($requestedTypeId === null || getPropertyTypeById($pdo, $requestedTypeId) === null) ? 0 : $requestedTypeId;
	if ($selectedTypeId === 0) {
		if (getFormField($queryParams, 'type_id') !== '') {
			$reportsData['errors'][] = 'Тип объекта с id = ' . getFormField($queryParams, 'type_id') . ' не найден в справочнике. Показан первый тип по алфавиту.';
		}
		$selectedTypeId = (int) ($reportsData['propertyTypes'][0]['id'] ?? 0);
	}
	$reportsData['selectedTypeId'] = $selectedTypeId;

	if ($selectedTypeId > 0) {
		$reportsData['propertiesByType'] = getPropertiesByType($pdo, $selectedTypeId);
	}
	$reportsData['neverRentedProperties'] = getNeverRentedProperties($pdo);
	$reportsData['oftenRentedProperties'] = getOftenRentedProperties($pdo);
	$reportsData['tenantStatistics'] = getTenantStatistics($pdo);

	return $reportsData;
}

//Обработка действий страниц. Страница передаёт сюда $_GET, а получает данные для вывода и адрес для перехода после успешной операции
//Страница types.php — справочник типов объекта. Возвращает: errors — ошибки, redirectUrl — адрес перехода ('' — переход не нужен), pageAction — действие, currentRecord — тип для формы и окна удаления, deleteText — пояснение в окне удаления, isDeleteAllowed — можно ли удалять, isEditForm — показать форму редактирования, formValues — значения полей формы
function processPropertyTypePage(array $queryParams, PDO $pdo): array
{
	$pageData = getEmptyPageData(getPropertyTypeFormValues([]));
	$pageAction = getFormField($queryParams, 'action');
	$currentTypeId = getFormInt($queryParams, 'id') ?? 0;
	$currentType = null;

	try {
		//Неизвестное действие не выполняем — показываем список и сообщение об ошибке
		if (!in_array($pageAction, PAGE_ACTIONS, true)) {
			$pageData['errors'][] = 'Неизвестное действие «' . $pageAction . '».';
			$pageAction = '';
		}

		//Для редактирования и удаления нужна существующая запись — ищем её по id из адреса
		if (isRecordAction($pageAction)) {
			$currentType = ($currentTypeId === 0) ? null : getPropertyTypeById($pdo, $currentTypeId);
			if ($currentType === null) {
				$pageData['errors'][] = ($currentTypeId === 0) ? 'Не указан id типа объекта: нужно целое положительное число.' : 'Тип объекта с id = ' . $currentTypeId . ' не найден.';
				// записи нет — редактировать или удалять нечего, показываем список
				$pageAction = '';
			}
		}
		$pageData['currentRecord'] = $currentType;

		//Добавление и сохранение изменений
		if ($pageAction === 'create' || $pageAction === 'update') {
			$pageData['formValues'] = getPropertyTypeFormValues($queryParams);
			$validationResult = validatePropertyTypeValues($pageData['formValues'], $pdo, $currentTypeId);
			$pageData['errors'] = array_merge($pageData['errors'], $validationResult['errors']);

			if ($validationResult['errors'] === []) {
				if ($pageAction === 'create') {
					addPropertyType($pdo, $validationResult['values']['name']);
					$pageData['redirectUrl'] = 'types.php?message=added';
				} else {
					updatePropertyType($pdo, $currentTypeId, $validationResult['values']['name']);
					$pageData['redirectUrl'] = 'types.php?message=updated';
				}
			}
		}

		//Форма редактирования открыта впервые — берём название типа из базы
		if ($pageAction === 'edit') {
			$pageData['formValues']['name'] = $currentType['name'];
		}

		//Окно удаления: проверяем, есть ли объекты этого типа
		if ($pageAction === 'delete') {
			$deleteBlocker = getPropertyTypeDeleteBlocker($pdo, $currentTypeId, $currentType['name']);
			$pageData['isDeleteAllowed'] = ($deleteBlocker === '');
			$pageData['deleteText'] = ($deleteBlocker === '') ? 'Объектов аренды этого типа нет — тип можно удалить.' : $deleteBlocker;
		}

		//Удаление после подтверждения
		if ($pageAction === 'confirm_delete') {
			$deleteResult = deletePropertyType($pdo, $currentTypeId);
			if ($deleteResult['success']) {
				$pageData['redirectUrl'] = 'types.php?message=deleted';
			} else {
				$pageData['errors'][] = $deleteResult['error'];
			}
		}
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}

	$pageData['pageAction'] = $pageAction;
	$pageData['isEditForm'] = in_array($pageAction, ['edit', 'update'], true);
	$pageData['formAction'] = $pageData['isEditForm'] ? 'update' : 'create';
	$pageData['formTitle'] = $pageData['isEditForm'] ? 'Редактирование типа объекта' : 'Добавление типа объекта';

	return $pageData;
}

//Страница properties.php — объекты аренды. Возвращает те же данные, что processPropertyTypePage, но по объекту аренды
function processPropertyPage(array $queryParams, PDO $pdo): array
{
	$pageData = getEmptyPageData(getPropertyFormValues([]));
	$pageAction = getFormField($queryParams, 'action');
	$currentPropertyId = getFormInt($queryParams, 'id') ?? 0;
	$currentProperty = null;

	try {
		//Неизвестное действие не выполняем — показываем список и сообщение об ошибке
		if (!in_array($pageAction, PAGE_ACTIONS, true)) {
			$pageData['errors'][] = 'Неизвестное действие «' . $pageAction . '».';
			$pageAction = '';
		}

		//Для редактирования и удаления нужна существующая запись — ищем её по id из адреса
		if (isRecordAction($pageAction)) {
			$currentProperty = ($currentPropertyId === 0) ? null : getPropertyById($pdo, $currentPropertyId);
			if ($currentProperty === null) {
				$pageData['errors'][] = ($currentPropertyId === 0) ? 'Не указан id объекта аренды: нужно целое положительное число.' : 'Объект аренды с id = ' . $currentPropertyId . ' не найден.';
				// записи нет — редактировать или удалять нечего, показываем список
				$pageAction = '';
			}
		}
		$pageData['currentRecord'] = $currentProperty;

		//Добавление и сохранение изменений
		if ($pageAction === 'create' || $pageAction === 'update') {
			$pageData['formValues'] = getPropertyFormValues($queryParams);
			$validationResult = validatePropertyValues($pageData['formValues'], $pdo);
			$pageData['errors'] = array_merge($pageData['errors'], $validationResult['errors']);

			if ($validationResult['errors'] === []) {
				$propertyValues = $validationResult['values'];
				if ($pageAction === 'create') {
					addProperty($pdo, $propertyValues['type_id'], $propertyValues['name'], $propertyValues['price']);
					$pageData['redirectUrl'] = 'properties.php?message=added';
				} else {
					updateProperty($pdo, $currentPropertyId, $propertyValues['type_id'], $propertyValues['name'], $propertyValues['price']);
					$pageData['redirectUrl'] = 'properties.php?message=updated';
				}
			}
		}

		//Форма редактирования открыта впервые — берём значения объекта из базы
		if ($pageAction === 'edit') {
			$pageData['formValues'] = [
				'type_id' => (int) $currentProperty['type_id'],
				'name' => $currentProperty['name'],
				'price' => $currentProperty['price'],
			];
		}

		//Окно удаления: проверяем, есть ли записи аренды с этим объектом
		if ($pageAction === 'delete') {
			$deleteBlocker = getPropertyDeleteBlocker($pdo, $currentPropertyId);
			$pageData['isDeleteAllowed'] = ($deleteBlocker === '');
			$pageData['deleteText'] = ($deleteBlocker === '') ? 'Записей об аренде этого объекта нет — объект можно удалить.' : $deleteBlocker;
		}

		//Удаление после подтверждения
		if ($pageAction === 'confirm_delete') {
			$deleteResult = deleteProperty($pdo, $currentPropertyId);
			if ($deleteResult['success']) {
				$pageData['redirectUrl'] = 'properties.php?message=deleted';
			} else {
				$pageData['errors'][] = $deleteResult['error'];
			}
		}
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}

	$pageData['pageAction'] = $pageAction;
	$pageData['isEditForm'] = in_array($pageAction, ['edit', 'update'], true);
	$pageData['formAction'] = $pageData['isEditForm'] ? 'update' : 'create';
	$pageData['formTitle'] = $pageData['isEditForm'] ? 'Редактирование объекта аренды' : 'Добавление объекта аренды';

	return $pageData;
}

//Страница tenants.php — арендаторы. Возвращает те же данные, что processPropertyTypePage, но по арендатору
function processTenantPage(array $queryParams, PDO $pdo): array
{
	$pageData = getEmptyPageData(getTenantFormValues([]));
	$pageAction = getFormField($queryParams, 'action');
	$currentTenantId = getFormInt($queryParams, 'id') ?? 0;
	$currentTenant = null;

	try {
		//Неизвестное действие не выполняем — показываем список и сообщение об ошибке
		if (!in_array($pageAction, PAGE_ACTIONS, true)) {
			$pageData['errors'][] = 'Неизвестное действие «' . $pageAction . '».';
			$pageAction = '';
		}

		//Для редактирования и удаления нужна существующая запись — ищем её по id из адреса
		if (isRecordAction($pageAction)) {
			$currentTenant = ($currentTenantId === 0) ? null : getTenantById($pdo, $currentTenantId);
			if ($currentTenant === null) {
				$pageData['errors'][] = ($currentTenantId === 0) ? 'Не указан id арендатора: нужно целое положительное число.' : 'Арендатор с id = ' . $currentTenantId . ' не найден.';
				// записи нет — редактировать или удалять нечего, показываем список
				$pageAction = '';
			}
		}
		$pageData['currentRecord'] = $currentTenant;

		//Добавление и сохранение изменений
		if ($pageAction === 'create' || $pageAction === 'update') {
			$pageData['formValues'] = getTenantFormValues($queryParams);
			$validationResult = validateTenantValues($pageData['formValues']);
			$pageData['errors'] = array_merge($pageData['errors'], $validationResult['errors']);

			if ($validationResult['errors'] === []) {
				$tenantValues = $validationResult['values'];
				if ($pageAction === 'create') {
					addTenant($pdo, $tenantValues['last_name'], $tenantValues['first_name']);
					$pageData['redirectUrl'] = 'tenants.php?message=added';
				} else {
					updateTenant($pdo, $currentTenantId, $tenantValues['last_name'], $tenantValues['first_name']);
					$pageData['redirectUrl'] = 'tenants.php?message=updated';
				}
			}
		}

		//Форма редактирования открыта впервые — берём фамилию и имя из базы
		if ($pageAction === 'edit') {
			$pageData['formValues'] = [
				'last_name' => $currentTenant['last_name'],
				'first_name' => $currentTenant['first_name'],
			];
		}

		//Окно удаления: проверяем, есть ли записи аренды с этим арендатором
		if ($pageAction === 'delete') {
			$deleteBlocker = getTenantDeleteBlocker($pdo, $currentTenantId);
			$pageData['isDeleteAllowed'] = ($deleteBlocker === '');
			$pageData['deleteText'] = ($deleteBlocker === '') ? 'Записей об аренде с этим арендатором нет — арендатора можно удалить.' : $deleteBlocker;
		}

		//Удаление после подтверждения
		if ($pageAction === 'confirm_delete') {
			$deleteResult = deleteTenant($pdo, $currentTenantId);
			if ($deleteResult['success']) {
				$pageData['redirectUrl'] = 'tenants.php?message=deleted';
			} else {
				$pageData['errors'][] = $deleteResult['error'];
			}
		}
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}

	$pageData['pageAction'] = $pageAction;
	$pageData['isEditForm'] = in_array($pageAction, ['edit', 'update'], true);
	$pageData['formAction'] = $pageData['isEditForm'] ? 'update' : 'create';
	$pageData['formTitle'] = $pageData['isEditForm'] ? 'Редактирование арендатора' : 'Добавление арендатора';

	return $pageData;
}

//Страница rentals.php — сведения об аренде. Возвращает те же данные, что processPropertyTypePage, но по записи об аренде
function processRentalPage(array $queryParams, PDO $pdo): array
{
	$pageData = getEmptyPageData(getRentalFormValues([]));
	$pageAction = getFormField($queryParams, 'action');
	$currentRentalId = getFormInt($queryParams, 'id') ?? 0;
	$currentRental = null;

	try {
		//Неизвестное действие не выполняем — показываем список и сообщение об ошибке
		if (!in_array($pageAction, PAGE_ACTIONS, true)) {
			$pageData['errors'][] = 'Неизвестное действие «' . $pageAction . '».';
			$pageAction = '';
		}

		//Для редактирования и удаления нужна существующая запись — ищем её по id из адреса
		if (isRecordAction($pageAction)) {
			$currentRental = ($currentRentalId === 0) ? null : getRentalById($pdo, $currentRentalId);
			if ($currentRental === null) {
				$pageData['errors'][] = ($currentRentalId === 0) ? 'Не указан id записи об аренде: нужно целое положительное число.' : 'Запись об аренде с id = ' . $currentRentalId . ' не найдена.';
				// записи нет — редактировать или удалять нечего, показываем список
				$pageAction = '';
			}
		}
		$pageData['currentRecord'] = $currentRental;

		//Добавление и сохранение изменений
		if ($pageAction === 'create' || $pageAction === 'update') {
			$pageData['formValues'] = getRentalFormValues($queryParams);
			$validationResult = validateRentalValues($pageData['formValues'], $pdo);
			$pageData['errors'] = array_merge($pageData['errors'], $validationResult['errors']);

			if ($validationResult['errors'] === []) {
				$rentalValues = $validationResult['values'];
				if ($pageAction === 'create') {
					addRental($pdo, $rentalValues['property_id'], $rentalValues['tenant_id'], $rentalValues['start_date'], $rentalValues['duration_months']);
					$pageData['redirectUrl'] = 'rentals.php?message=added';
				} else {
					updateRental($pdo, $currentRentalId, $rentalValues['property_id'], $rentalValues['tenant_id'], $rentalValues['start_date'], $rentalValues['duration_months']);
					$pageData['redirectUrl'] = 'rentals.php?message=updated';
				}
			}
		}

		//Форма редактирования открыта впервые — берём значения записи из базы
		if ($pageAction === 'edit') {
			$pageData['formValues'] = [
				'property_id' => (int) $currentRental['property_id'],
				'tenant_id' => (int) $currentRental['tenant_id'],
				'start_date' => $currentRental['start_date'],
				'duration_months' => (string) $currentRental['duration_months'],
			];
		}

		//Окно удаления: на запись об аренде не ссылаются другие таблицы, поэтому удалить её всегда можно
		if ($pageAction === 'delete') {
			$pageData['isDeleteAllowed'] = true;
			$pageData['deleteText'] = 'На запись об аренде не ссылаются другие таблицы — её можно удалить.';
		}

		//Удаление после подтверждения
		if ($pageAction === 'confirm_delete') {
			$deleteResult = deleteRental($pdo, $currentRentalId);
			if ($deleteResult['success']) {
				$pageData['redirectUrl'] = 'rentals.php?message=deleted';
			} else {
				$pageData['errors'][] = $deleteResult['error'];
			}
		}
	} catch (PDOException $exception) {
		$pageData['errors'][] = getQueryErrorMessage($exception);
	}

	$pageData['pageAction'] = $pageAction;
	$pageData['isEditForm'] = in_array($pageAction, ['edit', 'update'], true);
	$pageData['formAction'] = $pageData['isEditForm'] ? 'update' : 'create';
	$pageData['formTitle'] = $pageData['isEditForm'] ? 'Редактирование записи об аренде' : 'Добавление записи об аренде';

	return $pageData;
}
?>
