<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Katalog extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('produk_model');
	}

	public function index()
	{
		$q = trim((string) $this->input->get('q'));
		$slug = $this->input->get('kategori');
		$this->render('katalog', array(
			'judul'  => 'Katalog',
			'q'      => $q,
			'slug'   => $slug,
			'produk' => $this->produk_model->katalog($q, $slug),
		));
	}

	public function produk($id)
	{
		$p = $this->produk_model->get($id) OR show_404();
		$this->render('produk', array(
			'judul'  => $p['nama'],
			'p'      => $p,
			'serupa' => $this->produk_model->serupa($p),
			'di_keranjang' => $this->keranjang_model->isi()[$p['id']] ?? 0,
		));
	}
}
