<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Welcome extends CI_Controller {

	public function index()
	{
		$data = array('judul' => 'Welcome', 'p' => $this->config->item('profil'));
		$this->load->view('templates/public_header', $data);
		$this->load->view('pages/welcome', $data);
		$this->load->view('templates/public_footer', $data);
	}
}
