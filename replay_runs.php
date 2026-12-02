<?php  //developed by Wasifah Wajihah
// Replays the 90 planned detection runs (30 per member, in the planned order) on the CLEANED location names.
// WARNING: deletes every real detection run (is_simulated = 0) first. Simulated runs are not touched.
require 'config.php';
if (($_GET['go'] ?? '') !== 'yes') die('This deletes all real detection runs and replays the 90 planned runs. <a href="?go=yes">Continue</a>');
set_time_limit(600);
$plan = [
    'Member A' => ['2008-04', '2009-03', '2009-04', '2009-05', '2009-07', '2010-05', '2010-07', '2010-10', '2012-04', '2012-12', '2013-02', '2013-03', '2013-05', '2013-11', '2014-08', '2014-09', '2015-04', '2015-07', '2016-01', '2016-04', '2016-07', '2016-12', '2017-08', '2018-06', '2018-12', '2019-03', '2020-05', '2020-09', '2020-10', '2021-10'],
    'Member B' => ['2008-01', '2008-03', '2008-07', '2009-11', '2010-03', '2011-12', '2012-03', '2012-06', '2012-07', '2013-04', '2013-06', '2013-10', '2014-02', '2014-10', '2015-02', '2015-06', '2017-07', '2017-10', '2018-02', '2018-08', '2019-05', '2019-06', '2019-10', '2019-12', '2020-03', '2020-07', '2021-04', '2021-05', '2021-06', '2021-09'],
    'Member C' => ['2008-12', '2009-02', '2009-08', '2009-09', '2010-02', '2010-06', '2010-09', '2011-01', '2011-11', '2012-10', '2012-11', '2013-01', '2013-07', '2013-08', '2014-01', '2014-03', '2014-05', '2015-08', '2016-06', '2017-01', '2017-04', '2017-05', '2018-09', '2019-01', '2019-09', '2019-11', '2020-01', '2020-06', '2020-12', '2021-01'],
];
$pdo->exec('DELETE FROM detection_run WHERE is_simulated=0');
$q = $pdo->prepare('SELECT * FROM (SELECT location_text,
    SUM(accident_date >= :a AND accident_date < DATE_ADD(:b, INTERVAL 1 MONTH)) AS obs,
    SUM(accident_date >= DATE_SUB(:c, INTERVAL 12 MONTH) AND accident_date < :d) / 12 AS exp_n
    FROM accident
    WHERE accident_date >= DATE_SUB(:e, INTERVAL 12 MONTH) AND accident_date < DATE_ADD(:f, INTERVAL 1 MONTH)
    GROUP BY location_text) t WHERE obs >= 3 AND exp_n > 0 AND obs / exp_n >= 1.5 ORDER BY obs / exp_n DESC');
$ir = $pdo->prepare('INSERT INTO detection_run (run_by,run_date,records_scanned,alerts_raised,runtime_ms) VALUES (?,CURDATE(),?,?,?)');
$ia = $pdo->prepare('INSERT INTO cluster_alert (run_id,location_text,period_month,observed,expected_count,sir) VALUES (?,?,?,?,?,?)');
$n = 0; $total = 0;
foreach ($plan as $who => $months) foreach ($months as $ym) {
    $m = "$ym-01"; $t = microtime(true);
    $scanned = (int)$pdo->query('SELECT COUNT(*) FROM accident')->fetchColumn();
    $q->execute([':a' => $m, ':b' => $m, ':c' => $m, ':d' => $m, ':e' => $m, ':f' => $m]);
    $alerts = $q->fetchAll();
    $ms = (int)round((microtime(true) - $t) * 1000);
    $ir->execute([$who, $scanned, count($alerts), $ms]);
    $rid = $pdo->lastInsertId();
    foreach ($alerts as $a) $ia->execute([$rid, $a['location_text'], $m, $a['obs'], round($a['exp_n'], 2), round($a['obs'] / $a['exp_n'], 2)]);
    $n++; $total += count($alerts);
}
echo "Replayed $n runs, $total alerts in total. <a href=\"results.php\">View results</a>";
