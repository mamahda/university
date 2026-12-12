<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Keranjang extends MY_Controller {

	public function index()
	{
		$this->render('keranjang', array('judul' => 'Keranjang', 'r' => $this->keranjang_model->ringkasan()));
	}

	public function tambah()
	{
		$id = (int) $this->input->post('produk_id');
		$err = $this->keranjang_model->set($id, $this->input->post('qty'), TRUE);
		$this->session->set_flashdata($err ? 'gagal' : 'sukses', $err ?: 'Produk masuk keranjang.');
		redirect($err ? 'produk/'.$id : 'keranjang');
	}

	public function ubah()
	{
		foreach ((array) $this->input->post('qty') as $id => $qty)
		{
			$err = $this->keranjang_model->set((int) $id, $qty);
			if ($err) $this->session->set_flashdata('gagal', $err);
		}
		redirect('keranjang');
	}

	public function hapus($id)
	{
		if ($this->input->method() === 'post') $this->keranjang_model->hapus((int) $id);
		redirect('keranjang');
	}
}
