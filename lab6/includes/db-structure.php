<?php
declare(strict_types=1);

//Структура базы данных — какие таблицы, поля и связи создаёт инициализация
?>
			<!--Структура базы данных-->
			<h2>Структура базы данных</h2>
			<table class="data-table structure-table">
				<thead>
					<tr>
						<th>Таблица</th>
						<th>Поля</th>
						<th>Связи</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><code>property_types</code></td>
						<td class="cell-left"><code>id</code> — первичный ключ, <code>name</code></td>
						<td class="cell-left">Справочник типов объекта</td>
					</tr>
					<tr>
						<td><code>tenants</code></td>
						<td class="cell-left"><code>id</code> — первичный ключ, <code>last_name</code>, <code>first_name</code></td>
						<td class="cell-left">Арендаторы</td>
					</tr>
					<tr>
						<td><code>properties</code></td>
						<td class="cell-left"><code>id</code> — первичный ключ, <code>type_id</code>, <code>name</code>, <code>price</code></td>
						<td class="cell-left">Внешний ключ <code>type_id</code> → <code>property_types.id</code></td>
					</tr>
					<tr>
						<td><code>rentals</code></td>
						<td class="cell-left"><code>id</code> — первичный ключ, <code>property_id</code>, <code>tenant_id</code>, <code>start_date</code>, <code>duration_months</code></td>
						<td class="cell-left">Внешние ключи <code>property_id</code> → <code>properties.id</code>, <code>tenant_id</code> → <code>tenants.id</code></td>
					</tr>
				</tbody>
			</table>
			<p class="note">
				Внешние ключи объявлены с ON DELETE RESTRICT: запись, на которую есть ссылки, удалить нельзя.
				Каскадное удаление не используется.
			</p>
