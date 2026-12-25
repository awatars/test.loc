<?php
declare(strict_types=1);

//Форма добавления и редактирования арендатора. Использует $pageData (см. type-form.php)
?>
			<!--Форма добавления или редактирования арендатора-->
			<h2><?= $pageData['formTitle'] ?></h2>
			<form method="GET">
				<input type="hidden" name="action" value="<?= $pageData['formAction'] ?>">
				<?php if ($pageData['isEditForm']): ?>
					<input type="hidden" name="id" value="<?= $pageData['currentRecord']['id'] ?>">
				<?php endif; ?>
				<div class="form-group">
					<label for="last_name">Фамилия:</label>
					<input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($pageData['formValues']['last_name']) ?>" placeholder="например: Иванов">
				</div>
				<div class="form-group">
					<label for="first_name">Имя:</label>
					<input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($pageData['formValues']['first_name']) ?>" placeholder="например: Пётр">
				</div>
				<div class="form-group">
					<input type="submit" value="Сохранить">
				</div>
			</form>
			<?php if ($pageData['isEditForm']): ?>
				<p><a class="back-link" href="tenants.php">← Отмена, вернуться к списку</a></p>
			<?php endif; ?>
