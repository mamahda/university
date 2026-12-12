<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

	public function index()
	{
		if ($this->session->userdata('user')) redirect('dashboard');

		$this->form_validation->set_rules('username', 'Username', 'required|trim');
		$this->form_validation->set_rules('password', 'Password', 'required');

		if ($this->form_validation->run())
		{
			$u = $this->db->get_where('user', array('username' => $this->input->post('username')))->row_array();
			if ($u && password_verify($this->input->post('password'), $u['password']))
			{
				$nama = 'Administrator';
				if ($u['role'] !== 'admin')
				{
					$nama = $this->db->select('nama')->get_where($u['role'], array('id' => $u['ref_id']))->row()->nama;
				}
				$this->session->sess_regenerate(TRUE);
				$this->session->set_userdata('user', array(
					'id' => $u['id'], 'username' => $u['username'], 'role' => $u['role'], 'ref_id' => $u['ref_id'], 'nama' => $nama,
				));
				redirect('dashboard');
			}
			$this->session->set_flashdata('error', 'Username atau password salah.');
			redirect('auth');
		}
		$this->load->view('auth/login');
	}

	public function logout()
	{
		$this->session->sess_destroy();
		redirect('auth');
	}
}
