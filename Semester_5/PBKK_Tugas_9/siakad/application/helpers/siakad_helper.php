<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Nilai akhir = 30% tugas + 30% UTS + 40% UAS.
function nilai_akhir($tugas, $uts, $uas)
{
	return round(0.3 * $tugas + 0.3 * $uts + 0.4 * $uas, 2);
}

function huruf_mutu($nilai)
{
	if ($nilai >= 85) return 'A';
	if ($nilai >= 70) return 'B';
	if ($nilai >= 55) return 'C';
	if ($nilai >= 40) return 'D';
	return 'E';
}

function bobot_huruf($huruf)
{
	$b = array('A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'E' => 0);
	return $b[$huruf];
}

// IP = jumlah (SKS x bobot) / jumlah SKS, hanya dari baris yang sudah bernilai.
function hitung_ip($rows)
{
	$sks = 0; $mutu = 0;
	foreach ($rows as $r)
	{
		if ($r['huruf'] === NULL) continue;
		$sks += $r['sks'];
		$mutu += $r['sks'] * bobot_huruf($r['huruf']);
	}
	return array('ip' => $sks ? round($mutu / $sks, 2) : 0, 'sks' => $sks);
}

function jam($t)
{
	return substr($t, 0, 5);
}
