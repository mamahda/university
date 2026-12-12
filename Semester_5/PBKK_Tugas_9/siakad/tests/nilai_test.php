<?php
// Jalankan: php tests/nilai_test.php
define('BASEPATH', TRUE);
require __DIR__.'/../application/helpers/siakad_helper.php';

assert(nilai_akhir(80, 90, 85) === 85.0);
assert(huruf_mutu(85) === 'A' && huruf_mutu(84.99) === 'B' && huruf_mutu(70) === 'B');
assert(huruf_mutu(55) === 'C' && huruf_mutu(40) === 'D' && huruf_mutu(39.9) === 'E');
$ip = hitung_ip(array(
	array('sks' => 3, 'huruf' => 'A'),
	array('sks' => 2, 'huruf' => 'C'),
	array('sks' => 4, 'huruf' => NULL),
));
assert($ip['sks'] === 5 && $ip['ip'] === 3.2);
echo "OK\n";
