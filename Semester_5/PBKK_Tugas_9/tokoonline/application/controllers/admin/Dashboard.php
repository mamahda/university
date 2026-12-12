<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Admin_Controller {

	public function index()
	{
		$this->load->model(array('pesanan_model', 'produk_model'));
		$this->render('dashboard', array(
			'judul'      => 'Dashboard',
			'omzet'      => $this->pesanan_model->omzet(),
			'per_status' => $this->pesanan_model->per_status(),
			'pelanggan'  => $this->db->where('role', 'pelanggan')->count_all_results('user'),
			'menipis'    => $this->produk_model->stok_menipis($this->config->item('stok_tipis')),
			'terlaris'   => $this->produk_model->terlaris(5),
			'terbaru'    => array_slice($this->pesanan_model->daftar(), 0, 5),
		));
	}
}
