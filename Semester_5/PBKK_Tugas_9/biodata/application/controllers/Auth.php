<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

	public function index()
	{
		if ($this->session->userdata('user'))
		{
			redirect('dashboard');
		}

		$this->form_validation->set_rules('username', 'Username', 'required|trim');
		$this->form_validation->set_rules('password', 'Password', 'required');

		if ($this->form_validation->run())
		{
			$row = $this->db->get_where('users', array('username' => $this->input->post('username')))->row_array();
			// Pesan sama untuk username atau password keliru agar tidak membocorkan akun.
			if ($row && password_verify($this->input->post('password'), $row['password']))
			{
				$this->session->sess_regenerate(TRUE);
				$this->session->set_userdata('user', array(
					'id' => $row['id'], 'username' => $row['username'], 'nama' => $row['nama'], 'role' => $row['role'],
				));
				redirect('dashboard');
			}
			$this->session->set_flashdata('error', 'Username atau password salah.');
			redirect('auth');
		}

		$data = array('judul' => 'Masuk', 'p' => $this->config->item('profil'));
		$this->load->view('templates/public_header', $data);
		$this->load->view('auth/login', $data);
		$this->load->view('templates/public_footer', $data);
	}

	public function logout()
	{
		$this->session->sess_destroy();
		redirect('auth');
	}
}
