<?php
declare(strict_types=1);

//Форма инициализации базы данных. Использует $initAction — действие, которое отправляет форма ('init' — создать базу, 'confirm_init' — пересоздать базу заново), и $submitButtonLabel
?>
			<!--Форма инициализации базы данных-->
			<form method="GET">
				<input type="hidden" name="action" value="<?= $initAction ?>">
				<div class="form-group">
					<input type="submit" value="<?= $submitButtonLabel ?>">
				</div>
			</form>
