<?php
declare(strict_types=1);

//Окно подтверждения удаления. Использует $deleteTitle, $deleteFields — скрытые поля формы подтверждения, $cancelUrl, а также $pageData (deleteText — что будет удалено и можно ли это сделать, isDeleteAllowed)
?>
			<!--Окно подтверждения удаления-->
			<div class="confirm-box">
				<h2><?= htmlspecialchars($deleteTitle) ?></h2>
				<p><?= htmlspecialchars($pageData['deleteText']) ?></p>

				<?php if ($pageData['isDeleteAllowed']): ?>
					<form method="GET">
						<?php foreach ($deleteFields as $fieldName => $fieldValue): ?>
							<input type="hidden" name="<?= $fieldName ?>" value="<?= htmlspecialchars((string) $fieldValue) ?>">
						<?php endforeach; ?>
						<div class="form-group">
							<input type="submit" value="Да, удалить">
						</div>
					</form>
				<?php endif; ?>
				<p><a class="back-link" href="<?= $cancelUrl ?>">← Отмена</a></p>
			</div>
