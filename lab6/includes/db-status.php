<?php
declare(strict_types=1);

//Состояние базы данных на главной странице: сообщение, число записей в таблицах и форма инициализации. Использует $dbStatus, $tableRowCounts, $tableDescriptions, $initAction, $submitButtonLabel
?>
			<!--Состояние базы: сервер недоступен, база не инициализирована или готова к работе-->
			<?php if ($dbStatus['error'] !== ''): ?>
				<div class="error-message"><?= htmlspecialchars($dbStatus['error']) ?></div>
			<?php elseif (!$dbStatus['isReady']): ?>
				<div class="info-box">
					<strong>База данных не инициализирована.</strong>
					Нажмите кнопку — приложение создаст базу данных, таблицы и заполнит начальные данные.
				</div>

				<?php require __DIR__ . '/init-form.php'; ?>
			<?php else: ?>
				<div class="result-box">База данных готова к работе. В таблицах сейчас столько записей:</div>

				<!--Число записей в каждой таблице-->
				<table class="data-table table-compact">
					<thead>
						<tr>
							<th>Таблица</th>
							<th>Назначение</th>
							<th>Записей</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($tableDescriptions as $tableName => $tableDescription): ?>
							<tr>
								<td><code><?= $tableName ?></code></td>
								<td class="cell-left"><?= $tableDescription ?></td>
								<td><?= $tableRowCounts[$tableName] ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="warning-box">
					Повторная инициализация удалит все записи и создаст базу заново с начальными данными.
				</div>

				<?php require __DIR__ . '/init-form.php'; ?>
			<?php endif; ?>
