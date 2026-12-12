<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pesanan extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->wajib_login('pelanggan');
		$this->load->model('pesanan_model');
	}

	public function index()
	{
		$this->render('pesanan', array('judul' => 'Pesanan Saya', 'rows' => $this->pesanan_model->daftar($this->user['id'])));
	}

	public function detail($id)
	{
		$p = $this->_milik($id);
		$this->render('pesanan_detail', array('judul' => 'Pesanan '.$p['kode'], 'p' => $p));
	}

	public function batal($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Batalkan.', 405);
		$this->_milik($id);
		$ok = $this->pesanan_model->batal($id, array('baru'));
		$this->session->set_flashdata($ok ? 'sukses' : 'gagal', $ok ? 'Pesanan dibatalkan dan stok dikembalikan.' : 'Pesanan hanya bisa dibatalkan selama statusnya masih baru.');
		redirect('pesanan/detail/'.$id);
	}

	// Pelanggan hanya boleh membuka pesanannya sendiri.
	private function _milik($id)
	{
		$p = $this->pesanan_model->get((int) $id);
		if ( ! $p || $p['user_id'] != $this->user['id']) show_404();
		return $p;
	}
}
