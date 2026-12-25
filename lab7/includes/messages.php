<?php
declare(strict_types=1);

//Сообщение об успешной операции и список ошибок. Использует $statusMessage и $pageErrors
?>
			<?php if ($statusMessage !== ''): ?>
				<div class="result-box"><?= htmlspecialchars($statusMessage) ?></div>
			<?php endif; ?>

			<?php foreach ($pageErrors as $pageError): ?>
				<div class="error-message"><?= htmlspecialchars($pageError) ?></div>
			<?php endforeach; ?>
