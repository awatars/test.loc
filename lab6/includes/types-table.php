<?php
declare(strict_types=1);

//Таблица справочника типов объекта. Использует $propertyTypes — типы (id, name, property_count — число объектов этого типа)
?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Тип объекта</th>
						<th>Объектов аренды</th>
						<th>Действия</th>
					</tr>
				</thead>
				<tbody>
					<?php if ($propertyTypes === []): ?>
						<tr class="empty-row">
							<td colspan="4">В справочнике нет ни одного типа объекта</td>
						</tr>
					<?php else: ?>
						<?php foreach ($propertyTypes as $propertyType): ?>
							<tr>
								<td><?= $propertyType['id'] ?></td>
								<td class="cell-left"><?= htmlspecialchars($propertyType['name']) ?></td>
								<td><?= $propertyType['property_count'] ?></td>
								<td class="cell-actions">
									<a href="types.php?action=edit&amp;id=<?= $propertyType['id'] ?>">Изменить</a>
									<a class="delete-link" href="types.php?action=delete&amp;id=<?= $propertyType['id'] ?>">Удалить</a>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
