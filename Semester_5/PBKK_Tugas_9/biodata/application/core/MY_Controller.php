<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Induk semua halaman yang wajib login.
class MY_Controller extends CI_Controller {

	protected $user;

	public function __construct()
	{
		parent::__construct();
		$this->user = $this->session->userdata('user');
		if ( ! $this->user)
		{
			$this->session->set_flashdata('error', 'Silakan masuk terlebih dahulu.');
			redirect('auth');
		}
	}

	// Diperiksa di server, bukan hanya menyembunyikan tombol.
	protected function hanya_admin()
	{
		if ($this->user['role'] !== 'admin')
		{
			show_error('Hanya admin yang boleh melakukan tindakan ini.', 403, '403 - Akses ditolak');
		}
	}

	protected function render($view, $data = array())
	{
		$data['user'] = $this->user;
		$data['aktif'] = $this->router->fetch_class();
		$this->load->view('templates/header', $data);
		$this->load->view('templates/sidebar', $data);
		$this->load->view('templates/topbar', $data);
		$this->load->view($view, $data);
		$this->load->view('templates/footer', $data);
	}
}
