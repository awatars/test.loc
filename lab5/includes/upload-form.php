<?php
declare(strict_types=1);

//Форма загрузки ZIP-архива и сообщения об ошибках. Использует $uploadErrors, $siteProblems и $isSiteInstalled
?>
			<h2>Загрузка архива сайта</h2>

			<?php if ($isSiteInstalled): ?>
				<div class="warning-box">
					Внимание: при загрузке нового архива текущий сайт и вся накопленная статистика будут удалены и созданы заново.
				</div>
			<?php else: ?>
				<div class="info-box">
					<strong>Сайт ещё не установлен.</strong>
					Загрузите ZIP-архив с данными сайта: каталоги <code>pages</code> и <code>banners</code>,
					файлы <code>pages.json</code> и <code>tags.json</code>.
					<ul class="problem-list">
						<?php foreach ($siteProblems as $siteProblem): ?>
							<li><?= htmlspecialchars($siteProblem) ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php foreach ($uploadErrors as $uploadError): ?>
				<div class="error-message"><?= htmlspecialchars($uploadError) ?></div>
			<?php endforeach; ?>

			<!--Форма всегда отправляется на index.php — только эта страница обрабатывает загрузку-->
			<form method="POST" enctype="multipart/form-data" action="index.php">
				<div class="form-group">
					<label for="site_archive">ZIP-архив с данными сайта:</label>
					<input type="file" id="site_archive" name="site_archive" accept=".zip">
				</div>
				<div class="form-group">
					<input type="submit" value="Загрузить архив">
				</div>
			</form>

			<?php if ($isSiteInstalled): ?>
				<p><a class="back-link" href="index.php">← Вернуться на главную страницу</a></p>
			<?php endif; ?>
