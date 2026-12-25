<?php
declare(strict_types=1);

//Отчёт об импорте: итоги, список исправленных строк и список пропущенных строк с их номерами
//Использует $importReport — результат функции импорта: error — ошибка чтения файла, totalCount, importedCount, correctedCount, skippedCount, duplicateCount — счётчики, correctedRows — исправленные строки, skippedRows — пропущенные строки; $createdReferencesText — текст о новых записях справочников
?>
			<h2>Отчёт об импорте</h2>
			<p class="file-info">Файл: <strong><?= htmlspecialchars($importReport['fileName']) ?></strong></p>

			<?php if ($importReport['error'] !== ''): ?>
				<div class="error-message">Файл не импортирован: <?= htmlspecialchars($importReport['error']) ?></div>
			<?php else: ?>
				<!--Итоги импорта-->
				<table class="data-table table-compact">
					<tbody>
						<tr>
							<td class="cell-left">Всего строк данных</td>
							<td><?= $importReport['totalCount'] ?></td>
						</tr>
						<tr>
							<td class="cell-left">Успешно импортировано</td>
							<td><?= $importReport['importedCount'] ?></td>
						</tr>
						<tr>
							<td class="cell-left">Исправлено — из числа импортированных</td>
							<td><?= $importReport['correctedCount'] ?></td>
						</tr>
						<tr>
							<td class="cell-left">Пропущено — нельзя однозначно исправить</td>
							<td><?= $importReport['skippedCount'] ?></td>
						</tr>
						<tr>
							<td class="cell-left">Не добавлены повторно — такая аренда уже есть в базе</td>
							<td><?= $importReport['duplicateCount'] ?></td>
						</tr>
					</tbody>
				</table>

				<?php if ($importReport['totalCount'] === 0): ?>
					<p class="warning-box">В файле нет строк данных — только заголовки.</p>
				<?php endif; ?>
				<?php if ($createdReferencesText !== ''): ?>
					<div class="result-box"><?= htmlspecialchars($createdReferencesText) ?></div>
				<?php endif; ?>

				<p class="note">
					№ строки данных — порядковый номер строки после строки заголовков (первая строка данных — № 1).
					«№ в файле» — номер той же строки в текстовом редакторе, где строка 1 — заголовки.
				</p>

				<!--Ссылки на списки строк: отчёт бывает длинным-->
				<p class="report-sections">
					<a href="#corrected-rows">Исправленные строки (<?= $importReport['correctedCount'] ?>)</a>
					<a href="#skipped-rows">Пропущенные строки (<?= $importReport['skippedCount'] ?>)</a>
				</p>

				<!--Строки, которые импортированы после исправления значений-->
				<h3 id="corrected-rows">Исправленные строки (<?= $importReport['correctedCount'] ?>)</h3>
				<?php if ($importReport['correctedRows'] === []): ?>
					<p class="note">Ни одна строка не потребовала исправлений.</p>
				<?php else: ?>
					<table class="data-table">
						<thead>
							<tr>
								<th class="nowrap">№ строки данных</th>
								<th class="nowrap">№ в файле</th>
								<th class="cell-left">Исправления: было в файле → стало</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($importReport['correctedRows'] as $correctedRow): ?>
								<tr>
									<td><?= $correctedRow['rowNumber'] ?></td>
									<td><?= $correctedRow['lineNumber'] ?></td>
									<td class="cell-left">
										<ul class="corrections-list">
											<?php foreach ($correctedRow['corrections'] as $correction): ?>
												<li><?= htmlspecialchars($correction) ?></li>
											<?php endforeach; ?>
										</ul>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<!--Ошибочные строки, которые не импортированы-->
				<h3 id="skipped-rows">Пропущенные строки (<?= $importReport['skippedCount'] ?>)</h3>
				<?php if ($importReport['skippedRows'] === []): ?>
					<p class="note">Пропущенных строк нет.</p>
				<?php else: ?>
					<table class="data-table skipped-table">
						<thead>
							<tr>
								<th class="nowrap">№ строки данных</th>
								<th class="nowrap">№ в файле</th>
								<th class="cell-left">Причина пропуска</th>
								<th class="cell-left">Значения строки в файле</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($importReport['skippedRows'] as $skippedRow): ?>
								<tr>
									<td><?= $skippedRow['rowNumber'] ?></td>
									<td><?= $skippedRow['lineNumber'] ?></td>
									<td class="cell-left"><?= htmlspecialchars($skippedRow['reason']) ?></td>
									<td class="cell-left cell-values"><code><?= htmlspecialchars(implode(';', $skippedRow['values'])) ?></code></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			<?php endif; ?>
