<?php
declare(strict_types=1);

function isRussianLetter(string $char): bool
{
	$lower = 'абвгдежзийклмнопрстуфхцчшщъыьэюяё';
	$upper = 'АБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯЁ';

	return mb_strpos($lower, $char) !== false || mb_strpos($upper, $char) !== false;
}

function tokenize(string $text): array //проходка по слову и внесение каждого символа в массив для проверки на русс слово
{
	$tokens = [];
	$len = mb_strlen($text);
	$i = 0;

	while ($i < $len) {
		$char = mb_substr($text, $i, 1);

		if (isRussianLetter($char)) {
			$word = '';
			while ($i < $len && isRussianLetter(mb_substr($text, $i, 1))) {
				$word .= mb_substr($text, $i, 1);
				$i++;
			}
			$tokens[] = ['value' => $word, 'isWord' => true];
		} else {
			$other = '';
			while ($i < $len && !isRussianLetter(mb_substr($text, $i, 1))) {
				$other .= mb_substr($text, $i, 1);
				$i++;
			}
			$tokens[] = ['value' => $other, 'isWord' => false];
		}
	}

	return $tokens;
}

function extractWords(string $text): array // извлечение слов по правилу задания
{
	$tokens = tokenize($text);
	$count  = count($tokens);
	$words  = [];

	for ($i = 0; $i < $count; $i++) {
		if (!$tokens[$i]['isWord']) {
			continue;
		}

		$leftOk = false;
		if ($i === 0) {
			$leftOk = true;
		} else {
			$leftValue = $tokens[$i - 1]['value'];
			$lastChar = mb_substr($leftValue, -1, 1);
			if ($lastChar === ' ') {
				$leftOk = true;
			}
		}

		$rightOk = false;
		if ($i === $count - 1) {
			$rightOk = true;
		} else {
			$rightValue = $tokens[$i + 1]['value'];
			$firstChar = mb_substr($rightValue, 0, 1);
			if ($firstChar === ' ') {
				$rightOk = true;
			}
		}

		if ($leftOk && $rightOk) {
			$words[] = $tokens[$i]['value'];
		}
	}

	return $words;
}

function toLowerText(string $text): string // преобразование в строчные буквы русские
{
	return mb_strtolower($text, 'UTF-8');
}

function countWords(string $text): int // подсчет найденных слов
{
	$words = extractWords($text);
	return count($words);
}

function countSentences(string $text): int //подсчет предложений
{
	$count = 0;
	$len = mb_strlen($text);
	$inEnding = false;

	for ($i = 0; $i < $len; $i++) {
		$char = mb_substr($text, $i, 1);
		if ($char === '.' || $char === '!' || $char === '?') {
			if (!$inEnding) {
				$count++;
				$inEnding = true;
			}
		} else {
			$inEnding = false;
		}
	}

	return $count;
}

function task1_correctText(string $text): array
{
	$corrected = toLowerText($text);

	$textWithoutDot = $text;
	if (mb_substr($text, -1) === '.') {
		$textWithoutDot = mb_substr($text, 0, mb_strlen($text) - 1);
	}

	$wordCount     = countWords($textWithoutDot);
	$sentenceCount = countSentences($text);

	return [
		'original'      => $text,
		'corrected'     => $corrected,
		'wordCount'     => $wordCount,
		'sentenceCount' => $sentenceCount,
	];
}

function task2_sortBetween(string $text, string $element1, string $element2): array
{
	$error = '';

	$pos1 = mb_strpos($text, $element1);
	if ($pos1 === false) {
		$error = 'Первый элемент «' . $element1 . '» не найден в строке.';
		return [
			'original' => $text,
			'result'   => $text,
			'pos1'     => false,
			'pos2'     => false,
			'between'  => '',
			'sorted'   => '',
			'error'    => $error,
		];
	}

	$afterFirst = $pos1 + mb_strlen($element1);
	$pos2 = mb_strpos($text, $element2, $afterFirst);
	if ($pos2 === false) {
		$error = 'Второй элемент «' . $element2 . '» не найден в строке после первого элемента.';
		return [
			'original' => $text,
			'result'   => $text,
			'pos1'     => $pos1,
			'pos2'     => false,
			'between'  => '',
			'sorted'   => '',
			'error'    => $error,
		];
	}

	$startBetween = $pos1 + mb_strlen($element1);
	$lengthBetween = $pos2 - $startBetween;
	$betweenRaw = mb_substr($text, $startBetween, $lengthBetween);

	$leadingSpaces = mb_strlen($betweenRaw) - mb_strlen(ltrim($betweenRaw));
	$trailingSpaces = mb_strlen($betweenRaw) - mb_strlen(rtrim($betweenRaw));
	$between = trim($betweenRaw);

	if (mb_strlen($between) === 0) {
		$error = 'Между элементами нет символов для сортировки.';
		return [
			'original' => $text,
			'result'   => $text,
			'pos1'     => $pos1,
			'pos2'     => $pos2,
			'between'  => '',
			'sorted'   => '',
			'error'    => $error,
		];
	}

	$chars = [];
	for ($i = 0; $i < mb_strlen($between); $i++) {
		$char = mb_substr($between, $i, 1);
		if ($char !== ' ') {
			$chars[] = $char;
		}
	}
	sort($chars, SORT_STRING | SORT_FLAG_CASE);
	$sorted = implode('', $chars);

	$before = mb_substr($text, 0, $startBetween + $leadingSpaces);
	$after  = mb_substr($text, $pos2 - $trailingSpaces);
	$result = $before . $sorted . $after;

	return [
		'original' => $text,
		'result'   => $result,
		'pos1'     => $pos1,
		'pos2'     => $pos2,
		'between'  => $between,
		'sorted'   => $sorted,
		'error'    => '',
	];
}

function isPalindrome(string $word): bool // для 3 задания
{
	$lower = mb_strtolower($word, 'UTF-8');
	$len = mb_strlen($lower);

	for ($i = 0; $i < intdiv($len, 2); $i++) {
		$left  = mb_substr($lower, $i, 1);
		$right = mb_substr($lower, $len - 1 - $i, 1);
		if ($left !== $right) {
			return false;
		}
	}

	return true;
}

function task3_findPalindromes(string $text): array
{
	$words = extractWords($text);

	if (count($words) === 0) {
		return [
			'words'       => [],
			'lastWord'    => '',
			'palindromes' => [],
			'result'      => '',
			'message'     => 'В строке не найдено ни одного слова (последовательности русских букв, ограниченной пробелами).',
		];
	}

	$lastWord = $words[count($words) - 1];
	$lastWordLower = mb_strtolower($lastWord, 'UTF-8');

	$palindromes = [];
	foreach ($words as $word) {
		if (mb_strtolower($word, 'UTF-8') === $lastWordLower) {
			continue;
		}
		if (mb_strlen($word) <= 1) {
			continue;
		}
		if (isPalindrome($word)) {
			$palindromes[] = $word;
		}
	}

	if (count($palindromes) === 0) {
		return [
			'words'       => $words,
			'lastWord'    => $lastWord,
			'palindromes' => [],
			'result'      => '',
			'message'     => 'Симметричных слов, отличных от последнего, не найдено.',
		];
	}

	$result = implode(' ', $palindromes) . '.';

	return [
		'words'       => $words,
		'lastWord'    => $lastWord,
		'palindromes' => $palindromes,
		'result'      => $result,
		'message'     => '',
	];
}
?>
