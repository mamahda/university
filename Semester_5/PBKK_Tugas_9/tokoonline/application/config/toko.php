<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['nama_toko']   = 'Lapak Kampus';
$config['ongkir']      = 15000;
$config['gratis_min']  = 500000;   // ongkir gratis bila subtotal mencapai nilai ini
$config['stok_tipis']  = 5;
$config['rekening']    = 'BNI 0123456789 a.n. Lapak Kampus';
$config['metode']      = array('transfer' => 'Transfer bank', 'cod' => 'Bayar di tempat (COD)');
// Status hanya maju satu langkah.
$config['alur_status'] = array('baru' => 'dibayar', 'dibayar' => 'dikirim', 'dikirim' => 'selesai');
