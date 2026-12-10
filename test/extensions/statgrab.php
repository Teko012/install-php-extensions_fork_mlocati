<?php

require_once __DIR__ . '/_bootstrap.php';

echo 'Checking statgrab... ';

$stats = sg_general_stats();
if (!is_array($stats) || !isset($stats['ncpus']) || $stats['ncpus'] < 1) {
    throw new TestFailedException('sg_general_stats() returned an unexpected value');
}

$stats = sg_network_stats();
if (!is_array($stats) || $stats === []) {
    throw new TestFailedException('sg_network_stats() returned no network interfaces');
}

if (!is_array(sg_fs_stats())) {
    throw new TestFailedException('sg_fs_stats() failed');
}

if (!is_array(sg_diskio_stats())) {
    throw new TestFailedException('sg_diskio_stats() failed');
}

echo "passed.\n";
