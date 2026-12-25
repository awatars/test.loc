<?php
declare(strict_types=1);

//Плоская таблица содержимого файла выгрузки, прочитанного через SimpleXML
//Использует $xmlTuples — кортежи из readRentalsXmlFile(); XML_FIELDS задаёт столбцы, их подписи и то, атрибут это или узел
?>
			<!--Плоская таблица: строка — кортеж <rental>, столбец — атрибут или узел-->
			<h2>Содержимое файла (прочитано через SimpleXML)</h2>
			<?php if ($xmlTuples === []): ?>
				<p class="note">В файле нет ни одного кортежа.</p>
			<?php else: ?>
				<table class="data-table xml-table">
					<thead>
						<tr>
							<?php foreach (XML_FIELDS as $fieldParameters): ?>
								<th>
									<?= $fieldParameters['label'] ?>
									<br><span class="subtext"><?= $fieldParameters['kind'] === 'attribute' ? 'атрибут' : 'узел' ?></span>
								</th>
							<?php endforeach; ?>
							<th>Действие</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($xmlTuples as $xmlTuple): ?>
							<?php $tupleId = (int) getXmlFieldValue($xmlTuple, 'id'); ?>
							<tr>
								<?php foreach (XML_FIELDS as $fieldName => $fieldParameters): ?>
									<td class="<?= $fieldParameters['kind'] === 'attribute' ? 'cell-number' : 'cell-left' ?>"><?= htmlspecialchars(getXmlFieldValue($xmlTuple, $fieldName)) ?></td>
								<?php endforeach; ?>
								<td class="cell-actions">
									<?php if ($tupleId > 0): ?>
										<a href="xml.php?action=edit&amp;id=<?= $tupleId ?>">Изменить</a>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
