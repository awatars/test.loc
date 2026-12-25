<?php
declare(strict_types=1);

//Функции лабораторной работы №7 по импорту: чтение CSV-файла, проверка и исправление его значений регулярными выражениями, запись в базу данных. Подключение к базе, справочники и проверки значений — общие с лабораторной работой №6
//Общие функции и настройки базы лежат в папке лабораторной работы №6
require_once dirname(__DIR__) . '/lab6/functions.php';

//Ожидаемая строка заголовков CSV-файла предметной области «Аренда»: по ней проверяем, что выбран нужный файл
const CSV_EXPECTED_HEADER = ['object_type', 'object_title', 'monthly_price', 'tenant_full_name', 'started_at', 'duration_months'];

//Названия столбцов CSV по-русски — для сообщений об исправлениях и ошибках
const CSV_FIELD_LABELS = [
	'object_type' => 'Тип объекта',
	'object_title' => 'Название объекта',
	'monthly_price' => 'Цена за месяц',
	'tenant_full_name' => 'Арендатор',
	'started_at' => 'Дата начала аренды',
	'duration_months' => 'Срок аренды',
];

//Папка с CSV-файлами для списка «выбор файла»; в ней лежит файл варианта
const CSV_FOLDER_PATH = __DIR__ . '/csv';

//Чтение CSV-файла
//Убирает BOM — три байта EF BB BF, которые Excel дописывает в начало файла в кодировке UTF-8. Без этого первая ячейка заголовков не совпала бы с ожидаемой
function removeUtf8Bom(string $value): string
{
	$bom = "\xEF\xBB\xBF";

	return str_starts_with($value, $bom) ? substr($value, strlen($bom)) : $value;
}

//Проверяет строку заголовков: первые шесть ячеек после отбрасывания пробелов и приведения к нижнему регистру должны совпасть с CSV_EXPECTED_HEADER, остальных непустых ячеек быть не должно
function isExpectedCsvHeader(array $headerCells): bool
{
	if (count($headerCells) < count(CSV_EXPECTED_HEADER)) {
		return false;
	}

	foreach (CSV_EXPECTED_HEADER as $columnIndex => $expectedName) {
		if (mb_strtolower(trim($headerCells[$columnIndex])) !== $expectedName) {
			return false;
		}
	}

	foreach (array_slice($headerCells, count(CSV_EXPECTED_HEADER)) as $extraCell) {
		if (trim($extraCell) !== '') {
			return false;
		}
	}

	return true;
}

//Проверяет, что все ячейки строки — правильный текст в кодировке UTF-8. Текст в другой кодировке ломает регулярные выражения с флагом u и не принимается базой
function isUtf8Row(array $csvCells): bool
{
	foreach ($csvCells as $cellValue) {
		if (!mb_check_encoding($cellValue, 'UTF-8')) {
			return false;
		}
	}

	return true;
}

//Читает CSV-файл построчно: первая непустая строка — заголовки, остальные — строки данных, каждая получает свой номер
//Возвращает rows — строки вида ['rowNumber' => номер строки данных, 'lineNumber' => номер строки в файле, 'values' => ячейки] и error — текст ошибки, из-за которой файл не прочитан ('' — ошибки нет). Пустые строки пропускаются и номера не занимают
function readCsvFile(string $filePath): array
{
	$csvData = ['rows' => [], 'error' => ''];

	if (!is_file($filePath)) {
		$csvData['error'] = 'Файл не найден на сервере.';
		return $csvData;
	}
	$fileHandle = fopen($filePath, 'rb');
	if ($fileHandle === false) {
		$csvData['error'] = 'Не удалось открыть файл для чтения.';
		return $csvData;
	}

	$isHeaderRead = false;
	$lineNumber = 0;

	// fgetcsv читает одну строку файла и сразу делит её на ячейки по разделителю «;»; в конце файла она возвращает false
	while (($csvCells = fgetcsv($fileHandle, null, ';')) !== false) {
		$lineNumber++;
		$csvCells = array_map('strval', $csvCells);

		// строка без ячеек или из одних пробелов — не данные: пропускаем
		if (count($csvCells) === 1 && trim($csvCells[0]) === '') {
			continue;
		}

		if (!isUtf8Row($csvCells)) {
			$csvData['error'] = 'Файл не в кодировке UTF-8 (первая неподходящая строка — ' . $lineNumber . ').';
			break;
		}

		// первая непустая строка — заголовки: сверяем их с ожидаемыми и в строки данных не добавляем
		if (!$isHeaderRead) {
			$csvCells[0] = removeUtf8Bom($csvCells[0]);
			if (!isExpectedCsvHeader($csvCells)) {
				$csvData['error'] = 'Первая строка файла — не заголовки CSV-файла предметной области «Аренда»: ' . implode(';', CSV_EXPECTED_HEADER) . '. Возможно, выбран файл другой предметной области.';
				break;
			}
			$isHeaderRead = true;
			continue;
		}

		$csvData['rows'][] = ['rowNumber' => count($csvData['rows']) + 1, 'lineNumber' => $lineNumber, 'values' => $csvCells];
	}
	fclose($fileHandle);

	// в файле не было ни одной строки — например, файл пустой
	if ($csvData['error'] === '' && !$isHeaderRead) {
		$csvData['error'] = 'Файл пуст.';
	}

	return $csvData;
}

//Проверка и исправление значений одной строки
//Результат проверки одного значения: value — исправленное значение (null — однозначно исправить нельзя), correction — описание исправления ('' — значение не менялось)
//error — причина, по которой строка пропускается ('' — ошибки нет)
function makeFieldResult(mixed $value, string $correction = '', string $error = ''): array
{
	return ['value' => $value, 'correction' => $correction, 'error' => $error];
}

//Текст описания исправления: «Тип объекта: «  Склад**  » → «Склад»»
function makeCorrectionText(string $fieldLabel, string $rawValue, string $normalizedValue): string
{
	return $fieldLabel . ': «' . $rawValue . '» → «' . $normalizedValue . '»';
}

//Убирает пробелы по краям значения и заменяет подряд идущие пробельные символы одним пробелом
function normalizeSpaces(string $rawValue): string
{
	$trimmedValue = (string) preg_replace('/^\s+|\s+$/u', '', $rawValue);

	return (string) preg_replace('/\s+/u', ' ', $trimmedValue);
}

//Проверяет и чистит текстовое значение — тип или название объекта: убирает лишние символы (все, кроме перечисленных в $allowedCharsPattern) и лишние пробелы
//Следит, чтобы значение не было пустым и не длиннее $maxLength символов
function normalizeTextValue(string $rawValue, string $fieldLabel, int $maxLength, string $allowedCharsPattern): array
{
	$cleanedValue = (string) preg_replace('/[^' . $allowedCharsPattern . ']+/u', '', normalizeSpaces($rawValue));

	if ($cleanedValue === '') {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» не заполнено или состоит только из лишних символов: «' . $rawValue . '».');
	}

	$valueLength = mb_strlen($cleanedValue);
	if ($valueLength > $maxLength) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» длиннее ' . $maxLength . ' символов (сейчас ' . $valueLength . ').');
	}

	$correction = ($cleanedValue === $rawValue) ? '' : makeCorrectionText($fieldLabel, $rawValue, $cleanedValue);

	return makeFieldResult($cleanedValue, $correction);
}

//Проверяет и чистит цену за месяц: убирает лишнее обозначение валюты в конце («р», «руб.») и пробелы между разрядами, запятую меняет на точку
//Остальное должно быть числом: до 8 цифр до запятой и до 2 после — столько вмещает колонка DECIMAL(10,2)
//Не исправляются однозначно: «нет цены» и любой другой текст, отрицательная цена, ноль, больше двух знаков после запятой. Возвращает цену строкой с точкой и двумя знаками после неё — в таком виде она хранится в базе
function normalizeMonthlyPrice(string $rawValue): array
{
	$fieldLabel = CSV_FIELD_LABELS['monthly_price'];
	$priceValue = normalizeSpaces($rawValue);

	// минус лишним символом не считаем: была ли цена положительной по ошибке — неизвестно
	if (preg_match('/-/u', $priceValue) === 1) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» отрицательное: «' . $rawValue . '».');
	}

	$priceValue = (string) preg_replace('/\s*(?:руб\.?|р)$/ui', '', $priceValue);

	// в цене остаются только цифры (пробелы — лишь разделители групп по три цифры) и до двух знаков после запятой или точки; текст вроде «нет цены» этому шаблону не соответствует
	$isPriceValid = (preg_match('/^(?:\d{1,3}(?: \d{3})+|\d{1,8})(?:[,.]\d{1,2})?$/u', $priceValue) === 1);
	if (!$isPriceValid) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» не является ценой (нужно число: до 8 цифр до запятой и до 2 после): «' . $rawValue . '».');
	}

	$priceValue = str_replace([' ', ','], ['', '.'], $priceValue);
	if ((float) $priceValue <= 0.0) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» должно быть больше нуля: «' . $rawValue . '».');
	}

	// цена приводится к двум знакам после точки и тогда, когда не исправлялась, — в таком виде её хранит колонка DECIMAL(10,2)
	$normalizedPrice = number_format((float) $priceValue, 2, '.', '');
	$correction = ($priceValue === $rawValue) ? '' : makeCorrectionText($fieldLabel, $rawValue, $normalizedPrice);

	return makeFieldResult($normalizedPrice, $correction);
}

//Проверяет и чистит поле с человеком: убирает лишние символы и цифры, лишние пробелы, делает первую букву каждого слова заглавной. value — массив ['lastName' => фамилия, 'firstName' => имя]
//Значение должно состоять ровно из двух слов — фамилия и имя: одно слово (только «Сидоров») или три слова однозначно не исправить
function normalizeTenantName(string $rawValue): array
{
	$fieldLabel = CSV_FIELD_LABELS['tenant_full_name'];
	$cleanedValue = (string) preg_replace('/[^\p{L}\s-]+/u', '', normalizeSpaces($rawValue));
	$nameWords = preg_split('/\s+/u', $cleanedValue, -1, PREG_SPLIT_NO_EMPTY);

	// 0 — не заполнено, 1 — нет имени или фамилии, больше 2 — непонятно, какие слова фамилия и имя
	if (count($nameWords) !== 2) {
		$errorText = 'Поле «' . $fieldLabel . '» должно содержать фамилию и имя — два слова, а в нём ' . count($nameWords) . ': «' . $rawValue . '».';
		if ($nameWords === []) {
			$errorText = 'Поле «' . $fieldLabel . '» не заполнено: «' . $rawValue . '».';
		}

		return makeFieldResult(null, '', $errorText);
	}

	$lastName = mb_convert_case($nameWords[0], MB_CASE_TITLE, 'UTF-8');
	$firstName = mb_convert_case($nameWords[1], MB_CASE_TITLE, 'UTF-8');
	if (mb_strlen($lastName) > 50 || mb_strlen($firstName) > 50) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» длиннее 50 символов для фамилии или имени: «' . $rawValue . '».');
	}

	$fullName = $lastName . ' ' . $firstName;
	$correction = ($fullName === $rawValue) ? '' : makeCorrectionText($fieldLabel, $rawValue, $fullName);

	return makeFieldResult(['lastName' => $lastName, 'firstName' => $firstName], $correction);
}

//Проверяет дату начала аренды и приводит её к формату ГГГГ-ММ-ДД — так она хранится в колонке DATE. Дата записана по-русски: день, месяц, год; запись через дефис с годом в начале — ГГГГ-ММ-ДД
//Разделители могут быть точкой, слэшем или дефисом, год — из четырёх цифр или из двух (двузначный год — это 2000-е: 24 → 2024)
function normalizeStartDate(string $rawValue): array
{
	$fieldLabel = CSV_FIELD_LABELS['started_at'];
	$dateValue = (string) preg_replace('/\s+/u', '', $rawValue);

	// $dateParts — найденные части: день, месяц, год (или год, месяц, день)
	$isDayFirst = (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2}|\d{4})$/', $dateValue, $dateParts) === 1);
	$isYearFirst = (!$isDayFirst && preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $dateValue, $dateParts) === 1);
	if (!$isDayFirst && !$isYearFirst) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» записано в неизвестном формате: «' . $rawValue . '».');
	}

	if ($isDayFirst) {
		$day = (int) $dateParts[1];
		$month = (int) $dateParts[2];
		$year = (strlen($dateParts[3]) === 2) ? 2000 + (int) $dateParts[3] : (int) $dateParts[3];
	} else {
		$year = (int) $dateParts[1];
		$month = (int) $dateParts[2];
		$day = (int) $dateParts[3];
	}

	// checkdate сверяется с календарём: 31 февраля и 99-го месяца не бывает; годы меньше 1000 колонка DATE не хранит
	if ($year < 1000 || !checkdate($month, $day, $year)) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» не является настоящей датой: «' . $rawValue . '».');
	}
	$normalizedDate = sprintf('%04d-%02d-%02d', $year, $month, $day);

	// исправлением считается нестандартная запись (другие разделители, короткий год, лишние пробелы); запись вида ДД.ММ.ГГГГ меняется только на служебный формат базы и исправлением не считается
	$isStandardDate = (preg_match('/^\d{2}\.\d{2}\.\d{4}$/u', $rawValue) === 1);
	if ($isStandardDate) {
		return makeFieldResult($normalizedDate);
	}

	// запись ГГГГ-ММ-ДД после исправления выглядит так же — поясняем, что исправлен был формат записи даты
	$correction = makeCorrectionText($fieldLabel, $rawValue, $normalizedDate);
	if ($dateValue === $normalizedDate) {
		$correction .= ' — в файле дата записана как ГГГГ-ММ-ДД';
	}

	return makeFieldResult($normalizedDate, $correction);
}

//Проверяет и чистит срок аренды в месяцах: убирает лишнее слово «мес.» в конце, дробную часть из одних нулей отбрасывает (3,0 → 3)
//Не исправляются однозначно: отрицательный срок, дробное число месяцев (3,5), другие слова («2 года»), ноль и срок больше 1200 — предела колонки
function normalizeDurationMonths(string $rawValue): array
{
	$fieldLabel = CSV_FIELD_LABELS['duration_months'];
	$durationValue = normalizeSpaces($rawValue);

	// минус лишним символом не считаем: был ли срок положительным по ошибке — неизвестно
	if (preg_match('/-/u', $durationValue) === 1) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» отрицательное: «' . $rawValue . '».');
	}

	// остальное должно быть целым числом; $durationParts — [вся запись, целая часть, дробная часть], дробная допустима только из одних нулей
	$durationValue = (string) preg_replace('/\s*мес\.?$/ui', '', $durationValue);
	$isDurationInteger = (preg_match('/^(\d+)(?:[,.](0+))?$/u', $durationValue, $durationParts) === 1);
	if (!$isDurationInteger) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» не является целым числом месяцев: «' . $rawValue . '».');
	}

	$durationMonths = (int) $durationParts[1];
	if ($durationMonths < 1 || $durationMonths > 1200) {
		return makeFieldResult(null, '', 'Поле «' . $fieldLabel . '» должно быть от 1 до 1200: «' . $rawValue . '».');
	}

	$correction = ($rawValue === (string) $durationMonths) ? '' : makeCorrectionText($fieldLabel, $rawValue, (string) $durationMonths);

	return makeFieldResult($durationMonths, $correction);
}

//Проверяет и нормализует значения одной строки CSV — каждый столбец своей функцией
//Возвращает values — исправленные значения для сохранения (ключи — имена столбцов; столбец с арендатором разделён на tenant_last_name и tenant_first_name), corrections — список исправлений, errors — причины, по которым строка пропускается (пустой список — строка готова к импорту)
function normalizeCsvRow(array $csvCells): array
{
	$normalizeResult = ['values' => [], 'corrections' => [], 'errors' => []];

	// столбцов должно быть шесть — по числу полей; где именно потерялся или лишний разделитель «;», однозначно определить нельзя
	$columnCount = count($csvCells);
	if ($columnCount !== count(CSV_EXPECTED_HEADER)) {
		$normalizeResult['errors'][] = 'В строке ' . $columnCount . ' ' . getPluralForm($columnCount, 'столбец', 'столбца', 'столбцов') . ' вместо ' . count(CSV_EXPECTED_HEADER) . '.';

		return $normalizeResult;
	}

	$fieldResults = [
		'object_type' => normalizeTextValue($csvCells[0], CSV_FIELD_LABELS['object_type'], 50, '\p{L}\s-'),
		'object_title' => normalizeTextValue($csvCells[1], CSV_FIELD_LABELS['object_title'], 100, '\p{L}\p{N}\s.,()-'),
		'monthly_price' => normalizeMonthlyPrice($csvCells[2]),
		'tenant_full_name' => normalizeTenantName($csvCells[3]),
		'started_at' => normalizeStartDate($csvCells[4]),
		'duration_months' => normalizeDurationMonths($csvCells[5]),
	];
	foreach ($fieldResults as $fieldResult) {
		if ($fieldResult['error'] !== '') {
			$normalizeResult['errors'][] = $fieldResult['error'];
		}
		if ($fieldResult['correction'] !== '') {
			$normalizeResult['corrections'][] = $fieldResult['correction'];
		}
	}

	// хотя бы одна ошибка — строка не импортируется, собирать для неё значения не нужно
	if ($normalizeResult['errors'] !== []) {
		return $normalizeResult;
	}

	$normalizeResult['values'] = [
		'object_type' => $fieldResults['object_type']['value'],
		'object_title' => $fieldResults['object_title']['value'],
		'monthly_price' => $fieldResults['monthly_price']['value'],
		'tenant_last_name' => $fieldResults['tenant_full_name']['value']['lastName'],
		'tenant_first_name' => $fieldResults['tenant_full_name']['value']['firstName'],
		'started_at' => $fieldResults['started_at']['value'],
		'duration_months' => $fieldResults['duration_months']['value'],
	];

	return $normalizeResult;
}

//Импорт строк CSV в базу данных
//Пустой отчёт об импорте — начальные значения всех счётчиков
function getEmptyImportReport(): array
{
	return [
		'fileName' => '',
		'error' => '',
		'totalCount' => 0,
		'importedCount' => 0,
		'correctedCount' => 0,
		'skippedCount' => 0,
		'duplicateCount' => 0,
		'createdTypeCount' => 0,
		'createdPropertyCount' => 0,
		'createdTenantCount' => 0,
		'correctedRows' => [],
		'skippedRows' => [],
	];
}

//Карты существующих записей для поиска во время импорта. Ключи приведены к нижнему регистру, поэтому «Иванов» и «иванов» находят одну и ту же запись
//Типы объекта: ключ — название типа. Записи берутся функцией лабораторной №6 getPropertyTypes()
function getExistingTypeIds(PDO $pdo): array
{
	$typeIds = [];
	foreach (getPropertyTypes($pdo) as $propertyType) {
		$typeIds[mb_strtolower($propertyType['name'])] = (int) $propertyType['id'];
	}

	return $typeIds;
}

//Объекты аренды: ключ — id типа и название объекта. Объект узнаётся по типу и названию вместе: «Объект Север» — квартира, а склад с тем же названием — другой объект
function getExistingPropertyIds(PDO $pdo): array
{
	$propertyIds = [];
	foreach (getProperties($pdo) as $propertyRow) {
		$propertyIds[(int) $propertyRow['type_id'] . '|' . mb_strtolower($propertyRow['name'])] = (int) $propertyRow['id'];
	}

	return $propertyIds;
}

//Арендаторы: ключ — фамилия и имя через |. Запись находит только совпадение фамилии И имени: «Иванов Иван» и «Иванов Пётр» — разные люди
function getExistingTenantIds(PDO $pdo): array
{
	$tenantIds = [];
	foreach (getTenants($pdo) as $tenantRow) {
		$tenantIds[mb_strtolower($tenantRow['last_name'] . '|' . $tenantRow['first_name'])] = (int) $tenantRow['id'];
	}

	return $tenantIds;
}

//Ключ записи об аренде — объект, арендатор, дата начала и срок. По ключу узнаётся строка, которая уже импортирована
function buildRentalKey(int $propertyId, int $tenantId, string $startDate, int $durationMonths): string
{
	return $propertyId . '|' . $tenantId . '|' . $startDate . '|' . $durationMonths;
}

//Ключи всех записей об аренде в базе: ключ => true
function getExistingRentalKeys(PDO $pdo): array
{
	$rentalKeys = [];
	$rentalRows = $pdo->query('SELECT property_id, tenant_id, start_date, duration_months FROM rentals')->fetchAll();
	foreach ($rentalRows as $rentalRow) {
		$rentalKeys[buildRentalKey((int) $rentalRow['property_id'], (int) $rentalRow['tenant_id'], $rentalRow['start_date'], (int) $rentalRow['duration_months'])] = true;
	}

	return $rentalKeys;
}

//Ищет тип объекта в карте $typeIds, а если его там нет — создаёт новую запись и добавляет её в карту. Возвращает id типа
//Карта передаётся по ссылке, поэтому созданный тип не создаётся повторно на следующей строке файла
function findOrCreatePropertyTypeId(PDO $pdo, string $typeName, array &$typeIds): int
{
	$typeKey = mb_strtolower($typeName);
	if (!isset($typeIds[$typeKey])) {
		$typeIds[$typeKey] = addPropertyType($pdo, $typeName);
	}

	return $typeIds[$typeKey];
}

//Ищет объект аренды в карте $propertyIds или создаёт его
//Новый объект получает цену из первой строки файла, в которой он встретился; цена уже существующего объекта не меняется: цена — свойство объекта, а в файле у одного объекта в разных строках она разная
function findOrCreatePropertyId(PDO $pdo, int $typeId, string $title, string $price, array &$propertyIds): int
{
	$propertyKey = $typeId . '|' . mb_strtolower($title);
	if (!isset($propertyIds[$propertyKey])) {
		$propertyIds[$propertyKey] = addProperty($pdo, $typeId, $title, $price);
	}

	return $propertyIds[$propertyKey];
}

//Ищет арендатора в карте $tenantIds по фамилии и имени или создаёт его
function findOrCreateTenantId(PDO $pdo, string $lastName, string $firstName, array &$tenantIds): int
{
	$tenantKey = mb_strtolower($lastName . '|' . $firstName);
	if (!isset($tenantIds[$tenantKey])) {
		$tenantIds[$tenantKey] = addTenant($pdo, $lastName, $firstName);
	}

	return $tenantIds[$tenantKey];
}

//Импортирует строки CSV в базу данных внутри одной транзакции: либо сохраняются все записи, включая новые справочные, либо ничего. Возвращает отчёт
//Строка с неисправимой ошибкой пропускается; строка, совпадающая с имеющейся записью аренды, повторно не добавляется
function importCsvRows(PDO $pdo, array $csvRows): array
{
	$importReport = getEmptyImportReport();
	$typeIds = getExistingTypeIds($pdo);
	$propertyIds = getExistingPropertyIds($pdo);
	$tenantIds = getExistingTenantIds($pdo);
	$rentalKeys = getExistingRentalKeys($pdo);

	// сколько записей было в справочниках до импорта — чтобы сосчитать, сколько добавилось
	$typeCountBefore = count($typeIds);
	$propertyCountBefore = count($propertyIds);
	$tenantCountBefore = count($tenantIds);

	$pdo->beginTransaction();

	try {
		foreach ($csvRows as $csvRow) {
			$importReport['totalCount']++;

			// проверить и исправить значения; строка с ошибками идёт в список пропущенных
			$normalizeResult = normalizeCsvRow($csvRow['values']);
			if ($normalizeResult['errors'] !== []) {
				$importReport['skippedCount']++;
				$importReport['skippedRows'][] = [
					'rowNumber' => $csvRow['rowNumber'],
					'lineNumber' => $csvRow['lineNumber'],
					'reason' => implode(' ', $normalizeResult['errors']),
					'values' => $csvRow['values'],
				];
				continue;
			}

			// сопоставить значения со справочниками: найти тип, объект и арендатора или создать их
			$rowValues = $normalizeResult['values'];
			$typeId = findOrCreatePropertyTypeId($pdo, $rowValues['object_type'], $typeIds);
			$propertyId = findOrCreatePropertyId($pdo, $typeId, $rowValues['object_title'], $rowValues['monthly_price'], $propertyIds);
			$tenantId = findOrCreateTenantId($pdo, $rowValues['tenant_last_name'], $rowValues['tenant_first_name'], $tenantIds);

			// такая аренда уже есть в базе (например, файл загружают повторно) — записью она не становится
			$rentalKey = buildRentalKey($propertyId, $tenantId, $rowValues['started_at'], $rowValues['duration_months']);
			if (isset($rentalKeys[$rentalKey])) {
				$importReport['duplicateCount']++;
				continue;
			}
			$rentalKeys[$rentalKey] = true;

			addRental($pdo, $propertyId, $tenantId, $rowValues['started_at'], $rowValues['duration_months']);
			$importReport['importedCount']++;
			if ($normalizeResult['corrections'] !== []) {
				$importReport['correctedCount']++;
				$importReport['correctedRows'][] = ['rowNumber' => $csvRow['rowNumber'], 'lineNumber' => $csvRow['lineNumber'], 'corrections' => $normalizeResult['corrections']];
			}
		}
	} catch (PDOException $exception) {
		// при ошибке базы отменяем все изменения этой транзакции — не остаётся ни новых справочных записей, ни аренд — и передаём ошибку странице
		$pdo->rollBack();
		throw $exception;
	}

	$pdo->commit();

	$importReport['createdTypeCount'] = count($typeIds) - $typeCountBefore;
	$importReport['createdPropertyCount'] = count($propertyIds) - $propertyCountBefore;
	$importReport['createdTenantCount'] = count($tenantIds) - $tenantCountBefore;

	return $importReport;
}

//Текст отчёта о новых записях справочников: «Созданы новые записи справочников: 1 тип объекта, 5 объектов аренды, 9 арендаторов». Ничего не создано — пустая строка
function getCreatedReferencesText(array $importReport): string
{
	$createdCount = $importReport['createdTypeCount'] + $importReport['createdPropertyCount'] + $importReport['createdTenantCount'];
	if ($createdCount === 0) {
		return '';
	}

	return 'Созданы новые записи справочников: ' .
		$importReport['createdTypeCount'] . ' ' . getPluralForm($importReport['createdTypeCount'], 'тип объекта', 'типа объекта', 'типов объекта') . ', ' .
		$importReport['createdPropertyCount'] . ' ' . getPluralForm($importReport['createdPropertyCount'], 'объект аренды', 'объекта аренды', 'объектов аренды') . ', ' .
		$importReport['createdTenantCount'] . ' ' . getPluralForm($importReport['createdTenantCount'], 'арендатор', 'арендатора', 'арендаторов') . '.';
}

//Импорт файла: загруженного через форму или выбранного из папки
//Текст ошибки загрузки файла по коду из $_FILES[...]['error']
function getUploadErrorMessage(int $errorCode): string
{
	$errorMessages = [
		UPLOAD_ERR_INI_SIZE   => 'Файл превышает допустимый размер (директива upload_max_filesize в php.ini).',
		UPLOAD_ERR_FORM_SIZE  => 'Файл превышает допустимый размер, заданный в форме.',
		UPLOAD_ERR_PARTIAL    => 'Файл загрузился только частично.',
		UPLOAD_ERR_NO_FILE    => 'Файл не выбран.',
		UPLOAD_ERR_NO_TMP_DIR => 'На сервере нет временной папки для загрузки файлов.',
		UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск.',
		UPLOAD_ERR_EXTENSION  => 'Загрузка файла остановлена каким-то расширением PHP.',
	];

	return $errorMessages[$errorCode] ?? ('Файл не был загружен (код ошибки ' . $errorCode . ').');
}

//Имя файла без пути: браузеры старых версий присылают вместе с именем путь к файлу на компьютере
//basename() не используется — с русскими буквами он зависит от настроек сервера
function getFileNameFromPath(string $filePath): string
{
	return (string) preg_replace('/^.*[\\\\\/]/s', '', $filePath);
}

//Импортирует CSV-файл по пути $filePath. Ошибки чтения файла попадают в отчёт вместе с текстом причины
function importCsvFileByPath(string $filePath, string $fileName, PDO $pdo): array
{
	$csvData = readCsvFile($filePath);
	if ($csvData['error'] !== '') {
		$importReport = getEmptyImportReport();
		$importReport['fileName'] = $fileName;
		$importReport['error'] = $csvData['error'];

		return $importReport;
	}

	$importReport = importCsvRows($pdo, $csvData['rows']);
	$importReport['fileName'] = $fileName;

	return $importReport;
}

//Импортирует CSV-файл, загруженный через форму. $fileData — элемент массива $_FILES. Файл читается прямо из временной папки PHP и в проекте не сохраняется
function importUploadedCsvFile(array|null $fileData, PDO $pdo): array
{
	$importReport = getEmptyImportReport();

	// поле пришло массивом (так бывает, если в форме поле названо csv_file[]) или не пришло совсем — это не описание одного файла
	if (!is_array($fileData) || !is_int($fileData['error'] ?? null) || !is_string($fileData['tmp_name'] ?? null) || !is_string($fileData['name'] ?? null)) {
		$importReport['error'] = 'Файл не был загружен.';

		return $importReport;
	}
	$importReport['fileName'] = getFileNameFromPath($fileData['name']);

	if ($fileData['error'] !== UPLOAD_ERR_OK) {
		$importReport['error'] = getUploadErrorMessage($fileData['error']);

		return $importReport;
	}

	// загруженным считается только файл, который PHP сам принял из формы: путь tmp_name, подставленный в обход формы, не пройдёт
	if (!is_uploaded_file($fileData['tmp_name'])) {
		$importReport['error'] = 'Файл не был загружен через форму.';

		return $importReport;
	}

	// по расширению отсеиваем файлы, которые заведомо не CSV; содержимое проверяется при чтении
	if (strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION)) !== 'csv') {
		$importReport['error'] = 'Нужен CSV-файл с расширением .csv.';

		return $importReport;
	}

	return importCsvFileByPath($fileData['tmp_name'], $importReport['fileName'], $pdo);
}

//Имена CSV-файлов в папке csv — для списка «выбор файла». Папки нет — пустой список
function getAvailableCsvFileNames(): array
{
	if (!is_dir(CSV_FOLDER_PATH)) {
		return [];
	}

	$csvFileNames = [];
	$folderItems = scandir(CSV_FOLDER_PATH);

	// is_file() отбрасывает папки, включая ссылки . и .. на саму папку и на родительскую; имя файла должно оканчиваться на .csv
	foreach ($folderItems === false ? [] : $folderItems as $fileName) {
		if (is_file(CSV_FOLDER_PATH . '/' . $fileName) && preg_match('/\.csv$/i', $fileName) === 1) {
			$csvFileNames[] = $fileName;
		}
	}

	return $csvFileNames;
}

//Импортирует CSV-файл из папки csv по имени, пришедшему из формы
//Имя сверяется со списком файлов папки, поэтому открыть файл за её пределами (например, ../config.php) нельзя
function importCsvFileFromFolder(string $fileName, PDO $pdo): array
{
	$importReport = getEmptyImportReport();
	$importReport['fileName'] = $fileName;

	if (!in_array($fileName, getAvailableCsvFileNames(), true)) {
		$importReport['error'] = 'Файл «' . $fileName . '» не найден в папке csv.';

		return $importReport;
	}

	return importCsvFileByPath(CSV_FOLDER_PATH . '/' . $fileName, $fileName, $pdo);
}
?>
