<?php
declare(strict_types=1);

//Таблица арендаторов. Использует $tenantRows — строки (id, last_name, first_name), $showActions — выводить ли колонку «Действия», $emptyText — сообщение, когда строк нет
?>
			<?php $columnCount = $showActions ? 4 : 3; ?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Фамилия</th>
						<th>Имя</th>
						<?php if ($showActions): ?>
							<th>Действия</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ($tenantRows === []): ?>
						<tr class="empty-row">
							<td colspan="<?= $columnCount ?>"><?= $emptyText ?></td>
						</tr>
					<?php else: ?>
						<?php foreach ($tenantRows as $tenantRow): ?>
							<tr>
								<td><?= $tenantRow['id'] ?></td>
								<td class="cell-left"><?= htmlspecialchars($tenantRow['last_name']) ?></td>
								<td class="cell-left"><?= htmlspecialchars($tenantRow['first_name']) ?></td>
								<?php if ($showActions): ?>
									<td class="cell-actions">
										<a href="tenants.php?action=edit&amp;id=<?= $tenantRow['id'] ?>">Изменить</a>
										<a class="delete-link" href="tenants.php?action=delete&amp;id=<?= $tenantRow['id'] ?>">Удалить</a>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
