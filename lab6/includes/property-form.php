<?php
declare(strict_types=1);

//Форма добавления и редактирования объекта аренды. Использует $pageData (см. type-form.php), $propertyTypes — типы для списка, $selectedTypeId — выбранный тип, $hasEmptyOption — нужен ли пустой вариант списка
?>
			<!--Форма добавления или редактирования объекта аренды-->
			<h2><?= $pageData['formTitle'] ?></h2>
			<?php if ($propertyTypes === []): ?>
				<div class="warning-box">
					В справочнике нет ни одного типа объекта. Сначала добавьте тип на странице «Типы объектов».
				</div>
			<?php else: ?>
				<form method="GET">
					<input type="hidden" name="action" value="<?= $pageData['formAction'] ?>">
					<?php if ($pageData['isEditForm']): ?>
						<input type="hidden" name="id" value="<?= $pageData['currentRecord']['id'] ?>">
					<?php endif; ?>
					<div class="form-group">
						<label for="type_id">Тип объекта:</label>
						<select id="type_id" name="type_id">
							<?php require __DIR__ . '/type-options.php'; ?>
						</select>
					</div>
					<div class="form-group">
						<label for="name">Название объекта:</label>
						<input type="text" id="name" name="name" value="<?= htmlspecialchars($pageData['formValues']['name']) ?>" placeholder="например: 2-комнатная квартира на Пушкина, 5">
					</div>
					<div class="form-group">
						<label for="price">Цена аренды за месяц:</label>
						<input type="text" id="price" name="price" value="<?= htmlspecialchars($pageData['formValues']['price']) ?>" placeholder="например: 35000 или 35000,50">
					</div>
					<div class="form-group">
						<input type="submit" value="Сохранить">
					</div>
				</form>
				<?php if ($pageData['isEditForm']): ?>
					<p><a class="back-link" href="properties.php">← Отмена, вернуться к списку</a></p>
				<?php endif; ?>
			<?php endif; ?>
