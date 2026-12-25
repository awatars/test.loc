<?php
declare(strict_types=1);

//Начало файла выгрузки в том виде, в каком он записан на диске. Использует $xmlSourceExcerpt — первые строки файла
?>
			<!--Структура кортежа: атрибуты и узлы-->
			<h2>Начало файла rentals.xml</h2>
			<pre class="xml-code"><?= htmlspecialchars($xmlSourceExcerpt) ?></pre>
