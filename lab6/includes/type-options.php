<?php
declare(strict_types=1);

//Варианты списка «Тип объекта». Использует $propertyTypes — типы из справочника, $selectedTypeId — выбранный вариант, $hasEmptyOption — выводить ли пустой вариант «выберите тип» (он нужен форме добавления)
?>
							<?php if ($hasEmptyOption): ?>
								<option value="">— выберите тип —</option>
							<?php endif; ?>
							<?php foreach ($propertyTypes as $propertyType): ?>
								<option value="<?= $propertyType['id'] ?>"<?= getSelectedAttribute((int) $propertyType['id'], $selectedTypeId) ?>><?= htmlspecialchars($propertyType['name']) ?></option>
							<?php endforeach; ?>
