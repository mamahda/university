<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa extends MY_Controller {

	private $edit_id = NULL;

	public function __construct()
	{
		parent::__construct();
		$this->load->model('mahasiswa_model');
	}

	public function index()
	{
		$this->render('mahasiswa/index', array(
			'judul' => 'Data Mahasiswa',
			'rows'  => $this->mahasiswa_model->get_all(),
		));
	}

	public function tambah()
	{
		$this->_form(NULL);
	}

	public function ubah($id)
	{
		$m = $this->mahasiswa_model->get_by_id($id) OR show_404();
		$this->_form($m);
	}

	public function hapus($id)
	{
		$this->hanya_admin();
		$m = $this->mahasiswa_model->get_by_id($id) OR show_404();
		$this->mahasiswa_model->delete($id);
		$this->_hapus_foto($m['foto']);
		$this->session->set_flashdata('sukses', 'Data '.$m['nama'].' dihapus.');
		redirect('mahasiswa');
	}

	private function _form($m)
	{
		$this->edit_id = $m ? $m['id'] : NULL;
		$this->form_validation->set_rules('nrp', 'NRP', 'required|trim|numeric|max_length[20]|callback_nrp_unik');
		$this->form_validation->set_rules('nama', 'Nama', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('jurusan', 'Jurusan', 'required|in_list['.implode(',', Mahasiswa_model::JURUSAN).']');
		$this->form_validation->set_rules('email', 'Email', 'trim|valid_email|max_length[100]');

		$upload_error = NULL;
		if ($this->form_validation->run())
		{
			$data = array(
				'nrp'     => $this->input->post('nrp'),
				'nama'    => $this->input->post('nama'),
				'jurusan' => $this->input->post('jurusan'),
				'email'   => $this->input->post('email') ?: NULL,
			);

			$foto = $this->_upload($upload_error);
			if ($upload_error === NULL)
			{
				if ($foto) $data['foto'] = $foto;
				if ($m)
				{
					$this->mahasiswa_model->update($m['id'], $data);
					if ($foto) $this->_hapus_foto($m['foto']);
				}
				else
				{
					$this->mahasiswa_model->insert($data);
				}
				$this->session->set_flashdata('sukses', 'Data '.$data['nama'].' tersimpan.');
				redirect('mahasiswa');
			}
		}

		$this->render('mahasiswa/form', array(
			'judul'        => $m ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa',
			'm'            => $m,
			'jurusan'      => Mahasiswa_model::JURUSAN,
			'upload_error' => $upload_error,
		));
	}

	public function nrp_unik($nrp)
	{
		if ($this->mahasiswa_model->nrp_dipakai($nrp, $this->edit_id))
		{
			$this->form_validation->set_message('nrp_unik', 'NRP sudah terdaftar.');
			return FALSE;
		}
		return TRUE;
	}

	// Mengembalikan nama file baru, NULL bila tidak ada file; $error diisi bila gagal.
	private function _upload(&$error)
	{
		if (empty($_FILES['foto']['name'])) return NULL;

		$this->load->library('upload', array(
			'upload_path'   => FCPATH.'uploads/foto/',
			'allowed_types' => 'jpg|jpeg|png',
			'max_size'      => 2048,   // KB
			'encrypt_name'  => TRUE,
		));
		if ( ! $this->upload->do_upload('foto'))
		{
			$error = $this->upload->display_errors('', '');
			return NULL;
		}
		return $this->upload->data('file_name');
	}

	private function _hapus_foto($nama)
	{
		if ($nama && is_file(FCPATH.'uploads/foto/'.$nama)) unlink(FCPATH.'uploads/foto/'.$nama);
	}
}
