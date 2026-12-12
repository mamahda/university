<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function rupiah($n)
{
	return 'Rp'.number_format($n, 0, ',', '.');
}

function badge_status($s)
{
	$w = array('baru' => 'secondary', 'dibayar' => 'info', 'dikirim' => 'primary', 'selesai' => 'success', 'batal' => 'danger');
	return '<span class="badge badge-'.$w[$s].' text-capitalize">'.$s.'</span>';
}

// Gambar produk, atau kotak berwarna dengan ikon kategori bila belum ada foto.
function gambar_produk($p, $tinggi = 180)
{
	if ( ! empty($p['foto']))
	{
		return '<img src="'.base_url('uploads/produk/'.$p['foto']).'" alt="'.html_escape($p['nama']).'" class="w-100" style="height:'.$tinggi.'px;object-fit:cover">';
	}
	$warna = array('#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#6f42c1');
	$c = $warna[$p['kategori_id'] % count($warna)];
	return '<div class="d-flex align-items-center justify-content-center text-white" style="height:'.$tinggi.'px;background:linear-gradient(135deg,'.$c.','.$c.'aa)">'
		.'<i class="fas '.html_escape($p['ikon'] ?? 'fa-box').' fa-3x" aria-hidden="true"></i></div>';
}
