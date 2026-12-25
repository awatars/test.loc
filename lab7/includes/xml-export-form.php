<?php
declare(strict_types=1);

//Формирование XML-выгрузки: кнопка «Сформировать XML-выгрузку» и сведения о файле
//Использует $dbStatus — состояние базы, $isXmlFileCreated — существует ли файл, $xmlFileInfo — число кортежей, размер и дата изменения файла
?>
			<!--Форма формирования выгрузки. База читается при выполнении действия export, поэтому метод GET-->
			<h2>Формирование выгрузки</h2>
			<p class="note">
				Выгрузка записывается в файл <code>lab7/storage/rentals.xml</code>. Она плоская: корень <code>&lt;rentals&gt;</code>,
				в нём по одному элементу <code>&lt;rental&gt;</code> на каждую запись об аренде.
				В каждом элементе есть атрибуты (<code>id</code>, <code>duration_months</code>) и дочерние узлы с остальными полями.
			</p>
			<?php if (!$dbStatus['isReady']): ?>
				<div class="warning-box">
					База данных не готова — выгрузку сформировать нельзя. Уже созданный файл можно просмотреть и редактировать.
					<?php if ($dbStatus['error'] !== ''): ?>
						<?= htmlspecialchars($dbStatus['error']) ?>
					<?php endif; ?>
				</div>
			<?php else: ?>
				<form method="GET">
					<input type="hidden" name="action" value="export">
					<div class="form-group">
						<input type="submit" value="Сформировать XML-выгрузку">
					</div>
				</form>
			<?php endif; ?>

			<!--Сведения о файле-->
			<?php if ($isXmlFileCreated): ?>
				<p class="file-info">
					Файл <strong>rentals.xml</strong>:
					<?= $xmlFileInfo['tupleCount'] . ' ' . getPluralForm($xmlFileInfo['tupleCount'], 'кортеж', 'кортежа', 'кортежей') ?>,
					<?= $xmlFileInfo['sizeInBytes'] ?> байт, изменён <?= $xmlFileInfo['modifiedAt'] ?>.
				</p>
			<?php else: ?>
				<div class="info-box">Файл выгрузки ещё не сформирован.</div>
			<?php endif; ?>
