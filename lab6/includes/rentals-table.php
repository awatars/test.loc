<?php
declare(strict_types=1);

//Таблица записей об аренде. Использует $rentals — строки из getRentals(), $showActions — выводить ли колонку «Действия», $emptyText — сообщение, когда строк нет
?>
			<?php $columnCount = $showActions ? 8 : 7; ?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Объект аренды</th>
						<th>Арендатор</th>
						<th>Дата начала</th>
						<th>Срок, мес.</th>
						<th>Дата окончания</th>
						<th>Стоимость</th>
						<?php if ($showActions): ?>
							<th>Действия</th>
						<?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ($rentals === []): ?>
						<tr class="empty-row">
							<td colspan="<?= $columnCount ?>"><?= $emptyText ?></td>
						</tr>
					<?php else: ?>
						<?php foreach ($rentals as $rentalRow): ?>
							<tr>
								<td><?= $rentalRow['id'] ?></td>
								<td class="cell-left">
									<?= htmlspecialchars($rentalRow['property_name']) ?>
									<span class="subtext">(<?= htmlspecialchars($rentalRow['type_name']) ?>)</span>
								</td>
								<td class="cell-left"><?= htmlspecialchars($rentalRow['last_name']) ?> <?= htmlspecialchars($rentalRow['first_name']) ?></td>
								<td><?= formatDate($rentalRow['start_date']) ?></td>
								<td><?= $rentalRow['duration_months'] ?></td>
								<td><?= formatDate($rentalRow['end_date']) ?></td>
								<td class="cell-number"><?= formatPrice($rentalRow['total_price']) ?></td>
								<?php if ($showActions): ?>
									<td class="cell-actions">
										<a href="rentals.php?action=edit&amp;id=<?= $rentalRow['id'] ?>">Изменить</a>
										<a class="delete-link" href="rentals.php?action=delete&amp;id=<?= $rentalRow['id'] ?>">Удалить</a>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
