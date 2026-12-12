<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mahasiswa_model extends CI_Model {

	const JURUSAN = array('Teknik Informatika', 'Sistem Informasi', 'Teknologi Informasi', 'Teknik Komputer', 'Sains Data');

	public function get_all()
	{
		return $this->db->order_by('nrp')->get('mahasiswa')->result_array();
	}

	public function get_by_id($id)
	{
		return $this->db->get_where('mahasiswa', array('id' => $id))->row_array();
	}

	public function insert($data)
	{
		return $this->db->insert('mahasiswa', $data);
	}

	public function update($id, $data)
	{
		return $this->db->where('id', $id)->update('mahasiswa', $data);
	}

	public function delete($id)
	{
		return $this->db->delete('mahasiswa', array('id' => $id));
	}

	// NRP dianggap duplikat bila dipakai baris lain (bukan dirinya sendiri saat ubah).
	public function nrp_dipakai($nrp, $kecuali_id = NULL)
	{
		$this->db->where('nrp', $nrp);
		if ($kecuali_id) $this->db->where('id !=', $kecuali_id);
		return $this->db->count_all_results('mahasiswa') > 0;
	}

	public function count_all()
	{
		return $this->db->count_all('mahasiswa');
	}

	public function count_jurusan()
	{
		return $this->db->select('COUNT(DISTINCT jurusan) AS n')->get('mahasiswa')->row()->n;
	}

	public function count_foto()
	{
		return $this->db->where('foto IS NOT NULL')->count_all_results('mahasiswa');
	}

	public function per_jurusan()
	{
		return $this->db->select('jurusan, COUNT(*) AS jumlah')->group_by('jurusan')
			->order_by('jumlah', 'DESC')->get('mahasiswa')->result_array();
	}

	public function terbaru($n)
	{
		return $this->db->order_by('id', 'DESC')->limit($n)->get('mahasiswa')->result_array();
	}
}
