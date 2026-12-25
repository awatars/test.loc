<?php
declare(strict_types=1);

//Функции лабораторной работы №7 для XML: выгрузка текущих данных об аренде в плоский XML-файл через DOMDocument, чтение этого файла через SimpleXML, редактирование элемента через DOMDocument. Подключение к базе и проверки значений — общие с лабораторной работой №6
//Общие функции и настройки базы лежат в папке лабораторной работы №6
require_once dirname(__DIR__) . '/lab6/functions.php';

//Папка, в которую записывается XML-выгрузка, и сам файл
const STORAGE_FOLDER_PATH = __DIR__ . '/storage';
const XML_FILE_PATH = STORAGE_FOLDER_PATH . '/rentals.xml';

//Поля кортежа <rental> в порядке вывода. kind — атрибут элемента или дочерний узел; label — подпись в таблице и форме
//inputType и maxLength — какое поле показать в форме редактирования и какое ограничение длины поставить (как у колонок базы). id — идентификатор записи об аренде: по нему элемент находится при редактировании, в форме он не меняется
const XML_FIELDS = [
	'id' => ['kind' => 'attribute', 'label' => 'id', 'inputType' => 'text', 'maxLength' => null],
	'object_type' => ['kind' => 'node', 'label' => 'Тип объекта', 'inputType' => 'text', 'maxLength' => 50],
	'object_title' => ['kind' => 'node', 'label' => 'Название объекта', 'inputType' => 'text', 'maxLength' => 100],
	'monthly_price' => ['kind' => 'node', 'label' => 'Цена за месяц', 'inputType' => 'text', 'maxLength' => null],
	'tenant_last_name' => ['kind' => 'node', 'label' => 'Фамилия арендатора', 'inputType' => 'text', 'maxLength' => 50],
	'tenant_first_name' => ['kind' => 'node', 'label' => 'Имя арендатора', 'inputType' => 'text', 'maxLength' => 50],
	'started_at' => ['kind' => 'node', 'label' => 'Дата начала аренды', 'inputType' => 'date', 'maxLength' => null],
	'duration_months' => ['kind' => 'attribute', 'label' => 'Срок аренды, мес.', 'inputType' => 'number', 'maxLength' => null],
];

//Действия страницы xml.php: '' — показать файл, export — сформировать выгрузку, edit — открыть форму редактирования элемента, update — сохранить изменения
const XML_PAGE_ACTIONS = ['', 'export', 'edit', 'update'];

//Выгрузка данных в XML
//Данные выгрузки — текущие записи об аренде вместе со значениями справочников в одной строке (плоские), как в файле импорта
function getRentalsForXmlExport(PDO $pdo): array
{
	return $pdo->query('SELECT r.id, t.name AS object_type, p.name AS object_title, p.price AS monthly_price,
		tn.last_name AS tenant_last_name, tn.first_name AS tenant_first_name, r.start_date AS started_at, r.duration_months
		FROM rentals r
		JOIN properties p ON p.id = r.property_id
		JOIN property_types t ON t.id = p.type_id
		JOIN tenants tn ON tn.id = r.tenant_id
		ORDER BY r.id')->fetchAll();
}

//Строит XML-документ выгрузки через DOM. Корень <rentals>, в нём по элементу <rental> на каждую запись об аренде
//Выгрузка плоская: все элементы лежат на одном уровне, без вложенности. В каждом кортеже есть и атрибуты (id, срок аренды), и дочерние узлы (остальные поля)
function buildRentalsXmlDocument(array $rentalRows): DOMDocument
{
	$document = new DOMDocument('1.0', 'UTF-8');
	// formatOutput — попросить DOM расставить отступы, чтобы файл было удобно читать
	$document->formatOutput = true;
	$rootElement = $document->createElement('rentals');
	$document->appendChild($rootElement);

	foreach ($rentalRows as $rentalRow) {
		$rentalElement = $document->createElement('rental');

		// сначала атрибуты: setAttribute добавляет атрибут элементу
		foreach (XML_FIELDS as $fieldName => $fieldParameters) {
			if ($fieldParameters['kind'] === 'attribute') {
				$rentalElement->setAttribute($fieldName, (string) (int) $rentalRow[$fieldName]);
			}
		}

		// затем дочерние узлы — по одному на каждое поле-узел
		foreach (XML_FIELDS as $fieldName => $fieldParameters) {
			if ($fieldParameters['kind'] === 'node') {
				$nodeElement = $document->createElement($fieldName);
				// текст добавляется отдельным текстовым узлом: createTextNode сам заменяет в нём <, > и & на записи &lt; &gt; &amp;, а второй аргумент createElement записал бы текст как есть и испортил файл
				$nodeElement->appendChild($document->createTextNode((string) $rentalRow[$fieldName]));
				$rentalElement->appendChild($nodeElement);
			}
		}

		$rootElement->appendChild($rentalElement);
	}

	return $document;
}

//Формирует XML-выгрузку текущих данных об аренде и записывает её в rentals.xml, заменяя прежний файл. Возвращает success, error и tupleCount — число кортежей в файле
function exportRentalsToXmlFile(PDO $pdo): array
{
	$rentalRows = getRentalsForXmlExport($pdo);
	$xmlContent = buildRentalsXmlDocument($rentalRows)->saveXML();
	if ($xmlContent === false) {
		return ['success' => false, 'error' => 'DOM не смог собрать XML-документ.', 'tupleCount' => count($rentalRows)];
	}

	$writeResult = writeXmlFile($xmlContent);
	$writeResult['tupleCount'] = count($rentalRows);

	return $writeResult;
}

//Запись файла выгрузки и его чтение
//Записывает текст XML в файл rentals.xml, создавая папку storage, если её нет. Возвращает success — удалось ли записать, и error — текст ошибки.
//Права заранее функцией is_writable() не проверяются: она не видит права, выданные папке записью доступа ACL (так веб-сервер получает право на запись в macOS), поэтому проще попытаться записать
function writeXmlFile(string $xmlContent): array
{
	// пока идёт запись, предупреждения PHP перехватываются: если прав не хватило, страница покажет своё сообщение об ошибке, а не предупреждение
	set_error_handler(static function (int $errorNumber, string $errorText): bool {
		return true;
	});

	if (!is_dir(STORAGE_FOLDER_PATH)) {
		mkdir(STORAGE_FOLDER_PATH);
	}

	// file_put_contents возвращает число записанных байтов или false
	$isWritten = (file_put_contents(XML_FILE_PATH, $xmlContent) !== false);

	restore_error_handler();

	if ($isWritten) {
		return ['success' => true, 'error' => ''];
	}
	if (!is_dir(STORAGE_FOLDER_PATH)) {
		return ['success' => false, 'error' => 'Папку lab7/storage не удалось создать: у PHP нет прав на запись в папку lab7.'];
	}
	if (is_file(XML_FILE_PATH) && !is_writable(XML_FILE_PATH)) {
		return ['success' => false, 'error' => 'Файл lab7/storage/rentals.xml недоступен для записи.'];
	}

	return ['success' => false, 'error' => 'Папка lab7/storage недоступна для записи. Дайте веб-серверу право записывать в неё файлы.'];
}

//Текст последней ошибки парсера libxml — чтобы объяснить, почему файл не разбирается. Ошибок не было — пустая строка
function getXmlParserError(): string
{
	$parserError = libxml_get_last_error();

	return ($parserError === false) ? '' : trim($parserError->message);
}

//Читает файл выгрузки через SimpleXML
//Возвращает isCreated — существует ли файл, tuples — кортежи вида ['attributes' => [имя => значение], 'nodes' => [имя => значение]] в порядке файла, error — текст ошибки ('' — файл прочитан)
function readRentalsXmlFile(): array
{
	$xmlData = ['isCreated' => false, 'tuples' => [], 'error' => ''];
	if (!is_file(XML_FILE_PATH)) {
		return $xmlData;
	}
	$xmlData['isCreated'] = true;

	// ошибки парсера libxml собираются во внутреннем буфере и не выводятся предупреждениями на страницу; после чтения настройка возвращается назад
	$previousSetting = libxml_use_internal_errors(true);
	libxml_clear_errors();
	$xmlRoot = simplexml_load_file(XML_FILE_PATH);
	$parserErrorText = getXmlParserError();
	libxml_clear_errors();
	libxml_use_internal_errors($previousSetting);

	if ($xmlRoot === false) {
		$xmlData['error'] = 'Файл rentals.xml повреждён — не разбирается как XML' . ($parserErrorText !== '' ? ' (' . $parserErrorText . ')' : '') . '.';
		return $xmlData;
	}
	if ($xmlRoot->getName() !== 'rentals') {
		$xmlData['error'] = 'В файле rentals.xml корневой элемент — не <rentals>.';
		return $xmlData;
	}

	// children() перебирает только дочерние элементы: текстовые узлы с отступами в них не попадают
	foreach ($xmlRoot->children() as $rentalElement) {
		$attributes = [];
		$nodes = [];

		// attributes() перебирает атрибуты элемента; приведение (string) даёт значение атрибута
		foreach ($rentalElement->attributes() as $attributeName => $attributeValue) {
			$attributes[$attributeName] = (string) $attributeValue;
		}

		// children() перебирает дочерние узлы элемента; (string) даёт текст узла
		foreach ($rentalElement->children() as $nodeElement) {
			$nodes[$nodeElement->getName()] = (string) $nodeElement;
		}

		$xmlData['tuples'][] = ['attributes' => $attributes, 'nodes' => $nodes];
	}

	return $xmlData;
}

//Значение поля кортежа, прочитанного SimpleXML: атрибут ищется в attributes, узел — в nodes. Нет поля — пустая строка
function getXmlFieldValue(array $xmlTuple, string $fieldName): string
{
	$groupName = (XML_FIELDS[$fieldName]['kind'] === 'attribute') ? 'attributes' : 'nodes';

	return $xmlTuple[$groupName][$fieldName] ?? '';
}

//Сведения о файле выгрузки: sizeInBytes — размер, modifiedAt — дата и время изменения, tupleCount — число кортежей
function getXmlFileInfo(array $xmlTuples): array
{
	return [
		'sizeInBytes' => (int) filesize(XML_FILE_PATH),
		'modifiedAt' => date('d.m.Y H:i:s', (int) filemtime(XML_FILE_PATH)),
		'tupleCount' => count($xmlTuples),
	];
}

//Первые $lineCount строк файла выгрузки в том виде, в каком они записаны на диске; в конце ставится многоточие, если в файле есть ещё строки
function getXmlSourceExcerpt(int $lineCount): string
{
	$fileLines = file(XML_FILE_PATH, FILE_IGNORE_NEW_LINES) ?: [];
	$excerptLines = array_slice($fileLines, 0, $lineCount);

	return implode("\n", $excerptLines) . (count($fileLines) > $lineCount ? "\n…" : '');
}

//Редактирование элемента через DOM
//Загружает файл выгрузки в DOMDocument. Возвращает document (null — файл не загрузился) и error — текст ошибки ('' — ошибки нет)
function loadXmlDocument(): array
{
	if (!is_file(XML_FILE_PATH)) {
		return ['document' => null, 'error' => 'Файл выгрузки ещё не сформирован.'];
	}

	// как и при чтении через SimpleXML, ошибки парсера собираются во внутреннем буфере, а не выводятся предупреждениями
	$previousSetting = libxml_use_internal_errors(true);
	libxml_clear_errors();
	$document = new DOMDocument();
	$isLoaded = $document->load(XML_FILE_PATH);
	$parserErrorText = getXmlParserError();
	libxml_clear_errors();
	libxml_use_internal_errors($previousSetting);

	if (!$isLoaded) {
		return ['document' => null, 'error' => 'Файл rentals.xml повреждён — не разбирается как XML' . ($parserErrorText !== '' ? ' (' . $parserErrorText . ')' : '') . '.'];
	}

	return ['document' => $document, 'error' => ''];
}

//Ищет среди дочерних элементов корня <rentals> элемент <rental> с атрибутом id = $rentalId. Возвращает DOMElement или null, если элемента нет
function findRentalElementById(DOMDocument $document, int $rentalId): DOMElement|null
{
	// среди дочерних узлов корня, кроме элементов <rental>, есть текстовые узлы с отступами — пропускаем всё, что не элемент
	foreach ($document->documentElement->childNodes as $childNode) {
		if ($childNode instanceof DOMElement && $childNode->getAttribute('id') === (string) $rentalId) {
			return $childNode;
		}
	}

	return null;
}

//Дочерний узел элемента с именем $nodeName или null, если узла нет
function findChildNodeByName(DOMElement $rentalElement, string $nodeName): DOMElement|null
{
	return $rentalElement->getElementsByTagName($nodeName)->item(0);
}

//Значения полей элемента для формы редактирования (кроме id — он не редактируется): атрибуты — через getAttribute(), узлы — как текст дочернего узла
function getXmlElementValues(DOMElement $rentalElement): array
{
	$elementValues = [];
	foreach (XML_FIELDS as $fieldName => $fieldParameters) {
		if ($fieldName === 'id') {
			continue;
		}

		if ($fieldParameters['kind'] === 'attribute') {
			$elementValues[$fieldName] = $rentalElement->getAttribute($fieldName);
		} else {
			$nodeElement = findChildNodeByName($rentalElement, $fieldName);
			$elementValues[$fieldName] = ($nodeElement === null) ? '' : (string) $nodeElement->nodeValue;
		}
	}

	return $elementValues;
}

//Читает поля формы редактирования элемента из адреса (кроме id — идентификатор элемента приходит отдельным параметром и не меняется)
function getXmlElementFormValues(array $queryParams): array
{
	$formValues = [];
	foreach (array_keys(XML_FIELDS) as $fieldName) {
		if ($fieldName !== 'id') {
			$formValues[$fieldName] = getFormField($queryParams, $fieldName);
		}
	}

	return $formValues;
}

//Проверяет значения формы редактирования элемента по правилам лабораторной №6: тексты не пустые и не длиннее колонок базы, цена — положительное число, дата — настоящая, срок — целое число месяцев от 1 до 1200
//values — проверенные значения для записи (нужны, только когда errors пуст), errors — список ошибок
function validateXmlElementValues(array $formValues): array
{
	$errors = [];
	$values = $formValues;

	// текстовые поля: длина как у колонок базы, из которой пришли данные
	foreach (XML_FIELDS as $fieldName => $fieldParameters) {
		if ($fieldParameters['maxLength'] !== null) {
			$textError = validateRequiredText($formValues[$fieldName], $fieldParameters['label'], $fieldParameters['maxLength']);
			if ($textError !== '') {
				$errors[] = $textError;
			}
		}
	}

	$priceValue = parsePrice($formValues['monthly_price']);
	if ($priceValue === null) {
		$errors[] = 'Поле «Цена за месяц» должно быть положительным числом: до 8 цифр до запятой и до 2 после (например, 35000 или 35000,50).';
	} else {
		// в файле цена хранится с двумя знаками после точки
		$values['monthly_price'] = number_format((float) $priceValue, 2, '.', '');
	}

	$dateValue = parseDate($formValues['started_at']);
	if ($dateValue === null) {
		$errors[] = 'Поле «Дата начала аренды» должно быть настоящей датой от 01.01.1000 до 31.12.9999.';
	} else {
		$values['started_at'] = $dateValue;
	}

	$durationValue = parseDurationMonths($formValues['duration_months']);
	if ($durationValue === null) {
		$errors[] = 'Поле «Срок аренды, мес.» должно быть целым числом месяцев от 1 до 1200.';
	} else {
		$values['duration_months'] = $durationValue;
	}

	return ['values' => $values, 'errors' => $errors];
}

//Записывает новые значения в элемент через DOM: атрибут — методом setAttribute(), узел — заменой его содержимого новым текстовым узлом
function setXmlElementValues(DOMElement $rentalElement, array $values): void
{
	foreach ($values as $fieldName => $fieldValue) {
		if (XML_FIELDS[$fieldName]['kind'] === 'attribute') {
			// setAttribute меняет значение существующего атрибута
			$rentalElement->setAttribute($fieldName, (string) $fieldValue);
		} else {
			$nodeElement = findChildNodeByName($rentalElement, $fieldName);
			if ($nodeElement === null) {
				// узел удалили из файла вручную — создаём его заново в конце элемента
				$nodeElement = $rentalElement->ownerDocument->createElement($fieldName);
				$rentalElement->appendChild($nodeElement);
			}

			// старое содержимое узла убирается, новый текст добавляется текстовым узлом: createTextNode хранит его как текст, и при сохранении <, > и & заменяются на &lt; &gt; &amp;.
			// Присваивать nodeValue нельзя: DOM разбирает присвоенную строку как XML, и символ & или < в тексте ломает узел
			while ($nodeElement->firstChild !== null) {
				$nodeElement->removeChild($nodeElement->firstChild);
			}
			$nodeElement->appendChild($rentalElement->ownerDocument->createTextNode((string) $fieldValue));
		}
	}
}

//Обработка страницы xml.php
//Пустые данные страницы xml.php — пока ни одно действие не выполнено. Форма редактирования закрыта, значения полей формы пустые
function getEmptyXmlPageData(): array
{
	return [
		'errors' => [],
		'redirectUrl' => '',
		'pageAction' => '',
		'isEditForm' => false,
		'currentRentalId' => 0,
		'formValues' => getXmlElementFormValues([]),
	];
}

//Страница xml.php. export — сформировать файл выгрузки из базы (нужно подключение $pdo, null — база не готова), edit — открыть форму редактирования элемента, update — проверить изменения и записать их в файл
//Возвращает: errors — ошибки, redirectUrl — адрес перехода после успешной операции ('' — переход не нужен), pageAction — действие, isEditForm — показать ли форму редактирования, currentRentalId — id редактируемого элемента, formValues — значения полей формы
function processXmlPage(array $queryParams, PDO|null $pdo): array
{
	$pageData = getEmptyXmlPageData();
	$pageData['pageAction'] = getFormField($queryParams, 'action');

	//Неизвестное действие не выполняем — показываем файл и сообщение об ошибке
	if (!in_array($pageData['pageAction'], XML_PAGE_ACTIONS, true)) {
		$pageData['errors'][] = 'Неизвестное действие «' . $pageData['pageAction'] . '».';
		$pageData['pageAction'] = '';
	}

	//Формирование выгрузки: читаем базу и записываем файл
	if ($pageData['pageAction'] === 'export') {
		if ($pdo === null) {
			$pageData['errors'][] = 'База данных не готова — выгрузку сформировать нельзя.';
		} else {
			$exportResult = exportRentalsToXmlFile($pdo);
			if ($exportResult['success']) {
				$pageData['redirectUrl'] = 'xml.php?message=exported';
			} else {
				$pageData['errors'][] = $exportResult['error'];
			}
		}
	}

	//Форма редактирования и сохранение изменений работают только с файлом — база здесь не нужна
	if ($pageData['pageAction'] === 'edit' || $pageData['pageAction'] === 'update') {
		$rentalId = getFormInt($queryParams, 'id');
		$loadResult = loadXmlDocument();
		if ($loadResult['error'] !== '') {
			$pageData['errors'][] = $loadResult['error'];
		} elseif ($rentalId === null) {
			$pageData['errors'][] = 'Не указан id элемента: нужно целое положительное число.';
		} else {
			$rentalElement = findRentalElementById($loadResult['document'], $rentalId);
			if ($rentalElement === null) {
				$pageData['errors'][] = 'Элемент с id = ' . $rentalId . ' не найден в файле rentals.xml.';
			} else {
				$pageData['currentRentalId'] = $rentalId;

				//Форма открыта впервые — берём значения элемента из файла; после отправки — введённые значения, чтобы проверить их и показать рядом с ошибками
				$pageData['formValues'] = ($pageData['pageAction'] === 'edit') ? getXmlElementValues($rentalElement) : getXmlElementFormValues($queryParams);

				//Сохранение изменений: проверяем значения, записываем их в элемент и сохраняем документ в файл
				if ($pageData['pageAction'] === 'update') {
					$validationResult = validateXmlElementValues($pageData['formValues']);
					$pageData['errors'] = array_merge($pageData['errors'], $validationResult['errors']);
					if ($validationResult['errors'] === []) {
						setXmlElementValues($rentalElement, $validationResult['values']);
						$xmlContent = $loadResult['document']->saveXML();
						$writeResult = ($xmlContent === false) ? ['success' => false, 'error' => 'DOM не смог собрать XML-документ.'] : writeXmlFile($xmlContent);
						if ($writeResult['success']) {
							$pageData['redirectUrl'] = 'xml.php?message=updated';
						} else {
							$pageData['errors'][] = $writeResult['error'];
						}
					}
				}

				$pageData['isEditForm'] = true;
			}
		}
	}

	return $pageData;
}
?>
