<?php
declare(strict_types=1);

//Таблица объектов аренды. Использует $propertyRows — строки (id, type_name, name, price), $showActions — выводить ли колонку «Действия» (она нужна на странице объектов и не нужна в запросах выборки), $emptyText — сообщение, когда строк нет
?>
			<?php $columnCount = $showActions ? 5 : 4; ?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Тип</th>
						<th>Название объекта</th>
						<th>Цена за месяц</th>
						<?php if ($showActions): ?>
							<th>Действия</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ($propertyRows === []): ?>
						<tr class="empty-row">
							<td colspan="<?= $columnCount ?>"><?= $emptyText ?></td>
						</tr>
					<?php else: ?>
						<?php foreach ($propertyRows as $propertyRow): ?>
							<tr>
								<td><?= $propertyRow['id'] ?></td>
								<td class="cell-left"><?= htmlspecialchars($propertyRow['type_name']) ?></td>
								<td class="cell-left"><?= htmlspecialchars($propertyRow['name']) ?></td>
								<td class="cell-number"><?= formatPrice($propertyRow['price']) ?></td>
								<?php if ($showActions): ?>
									<td class="cell-actions">
										<a href="properties.php?action=edit&amp;id=<?= $propertyRow['id'] ?>">Изменить</a>
										<a class="delete-link" href="properties.php?action=delete&amp;id=<?= $propertyRow['id'] ?>">Удалить</a>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
