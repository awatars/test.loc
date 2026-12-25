<?php
declare(strict_types=1);

//Форма добавления и редактирования записи об аренде. Использует $pageData (см. type-form.php), $properties и $tenants — варианты списков, $selectedPropertyId и $selectedTenantId — выбранные варианты, $hasEmptyOption — нужны ли пустые варианты списков
?>
			<!--Форма добавления или редактирования записи об аренде-->
			<h2><?= $pageData['formTitle'] ?></h2>
			<?php if ($properties === [] || $tenants === []): ?>
				<div class="warning-box">
					<?php if ($properties === []): ?>
						В базе нет ни одного объекта аренды. Сначала добавьте объект на странице «Объекты аренды».
					<?php endif; ?>
					<?php if ($tenants === []): ?>
						В базе нет ни одного арендатора. Сначала добавьте арендатора на странице «Арендаторы».
					<?php endif; ?>
				</div>
			<?php else: ?>
				<form method="GET">
					<input type="hidden" name="action" value="<?= $pageData['formAction'] ?>">
					<?php if ($pageData['isEditForm']): ?>
						<input type="hidden" name="id" value="<?= $pageData['currentRecord']['id'] ?>">
					<?php endif; ?>
					<div class="form-group">
						<label for="property_id">Объект аренды:</label>
						<select id="property_id" name="property_id">
							<?php require __DIR__ . '/property-options.php'; ?>
						</select>
					</div>
					<div class="form-group">
						<label for="tenant_id">Арендатор:</label>
						<select id="tenant_id" name="tenant_id">
							<?php require __DIR__ . '/tenant-options.php'; ?>
						</select>
					</div>
					<div class="form-group">
						<label for="start_date">Дата начала аренды:</label>
						<input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($pageData['formValues']['start_date']) ?>">
					</div>
					<div class="form-group">
						<label for="duration_months">Продолжительность аренды, месяцев:</label>
						<input type="number" id="duration_months" name="duration_months" value="<?= htmlspecialchars($pageData['formValues']['duration_months']) ?>" placeholder="например: 12">
					</div>
					<div class="form-group">
						<input type="submit" value="Сохранить">
					</div>
				</form>
				<?php if ($pageData['isEditForm']): ?>
					<p><a class="back-link" href="rentals.php">← Отмена, вернуться к списку</a></p>
				<?php endif; ?>
			<?php endif; ?>
