<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kategori extends Admin_Controller {

	public function index($id = NULL)
	{
		$edit = NULL;
		if ($id)
		{
			$edit = $this->db->get_where('kategori', array('id' => $id))->row_array() OR show_404();
		}

		$unik = 'is_unique[kategori.nama]';
		if ($edit) $unik = 'callback_nama_unik['.$edit['id'].']';
		$this->form_validation->set_rules('nama', 'Nama kategori', 'required|trim|max_length[50]|'.$unik, array('is_unique' => 'Kategori ini sudah ada.'));
		$this->form_validation->set_rules('ikon', 'Ikon', 'required|trim|regex_match[/^fa-[a-z0-9-]+$/]');

		if ($this->form_validation->run())
		{
			$d = array('nama' => $this->input->post('nama'), 'ikon' => $this->input->post('ikon'), 'slug' => url_title($this->input->post('nama'), '-', TRUE));
			if ($edit) $this->db->update('kategori', $d, array('id' => $edit['id']));
			else $this->db->insert('kategori', $d);
			$this->session->set_flashdata('sukses', 'Kategori '.$d['nama'].' tersimpan.');
			redirect('admin/kategori');
		}

		$this->render('kategori', array(
			'judul' => 'Kategori',
			'edit'  => $edit,
			'rows'  => $this->db->select('k.*, (SELECT COUNT(*) FROM produk p WHERE p.kategori_id = k.id) AS jml', FALSE)->order_by('nama')->get('kategori k')->result_array(),
		));
	}

	public function nama_unik($nama, $id)
	{
		$ada = $this->db->where(array('nama' => $nama, 'id !=' => $id))->count_all_results('kategori');
		$this->form_validation->set_message('nama_unik', 'Kategori ini sudah ada.');
		return $ada == 0;
	}

	public function hapus($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Hapus.', 405);
		$n = $this->db->where('kategori_id', $id)->count_all_results('produk');
		if ($n) $this->session->set_flashdata('gagal', 'Kategori masih berisi '.$n.' produk sehingga tidak bisa dihapus.');
		else
		{
			$this->db->delete('kategori', array('id' => $id));
			$this->session->set_flashdata('sukses', 'Kategori dihapus.');
		}
		redirect('admin/kategori');
	}
}
