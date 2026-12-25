<?php
declare(strict_types=1);

//Таблица результата запроса «Арендаторы с числом аренд и средним сроком аренды». Использует $tenantStatistics — строки (id, last_name, first_name, rentals_count, avg_duration)
?>
			<table class="data-table">
				<thead>
					<tr>
						<th>id</th>
						<th>Фамилия</th>
						<th>Имя</th>
						<th>Арендовал, раз</th>
						<th>Средний срок аренды, мес.</th>
					</tr>
				</thead>
				<tbody>
					<?php if ($tenantStatistics === []): ?>
						<tr class="empty-row">
							<td colspan="5">В базе нет ни одного арендатора</td>
						</tr>
					<?php else: ?>
						<?php foreach ($tenantStatistics as $tenantRow): ?>
							<tr>
								<td><?= $tenantRow['id'] ?></td>
								<td class="cell-left"><?= htmlspecialchars($tenantRow['last_name']) ?></td>
								<td class="cell-left"><?= htmlspecialchars($tenantRow['first_name']) ?></td>
								<td><?= $tenantRow['rentals_count'] ?></td>
								<td><?= formatAverage($tenantRow['avg_duration']) ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
