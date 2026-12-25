<?php
declare(strict_types=1);

//Форма добавления и редактирования типа объекта. Использует $pageData: formTitle — заголовок, formAction — действие, которое отправляет форма (create или update), isEditForm — это форма редактирования, currentRecord — редактируемый тип, formValues — значения полей
?>
			<!--Форма добавления или редактирования типа объекта-->
			<h2><?= $pageData['formTitle'] ?></h2>
			<form method="GET">
				<input type="hidden" name="action" value="<?= $pageData['formAction'] ?>">
				<?php if ($pageData['isEditForm']): ?>
					<input type="hidden" name="id" value="<?= $pageData['currentRecord']['id'] ?>">
				<?php endif; ?>
				<div class="form-group">
					<label for="name">Название типа:</label>
					<input type="text" id="name" name="name" value="<?= htmlspecialchars($pageData['formValues']['name']) ?>" placeholder="например: Коттедж">
				</div>
				<div class="form-group">
					<input type="submit" value="Сохранить">
				</div>
			</form>
			<?php if ($pageData['isEditForm']): ?>
				<p><a class="back-link" href="types.php">← Отмена, вернуться к списку</a></p>
			<?php endif; ?>
