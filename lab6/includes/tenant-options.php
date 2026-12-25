<?php
declare(strict_types=1);

//Варианты списка «Арендатор»: фамилия и имя. Использует $tenants — арендаторы, $selectedTenantId — выбранный вариант, $hasEmptyOption — выводить ли пустой вариант «выберите арендатора»
?>
							<?php if ($hasEmptyOption): ?>
								<option value="">— выберите арендатора —</option>
							<?php endif; ?>
							<?php foreach ($tenants as $tenantOption): ?>
								<option value="<?= $tenantOption['id'] ?>"<?= getSelectedAttribute((int) $tenantOption['id'], $selectedTenantId) ?>><?= htmlspecialchars($tenantOption['last_name']) ?> <?= htmlspecialchars($tenantOption['first_name']) ?></option>
							<?php endforeach; ?>
