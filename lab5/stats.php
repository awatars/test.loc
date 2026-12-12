<?php
declare(strict_types=1);

//Инициализация
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$menuBasePath = '..';
$pageTitle = 'Лаб. 5 — Статистика';

require __DIR__ . '/functions.php';

//$uploadErrors нужна для формы загрузки (она подключается, если сайт не установлен)
$uploadErrors = [];

$siteProblems = findSiteProblems(SITE_PATH, true);
$isSiteInstalled = ($siteProblems === []);

//Данные для таблиц. Эта страница ничего не считает: только читает готовые счётчики и рассчитывает по ним CTR, CTB и CTI
$bannerReport = ['rows' => [], 'totals' => []];
$tagReport = [];

if ($isSiteInstalled) {
	$siteData = loadSiteData(SITE_PATH);
	$bannerReport = buildBannerReport($siteData['pages'], readJsonFile(BANNER_STATS_FILE));
	$tagReport = buildTagReport($siteData['tagMap'], $siteData['pages'], readJsonFile(TAG_STATS_FILE));
}

require __DIR__ . '/includes/top.php';
?>
			<!--Форма загрузки (сайт не установлен) или таблицы статистики-->
			<?php if (!$isSiteInstalled): ?>
				<h1>Статистика</h1>

				<?php require __DIR__ . '/includes/upload-form.php'; ?>
			<?php else: ?>
				<h1>Статистика</h1>
				<p class="task-desc">
					Показы баннеров считаются на главной странице, переходы и визиты — на странице материала,
					клики по тегам — в облаке тегов. Данные хранятся в файлах
					<code>site/statistics/banner_stats.json</code> и <code>site/statistics/tag_stats.json</code>.
				</p>

				<div class="toolbar">
					<a href="index.php">На главную</a>
				</div>

				<!--Таблица по баннерам и страницам-->
				<h2>Баннеры и страницы</h2>
				<table class="stats-table">
					<thead>
						<tr>
							<th>Страница</th>
							<th>Показы</th>
							<th>Переходы по баннеру</th>
							<th>Прямые визиты</th>
							<th>Действия после баннера</th>
							<th>CTR</th>
							<th>CTB</th>
							<th>CTI</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($bannerReport['rows'] as $reportRow): ?>
							<tr>
								<td class="cell-page">
									<img src="site/<?= htmlspecialchars($reportRow['bannerPath']) ?>" alt="" width="40" height="40">
									<a href="page.php?id=<?= $reportRow['id'] ?>"><?= htmlspecialchars($reportRow['title']) ?></a>
								</td>
								<td><?= $reportRow['shows'] ?></td>
								<td><?= $reportRow['clicks'] ?></td>
								<td><?= $reportRow['directVisits'] ?></td>
								<td><?= $reportRow['actions'] ?></td>
								<td><?= $reportRow['ctr'] ?>%</td>
								<td><?= $reportRow['ctb'] ?>%</td>
								<td><?= $reportRow['cti'] ?>%</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<td>Итого</td>
							<td><?= $bannerReport['totals']['shows'] ?></td>
							<td><?= $bannerReport['totals']['clicks'] ?></td>
							<td><?= $bannerReport['totals']['directVisits'] ?></td>
							<td><?= $bannerReport['totals']['actions'] ?></td>
							<td><?= $bannerReport['totals']['ctr'] ?>%</td>
							<td><?= $bannerReport['totals']['ctb'] ?>%</td>
							<td><?= $bannerReport['totals']['cti'] ?>%</td>
						</tr>
					</tfoot>
				</table>

				<!--Таблица по облаку тегов-->
				<h2>Облако тегов</h2>
				<?php if ($tagReport === []): ?>
					<p>В файле tags.json нет тегов.</p>
				<?php else: ?>
					<table class="stats-table">
						<thead>
							<tr>
								<th>Тег</th>
								<th>Страницы по тегу</th>
								<th>Клики по тегу</th>
								<th>Переходы к страницам из списка</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($tagReport as $tagRow): ?>
								<tr>
									<td class="cell-tag"><a href="tag.php?tag=<?= urlencode($tagRow['name']) ?>"><?= htmlspecialchars($tagRow['name']) ?></a></td>
									<td><?= htmlspecialchars(implode(', ', $tagRow['pageTitles'])) ?></td>
									<td><?= $tagRow['clicks'] ?></td>
									<td><?= $tagRow['pageTransitions'] ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<!--Формулы метрик-->
				<h2>Как считаются метрики</h2>
				<div class="info-box formulas">
					CTR = переходы по баннеру / показы баннера × 100%<br>
					CTB = нажатия кнопки после баннера / переходы по баннеру × 100%<br>
					CTI = переходы по баннеру / (переходы по баннеру + прямые визиты) × 100%<br>
					Если знаменатель равен нулю, метрика считается равной 0%.
				</div>
			<?php endif; ?>
<?php require __DIR__ . '/includes/bottom.php'; ?>
