<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends CI_Controller {

	public function about()
	{
		$this->_tampil('about', 'About');
	}

	public function contact()
	{
		$this->_tampil('contact', 'Contact');
	}

	// Pola header, isi, footer cukup ditulis sekali.
	private function _tampil($halaman, $judul)
	{
		$data = array('judul' => $judul, 'p' => $this->config->item('profil'));
		$this->load->view('templates/public_header', $data);
		$this->load->view('pages/'.$halaman, $data);
		$this->load->view('templates/public_footer', $data);
	}
}
