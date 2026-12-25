<?php
declare(strict_types=1);

//Форма редактирования элемента <rental> через DOM-парсер. Использует $pageData (currentRentalId — id элемента, formValues — значения полей), $maxLengthAttributes — готовые атрибуты maxlength для текстовых полей ('' — ограничения нет)
//XML_FIELDS задаёт поля формы, их подписи и типы
?>
			<div class="edit-box">
				<h2>Редактирование элемента &lt;rental id="<?= $pageData['currentRentalId'] ?>"&gt;</h2>
				<p class="note">
					Новые значения записываются в атрибуты и узлы элемента через DOM-парсер и сохраняются в файл <code>rentals.xml</code>.
					База данных при этом не изменяется: повторное формирование выгрузки снова возьмёт данные из базы.
				</p>

				<!--Форма редактирования. id передаётся скрытым полем — по нему элемент находится в документе-->
				<form method="GET">
					<input type="hidden" name="action" value="update">
					<input type="hidden" name="id" value="<?= $pageData['currentRentalId'] ?>">
					<?php foreach (XML_FIELDS as $fieldName => $fieldParameters): ?>
						<?php if ($fieldName === 'id'): ?>
							<div class="form-row">
								<label>id:</label>
								<span><?= $pageData['currentRentalId'] ?></span>
								<span class="field-kind">атрибут, идентификатор элемента — не меняется</span>
							</div>
						<?php else: ?>
							<div class="form-row">
								<label for="<?= $fieldName ?>"><?= $fieldParameters['label'] ?>:</label>
								<?php if ($fieldParameters['inputType'] === 'text'): ?>
									<input type="text" id="<?= $fieldName ?>" name="<?= $fieldName ?>" value="<?= htmlspecialchars($pageData['formValues'][$fieldName]) ?>"<?= $maxLengthAttributes[$fieldName] ?>>
								<?php elseif ($fieldParameters['inputType'] === 'date'): ?>
									<input type="date" id="<?= $fieldName ?>" name="<?= $fieldName ?>" value="<?= htmlspecialchars($pageData['formValues'][$fieldName]) ?>">
								<?php else: ?>
									<input type="number" id="<?= $fieldName ?>" name="<?= $fieldName ?>" value="<?= htmlspecialchars($pageData['formValues'][$fieldName]) ?>">
								<?php endif; ?>
								<span class="field-kind"><?= $fieldParameters['kind'] === 'attribute' ? 'атрибут' : 'узел' ?></span>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
					<div class="form-group">
						<input type="submit" value="Сохранить">
					</div>
				</form>
				<p><a class="back-link" href="xml.php">← Отмена, вернуться к таблице</a></p>
			</div>
