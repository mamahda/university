<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Induk semua halaman yang wajib login. $peran membatasi siapa yang boleh membuka controller.
class MY_Controller extends CI_Controller {

	protected $user;
	protected $peran = array('admin', 'dosen', 'mahasiswa');

	public function __construct()
	{
		parent::__construct();
		$this->user = $this->session->userdata('user');
		if ( ! $this->user)
		{
			$this->session->set_flashdata('error', 'Silakan masuk terlebih dahulu.');
			redirect('auth');
		}
		if ( ! in_array($this->user['role'], (array) $this->peran, TRUE))
		{
			show_error('Halaman ini khusus '.implode(' / ', (array) $this->peran).'. Anda masuk sebagai '.$this->user['role'].'.', 403, '403 - Akses ditolak');
		}
	}

	protected function periode()
	{
		return $this->config->item('periode_aktif');
	}

	protected function render($view, $data = array())
	{
		$data['user'] = $this->user;
		$data['aktif'] = $this->uri->segment(1, 'dashboard');
		$this->load->view('templates/header', $data);
		$this->load->view('templates/sidebar', $data);
		$this->load->view('templates/topbar', $data);
		$this->load->view($view, $data);
		$this->load->view('templates/footer', $data);
	}
}
