<?php  //Developed by Wasifah Wajihah
// Dummy RUN RESULTS for Chapter 6: simulates ~6 years of future operation (2027-2032), 90 runs = 30 per member.
// Real crash data is NOT touched. Simulated rows are marked detection_run.is_simulated = 1.
require 'config.php';
mt_srand(2026);
$locs = $pdo->query("SELECT location_text FROM accident WHERE reported_by='import' GROUP BY location_text ORDER BY COUNT(*) DESC LIMIT 40")->fetchAll(PDO::FETCH_COLUMN);
if (!$locs) die('Import real_data.sql first (see README).');
$pdo->exec('DELETE FROM detection_run WHERE is_simulated=1');          // alerts cascade
$users = ['Member A', 'Member B', 'Member C'];
$r = $pdo->prepare('INSERT INTO detection_run (run_by,run_date,records_scanned,alerts_raised,runtime_ms,is_simulated) VALUES (?,?,?,?,?,1)');
$a = $pdo->prepare('INSERT INTO cluster_alert (run_id,location_text,period_month,observed,expected_count,sir) VALUES (?,?,?,?,?,?)');
for ($i = 0; $i < 90; $i++) {
    $d = date('Y-m-01', strtotime('2027-01-01 +' . intdiv($i * 72, 90) . ' months'));
    $n = 47680 + $i * 340 + mt_rand(0, 300);                           // data volume grows as new crashes are reported
    $k = mt_rand(4, 25); shuffle($locs);                                // real runs raised 4-48 alerts, so simulated runs do the same
    $ms = (int)(35 + ($n - 47680) * 0.001 * (0.8 + mt_rand(0, 50) / 100)); // starts at the ~35 ms measured on real runs
    $r->execute([$users[$i % 3], $d, $n, $k, $ms]);
    $rid = $pdo->lastInsertId();
    for ($j = 0; $j < $k; $j++) { $e = mt_rand(10, 35) / 10; $o = max(3, (int)ceil($e * 1.5) + mt_rand(0, 6)); $a->execute([$rid, $locs[$j], $d, $o, $e, round($o / $e, 2)]); }
}
echo 'Seeded 90 simulated runs (30 per member). <a href="results.php">View results</a>';
