<?php
declare(strict_types=1);

//Шаблон таблицы матрицы: подключается из matrix.php и выводит массив $matrix
?>
<table class="matrix-table">
	<tr>
		<th></th>
		<?php for ($columnIndex = 1, $columnCount = count($matrix[0]); $columnIndex <= $columnCount; $columnIndex++): ?>
			<th>Ст.<?= $columnIndex ?></th>
		<?php endfor; ?>
	</tr>
	<?php foreach ($matrix as $rowIndex => $row): ?>
		<tr>
			<th>Стр.<?= $rowIndex + 1 ?></th>
			<?php foreach ($row as $cellValue): ?>
				<td><?= $cellValue ?></td>
			<?php endforeach; ?>
		</tr>
	<?php endforeach; ?>
</table>
