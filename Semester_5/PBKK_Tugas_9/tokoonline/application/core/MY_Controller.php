<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Halaman toko (boleh tamu).
class MY_Controller extends CI_Controller {

	protected $user;

	public function __construct()
	{
		parent::__construct();
		$this->user = $this->session->userdata('user');
		$this->load->model('keranjang_model');
	}

	protected function wajib_login($role)
	{
		if ( ! $this->user)
		{
			$this->session->set_userdata('kembali', uri_string());
			$this->session->set_flashdata('gagal', 'Silakan masuk terlebih dahulu.');
			redirect('masuk');
		}
		if ($this->user['role'] !== $role)
		{
			show_error('Halaman ini khusus '.$role.'.', 403, '403 - Akses ditolak');
		}
	}

	protected function render($view, $data = array())
	{
		$data['user'] = $this->user;
		$data['jml_keranjang'] = $this->keranjang_model->jumlah();
		$data['kategori_nav'] = $this->db->order_by('nama')->get('kategori')->result_array();
		$this->load->view('templates/toko_header', $data);
		$this->load->view('toko/'.$view, $data);
		$this->load->view('templates/toko_footer', $data);
	}
}

// Panel admin.
class Admin_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->wajib_login('admin');
	}

	protected function render($view, $data = array())
	{
		$data['user'] = $this->user;
		$data['aktif'] = $this->router->fetch_class();
		$this->load->view('templates/admin_header', $data);
		$this->load->view('admin/'.$view, $data);
		$this->load->view('templates/admin_footer', $data);
	}
}
