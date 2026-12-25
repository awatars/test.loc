<?php
declare(strict_types=1);

//Формы подачи файла на импорт: загрузка CSV с компьютера и выбор файла из папки csv. Использует $availableFileNames — имена CSV-файлов в папке csv, $selectedFileName — файл, выбранный в списке
?>
			<!--Форма загрузки файла. Метод POST с enctype="multipart/form-data" разрешён регламентом только для форм с загрузкой файлов-->
			<!--Поле файла браузер не заполняет повторно — это его ограничение, а не ошибка-->
			<h2>Загрузка CSV-файла</h2>
			<p class="note">
				Нужен файл предметной области «Аренда» в кодировке UTF-8 с разделителем «;» и строкой заголовков
				<code>object_type;object_title;monthly_price;tenant_full_name;started_at;duration_months</code>.
				Повторная загрузка того же файла не создаёт дублей: аренды, которые уже есть в базе, не добавляются.
			</p>
			<form method="POST" enctype="multipart/form-data" action="import.php">
				<div class="form-group">
					<label for="csv_file">CSV-файл с данными об аренде:</label>
					<input type="file" id="csv_file" name="csv_file" accept=".csv">
				</div>
				<div class="form-group">
					<input type="submit" value="Загрузить и импортировать">
				</div>
			</form>

			<!--Форма выбора файла из папки csv. Выбранный файл остаётся выбранным и после отправки формы-->
			<h2>Или выбрать файл из папки csv</h2>
			<?php if ($availableFileNames === []): ?>
				<p class="note">В папке <code>lab7/csv</code> нет CSV-файлов.</p>
			<?php else: ?>
				<form method="GET" class="filter-form">
					<input type="hidden" name="action" value="import">
					<div class="form-group">
						<label for="file">Файл:</label>
						<select id="file" name="file">
							<?php foreach ($availableFileNames as $fileName): ?>
								<option value="<?= htmlspecialchars($fileName) ?>"<?= $fileName === $selectedFileName ? ' selected' : '' ?>><?= htmlspecialchars($fileName) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="form-group">
						<input type="submit" value="Импортировать">
					</div>
				</form>
			<?php endif; ?>
