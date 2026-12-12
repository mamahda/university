<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelas_model extends CI_Model {

	// Kelas lengkap dengan mata kuliah, dosen, dan jumlah peserta.
	private function _dasar()
	{
		return $this->db->select('k.*, mk.kode, mk.nama AS mk_nama, mk.sks, d.nama AS dosen_nama, (SELECT COUNT(*) FROM krs WHERE krs.kelas_id = k.id) AS terisi', FALSE)
			->from('kelas k')
			->join('mata_kuliah mk', 'mk.id = k.mk_id')
			->join('dosen d', 'd.id = k.dosen_id');
	}

	public function semua($periode = NULL, $dosen_id = NULL)
	{
		$this->_dasar();
		if ($periode) $this->db->where('k.periode', $periode);
		if ($dosen_id) $this->db->where('k.dosen_id', $dosen_id);
		return $this->db->order_by('FIELD(k.hari, "Senin","Selasa","Rabu","Kamis","Jumat"), k.jam_mulai', '', FALSE)->get()->result_array();
	}

	public function get($id)
	{
		return $this->_dasar()->where('k.id', $id)->get()->row_array();
	}

	public function periode_list()
	{
		return array_column($this->db->distinct()->select('periode')->order_by('periode', 'DESC')->get('kelas')->result_array(), 'periode');
	}

	// Dosen atau ruang yang sama tidak boleh punya dua kelas yang jamnya beririsan.
	// Irisan: mulai_lama < selesai_baru DAN mulai_baru < selesai_lama, jadi 10:30 selesai / 10:30 mulai tidak bentrok.
	public function bentrok($d, $kecuali_id = NULL)
	{
		$this->_dasar()
			->where('k.periode', $d['periode'])->where('k.hari', $d['hari'])
			->where('k.jam_mulai <', $d['jam_selesai'])->where('k.jam_selesai >', $d['jam_mulai'])
			->group_start()->where('k.dosen_id', $d['dosen_id'])->or_where('k.ruang', $d['ruang'])->group_end();
		if ($kecuali_id) $this->db->where('k.id !=', $kecuali_id);
		$k = $this->db->get()->row_array();
		if ( ! $k) return NULL;

		$siapa = $k['dosen_id'] == $d['dosen_id'] ? 'Dosen '.$k['dosen_nama'].' sudah mengajar' : 'Ruang '.$k['ruang'].' sudah dipakai';
		return sprintf('Jadwal bentrok: %s %s (kelas %s) pada %s %s-%s.',
			$siapa, $k['mk_nama'], $k['nama_kelas'], $k['hari'], jam($k['jam_mulai']), jam($k['jam_selesai']));
	}
}
