<?php
declare(strict_types=1);

//Варианты списка «Объект аренды»: название, тип и цена объекта. Использует $properties — объекты, $selectedPropertyId — выбранный вариант, $hasEmptyOption — выводить ли пустой вариант «выберите объект»
?>
							<?php if ($hasEmptyOption): ?>
								<option value="">— выберите объект —</option>
							<?php endif; ?>
							<?php foreach ($properties as $propertyOption): ?>
								<option value="<?= $propertyOption['id'] ?>"<?= getSelectedAttribute((int) $propertyOption['id'], $selectedPropertyId) ?>><?= htmlspecialchars($propertyOption['name']) ?> — <?= htmlspecialchars($propertyOption['type_name']) ?>, <?= formatPrice($propertyOption['price']) ?></option>
							<?php endforeach; ?>
