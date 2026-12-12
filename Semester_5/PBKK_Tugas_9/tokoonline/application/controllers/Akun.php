<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Akun extends MY_Controller {

	public function masuk()
	{
		if ($this->user) redirect($this->user['role'] === 'admin' ? 'admin' : 'katalog');

		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email');
		$this->form_validation->set_rules('password', 'Password', 'required');
		if ($this->form_validation->run())
		{
			$u = $this->db->get_where('user', array('email' => $this->input->post('email')))->row_array();
			if ($u && password_verify($this->input->post('password'), $u['password']))
			{
				$this->_login($u);
			}
			$this->session->set_flashdata('gagal', 'Email atau password salah.');
			redirect('masuk');
		}
		$this->render('masuk', array('judul' => 'Masuk'));
	}

	public function daftar()
	{
		if ($this->user) redirect('katalog');

		$this->form_validation->set_rules('nama', 'Nama', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('email', 'Email', 'required|trim|valid_email|max_length[100]|is_unique[user.email]',
			array('is_unique' => 'Email ini sudah terdaftar.'));
		$this->form_validation->set_rules('telepon', 'Telepon', 'required|trim|regex_match[/^[0-9+ -]{8,20}$/]');
		$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
		$this->form_validation->set_rules('password2', 'Ulangi password', 'required|matches[password]');
		if ($this->form_validation->run())
		{
			$u = array(
				'nama'     => $this->input->post('nama'),
				'email'    => $this->input->post('email'),
				'telepon'  => $this->input->post('telepon'),
				'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
				'role'     => 'pelanggan',
			);
			$this->db->insert('user', $u);
			$u['id'] = $this->db->insert_id();
			$this->session->set_flashdata('sukses', 'Akun berhasil dibuat. Selamat berbelanja!');
			$this->_login($u);
		}
		$this->render('daftar', array('judul' => 'Daftar'));
	}

	public function keluar()
	{
		$this->session->unset_userdata(array('user', 'kembali'));
		$this->session->sess_regenerate(TRUE);
		redirect('katalog');
	}

	private function _login($u)
	{
		$this->session->sess_regenerate(TRUE);
		$this->session->set_userdata('user', array('id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']));
		$kembali = $this->session->userdata('kembali');
		$this->session->unset_userdata('kembali');
		redirect($u['role'] === 'admin' ? 'admin' : ($kembali ?: 'katalog'));
	}
}
