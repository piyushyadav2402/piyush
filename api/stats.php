<?php
// Live host stats for the NOC dashboard — real values from this Apache/PHP instance.
header('Content-Type: application/json');
header('Cache-Control: no-store');

// session uptime: persist first-hit timestamp
$stampFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'piyush_portfolio_boot.txt';
if (!file_exists($stampFile)) {
    @file_put_contents($stampFile, (string) time());
}
$boot = (int) @file_get_contents($stampFile);
if ($boot <= 0) { $boot = time(); }
$uptime = time() - $boot;

// disk usage for the drive hosting the site
$drive = substr(__DIR__, 0, 3); // e.g. "C:\"
$diskFree  = @disk_free_space($drive);
$diskTotal = @disk_total_space($drive);

// real CPU load where available (Linux); Windows has no cheap equivalent
$load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;

// quick MySQL reachability probe (no credentials leaked; localhost only)
$mysqlUp = false;
$sock = @fsockopen('127.0.0.1', 3306, $errno, $errstr, 0.15);
if ($sock) { $mysqlUp = true; fclose($sock); }

echo json_encode([
    'host'      => gethostname() ?: 'localhost',
    'os'        => PHP_OS_FAMILY . ' (' . php_uname('r') . ')',
    'server'    => $_SERVER['SERVER_SOFTWARE'] ?? 'Apache',
    'php'       => PHP_VERSION,
    'time'      => date('Y-m-d H:i:s T'),
    'uptime'    => $uptime,
    'disk_free' => $diskFree !== false ? round($diskFree / 1073741824, 1) : null,   // GiB
    'disk_total'=> $diskTotal !== false ? round($diskTotal / 1073741824, 1) : null,
    'mem_used'  => round(memory_get_usage(true) / 1048576, 2),                      // MiB
    'mem_peak'  => round(memory_get_peak_usage(true) / 1048576, 2),
    'load'      => $load !== false ? $load[0] : null,
    'mysql'     => $mysqlUp,
]);
