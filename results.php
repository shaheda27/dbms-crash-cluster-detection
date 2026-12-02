<?php// Developed by Nooria Mohammadi
require 'config.php';
head('Results');
$months = $pdo->query("SELECT DATE_FORMAT(accident_date,'%Y-%m') FROM accident GROUP BY 1 ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
if (isset($_POST['run']) && $months) {            // detection: chosen month vs the average of the previous 12 months, per named location
    $pm = $_POST['month'] ?? '';
    $m = preg_match('/^\d{4}-\d{2}$/', $pm) ? "$pm-01" : "{$months[0]}-01";
    $t = microtime(true);
    $scanned = (int)$pdo->query('SELECT COUNT(*) FROM accident')->fetchColumn();
    $s = $pdo->prepare('SELECT * FROM (SELECT location_text,
        SUM(accident_date >= :a AND accident_date < DATE_ADD(:b, INTERVAL 1 MONTH)) AS obs,
        SUM(accident_date >= DATE_SUB(:c, INTERVAL 12 MONTH) AND accident_date < :d) / 12 AS exp_n
        FROM accident
        WHERE accident_date >= DATE_SUB(:e, INTERVAL 12 MONTH) AND accident_date < DATE_ADD(:f, INTERVAL 1 MONTH)
        GROUP BY location_text) t WHERE obs >= 3 AND exp_n > 0 AND obs / exp_n >= 1.5 ORDER BY obs / exp_n DESC');
    $s->execute([':a' => $m, ':b' => $m, ':c' => $m, ':d' => $m, ':e' => $m, ':f' => $m]);
    $alerts = $s->fetchAll();
    $ms = (int)round((microtime(true) - $t) * 1000);
    $pdo->prepare('INSERT INTO detection_run (run_by,run_date,records_scanned,alerts_raised,runtime_ms) VALUES (?,CURDATE(),?,?,?)')->execute([$user, $scanned, count($alerts), $ms]);
    $rid = $pdo->lastInsertId();
    $ia = $pdo->prepare('INSERT INTO cluster_alert (run_id,location_text,period_month,observed,expected_count,sir) VALUES (?,?,?,?,?,?)');
    foreach ($alerts as $a) $ia->execute([$rid, $a['location_text'], $m, $a['obs'], round($a['exp_n'], 2), round($a['obs'] / $a['exp_n'], 2)]);
    echo "<p class='ok'>Run #$rid by $user for " . substr($m, 0, 7) . ": $scanned records, " . count($alerts) . " alert(s), $ms ms.</p>";
}
$runs = $pdo->query('SELECT * FROM detection_run ORDER BY run_date, run_id')->fetchAll();
$byLoc = $pdo->query('SELECT a.location_text n, COUNT(*) c FROM cluster_alert a JOIN detection_run r ON r.run_id=a.run_id WHERE r.is_simulated=1 GROUP BY a.location_text ORDER BY c DESC LIMIT 8')->fetchAll();
$byUser = $pdo->query('SELECT run_by n, SUM(is_simulated=0) c FROM detection_run GROUP BY run_by')->fetchAll();
$byYear = $pdo->query('SELECT YEAR(run_date) n, ROUND(AVG(alerts_raised),1) c FROM detection_run GROUP BY YEAR(run_date) ORDER BY n')->fetchAll();
$perYear = $pdo->query("SELECT YEAR(accident_date) n, COUNT(*) c FROM accident WHERE reported_by='import' GROUP BY YEAR(accident_date) ORDER BY n")->fetchAll();
$topLoc = $pdo->query("SELECT location_text n, COUNT(*) c FROM accident WHERE reported_by='import' GROUP BY location_text ORDER BY c DESC LIMIT 10")->fetchAll();
$distRate = $pdo->query("SELECT d.district_name, COUNT(*) crashes, p.total_population pop, ROUND(COUNT(*)/p.total_population*100000,1) per100k
    FROM accident a JOIN district d ON d.district_id=a.district_id JOIN population p ON p.district_id=a.district_id
    WHERE a.reported_by='import' GROUP BY d.district_id, d.district_name, p.total_population ORDER BY crashes DESC LIMIT 5")->fetchAll();
$basis = $pdo->query("SELECT district_basis n, COUNT(*) c FROM accident WHERE reported_by='import' GROUP BY district_basis")->fetchAll();
$last = array_reverse(array_slice($runs, -10));
$alertRows = $pdo->query('SELECT a.alert_id, r.run_date, a.location_text, a.period_month, a.observed, a.expected_count, a.sir FROM cluster_alert a JOIN detection_run r ON r.run_id=a.run_id ORDER BY a.alert_id DESC LIMIT 10')->fetchAll();
$n = count($runs);
$recs = (int)$pdo->query('SELECT COUNT(*) FROM accident')->fetchColumn();
?>
<h2>Result analysis</h2>
<form method="post">Detect for month: <select name="month"><?php foreach ($months as $mo) echo "<option>$mo</option>"; ?></select> <button name="run" value="1">Run detection now</button></form>
<div class="cards">
  <div><b>Total runs</b><br><?= $n ?></div>
  <div><b>Average runtime</b><br><?= $n ? round(array_sum(array_column($runs, 'runtime_ms')) / $n, 1) : 0 ?> ms</div>
  <div><b>Alerts raised</b><br><?= array_sum(array_column($runs, 'alerts_raised')) ?></div>
  <div><b>Crash records</b><br><?= $recs ?></div>
</div>
<h3>Last 10 runs</h3>
<table><tr><th>Run</th><th>User</th><th>Date</th><th>Records scanned</th><th>Alerts</th><th>Runtime (ms)</th><th>Simulated</th></tr>
<?php foreach ($last as $x) echo "<tr><td>{$x['run_id']}</td><td>{$x['run_by']}</td><td>{$x['run_date']}</td><td>{$x['records_scanned']}</td><td>{$x['alerts_raised']}</td><td>{$x['runtime_ms']}</td><td>" . ($x['is_simulated'] ? 'yes' : 'no') . '</td></tr>'; ?></table>
<h3>Latest cluster alerts</h3>
<table><tr><th>Alert</th><th>Run date</th><th>Location</th><th>Month</th><th>Observed</th><th>Expected</th><th>SIR</th></tr>
<?php foreach ($alertRows as $x) echo "<tr><td>{$x['alert_id']}</td><td>{$x['run_date']}</td><td>{$x['location_text']}</td><td>" . substr($x['period_month'], 0, 7) . "</td><td>{$x['observed']}</td><td>{$x['expected_count']}</td><td>{$x['sir']}</td></tr>"; ?></table>
<h3>Real data: districts, population and how districts were decided</h3>
<table><tr><th>District</th><th>Crashes 2007-2021</th><th>Population (2011 census)</th><th>Crashes per 100,000</th></tr>
<?php foreach ($distRate as $x) echo "<tr><td>{$x['district_name']}</td><td>{$x['crashes']}</td><td>{$x['pop']}</td><td>{$x['per100k']}</td></tr>"; ?></table>
<p>District decided by: <?= implode(', ', array_map(fn($b) => "{$b['n']} = {$b['c']}", $basis)) ?></p>
<style>.charts div{height:300px}</style>
<h3>Charts</h3>
<div class="charts">
  <div><canvas id="c1"></canvas></div><div><canvas id="c2"></canvas></div>
  <div><canvas id="c3"></canvas></div><div><canvas id="c4"></canvas></div>
  <div><canvas id="c5"></canvas></div><div><canvas id="c6"></canvas></div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
<script>
Chart.defaults.maintainAspectRatio = false;
const runs = <?= json_encode($runs) ?>, dist = <?= json_encode($byLoc) ?>, py = <?= json_encode($perYear) ?>, tl = <?= json_encode($topLoc) ?>, usr = <?= json_encode($byUser) ?>, yr = <?= json_encode($byYear) ?>;
const short = t => { t = t.split(',')[0].trim(); return t.length > 30 ? t.slice(0, 29) + '…' : t; };
const ax = (x, y) => ({ scales: { x: { title: { display: true, text: x } }, y: { title: { display: true, text: y }, beginAtZero: true } } });
new Chart(c1, { type: 'scatter', data: { datasets: [{ label: 'Run', data: runs.map(r => ({ x: +r.records_scanned, y: +r.runtime_ms })), backgroundColor: '#2F5597' }] }, options: { ...ax('Records scanned', 'Runtime (ms)'), plugins: { title: { display: true, text: 'Runtime vs data volume' } } } });
new Chart(c2, { type: 'bar', data: { labels: dist.map(d => short(d.n)), datasets: [{ label: 'Alerts', data: dist.map(d => +d.c), backgroundColor: '#C55A11' }] }, options: { ...{ indexAxis: 'y' }, plugins: { title: { display: true, text: 'Simulated alerts by location (top 8)' }, tooltip: { callbacks: { title: i => dist[i[0].dataIndex].n } } } } });
new Chart(c3, { type: 'bar', data: { labels: yr.map(d => d.n), datasets: [{ label: 'Alerts', data: yr.map(d => +d.c), backgroundColor: '#4E7D1F' }] }, options: { ...ax('Year', 'Average alerts per run'), plugins: { title: { display: true, text: 'Average alerts per run by year (2026 = real runs, 2027+ = simulated)' } } } });
new Chart(c4, { type: 'doughnut', data: { labels: usr.map(d => d.n), datasets: [{ data: usr.map(d => +d.c), backgroundColor: ['#2F5597', '#C55A11', '#4E7D1F'] }] }, options: { plugins: { title: { display: true, text: 'Real runs per member' } } } });
new Chart(c5, { type: 'bar', data: { labels: py.map(d => d.n), datasets: [{ label: 'Crashes', data: py.map(d => +d.c), backgroundColor: '#2F5597' }] }, options: { ...ax('Year', 'Crashes'), plugins: { title: { display: true, text: 'Real data: crashes per year' } } } });
new Chart(c6, { type: 'bar', data: { labels: tl.map(d => short(d.n)), datasets: [{ label: 'Crashes', data: tl.map(d => +d.c), backgroundColor: '#C55A11' }] }, options: { indexAxis: 'y', plugins: { title: { display: true, text: 'Real data: top 10 locations' }, tooltip: { callbacks: { title: i => tl[i[0].dataIndex].n } } } } });
</script>
