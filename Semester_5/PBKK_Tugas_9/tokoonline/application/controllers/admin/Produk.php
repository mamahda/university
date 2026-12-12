<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Produk extends Admin_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('produk_model');
	}

	public function index()
	{
		$this->render('produk', array('judul' => 'Produk', 'rows' => $this->produk_model->semua()));
	}

	public function tambah()
	{
		$this->_form(NULL);
	}

	public function ubah($id)
	{
		$p = $this->produk_model->get($id, FALSE) OR show_404();
		$this->_form($p);
	}

	private function _form($p)
	{
		$fv = $this->form_validation;
		$fv->set_rules('nama', 'Nama produk', 'required|trim|max_length[100]');
		$fv->set_rules('kategori_id', 'Kategori', 'required|integer');
		$fv->set_rules('harga', 'Harga', 'required|integer|greater_than[0]');
		$fv->set_rules('stok', 'Stok', 'required|integer|greater_than_equal_to[0]');
		$fv->set_rules('deskripsi', 'Deskripsi', 'trim|max_length[1000]');

		$upload_error = NULL;
		if ($fv->run())
		{
			$d = array(
				'nama'        => $this->input->post('nama'),
				'kategori_id' => $this->input->post('kategori_id'),
				'harga'       => $this->input->post('harga'),
				'stok'        => $this->input->post('stok'),
				'deskripsi'   => $this->input->post('deskripsi'),
				'aktif'       => $this->input->post('aktif') ? 1 : 0,
			);
			$foto = $this->_upload($upload_error);
			if ($upload_error === NULL)
			{
				if ($foto) $d['foto'] = $foto;
				if ($p)
				{
					$this->db->update('produk', $d, array('id' => $p['id']));
					if ($foto) $this->_hapus_foto($p['foto']);
				}
				else $this->db->insert('produk', $d);
				$this->session->set_flashdata('sukses', 'Produk '.$d['nama'].' tersimpan.');
				redirect('admin/produk');
			}
		}

		$this->render('produk_form', array(
			'judul'        => $p ? 'Ubah Produk' : 'Tambah Produk',
			'p'            => $p,
			'upload_error' => $upload_error,
			'kategori'     => $this->db->order_by('nama')->get('kategori')->result_array(),
		));
	}

	// Produk yang pernah dipesan hanya disembunyikan agar riwayat pesanan tetap utuh.
	public function hapus($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Hapus.', 405);
		$p = $this->produk_model->get($id, FALSE) OR show_404();
		if ($this->db->where('produk_id', $id)->count_all_results('pesanan_item'))
		{
			$this->db->update('produk', array('aktif' => 0), array('id' => $id));
			$this->session->set_flashdata('gagal', $p['nama'].' sudah pernah dipesan sehingga tidak bisa dihapus. Produk disembunyikan dari katalog.');
		}
		else
		{
			$this->db->delete('produk', array('id' => $id));
			$this->_hapus_foto($p['foto']);
			$this->session->set_flashdata('sukses', $p['nama'].' dihapus.');
		}
		redirect('admin/produk');
	}

	public function tampil($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol.', 405);
		$this->db->set('aktif', '1 - aktif', FALSE)->where('id', $id)->update('produk');
		redirect('admin/produk');
	}

	private function _upload(&$error)
	{
		if (empty($_FILES['foto']['name'])) return NULL;
		$this->load->library('upload', array(
			'upload_path'   => FCPATH.'uploads/produk/',
			'allowed_types' => 'jpg|jpeg|png',
			'max_size'      => 2048,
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
		if ($nama && is_file(FCPATH.'uploads/produk/'.$nama)) unlink(FCPATH.'uploads/produk/'.$nama);
	}
}
