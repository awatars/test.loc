<?php
declare(strict_types=1);

//Таблица результата запроса «Объекты, которые сдавались более 3 раз». Использует $oftenRentedProperties — строки (id, type_name, name, price, rentals_count)
?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Тип</th>
						<th>Название объекта</th>
						<th>Цена за месяц</th>
						<th>Сдавался, раз</th>
					</tr>
				</thead>
				<tbody>
					<?php if ($oftenRentedProperties === []): ?>
						<tr class="empty-row">
							<td colspan="5">Нет объектов, которые сдавались более 3 раз</td>
						</tr>
					<?php else: ?>
						<?php foreach ($oftenRentedProperties as $propertyRow): ?>
							<tr>
								<td><?= $propertyRow['id'] ?></td>
								<td class="cell-left"><?= htmlspecialchars($propertyRow['type_name']) ?></td>
								<td class="cell-left"><?= htmlspecialchars($propertyRow['name']) ?></td>
								<td class="cell-number"><?= formatPrice($propertyRow['price']) ?></td>
								<td><?= $propertyRow['rentals_count'] ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
