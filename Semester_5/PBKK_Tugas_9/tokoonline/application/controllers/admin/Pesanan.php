<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pesanan extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('pesanan_model');
	}

	public function index()
	{
		$status = $this->input->get('status');
		$this->render('pesanan', array(
			'judul'      => 'Pesanan',
			'status'     => $status,
			'per_status' => $this->pesanan_model->per_status(),
			'rows'       => $this->pesanan_model->daftar(NULL, $status),
		));
	}

	public function detail($id)
	{
		$p = $this->pesanan_model->get((int) $id) OR show_404();
		$this->render('pesanan_detail', array('judul' => 'Pesanan '.$p['kode'], 'p' => $p));
	}

	public function maju($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol.', 405);
		$ok = $this->pesanan_model->maju((int) $id, $this->input->post('dari'));
		$this->session->set_flashdata($ok ? 'sukses' : 'gagal', $ok ? 'Status pesanan diperbarui.' : 'Status sudah berubah, muat ulang halaman.');
		redirect('admin/pesanan/detail/'.$id);
	}

	// Admin boleh membatalkan sebelum barang dikirim.
	public function batal($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol.', 405);
		$ok = $this->pesanan_model->batal((int) $id, array('baru', 'dibayar'));
		$this->session->set_flashdata($ok ? 'sukses' : 'gagal', $ok ? 'Pesanan dibatalkan dan stok dikembalikan.' : 'Pesanan yang sudah dikirim tidak bisa dibatalkan.');
		redirect('admin/pesanan/detail/'.$id);
	}
}
