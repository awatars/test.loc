<?php
declare(strict_types=1);

//Сообщение, что база недоступна или не инициализирована. Использует $dbStatus. Подключается вместо таблиц и форм
?>
			<?php if ($dbStatus['error'] !== ''): ?>
				<div class="error-message"><?= htmlspecialchars($dbStatus['error']) ?></div>
			<?php else: ?>
				<div class="info-box">
					<strong>База данных не инициализирована:</strong> таблицы лабораторной работы отсутствуют или созданы не все.
					Перейдите на главную страницу и нажмите «Инициализировать базу данных».
				</div>
			<?php endif; ?>

			<p><a class="back-link" href="index.php">← На главную страницу лабораторной работы</a></p>
