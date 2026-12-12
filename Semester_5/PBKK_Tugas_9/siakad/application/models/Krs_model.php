<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Krs_model extends CI_Model {

	// Baris KRS milik mahasiswa (opsional satu periode) beserta kelas dan mata kuliahnya.
	public function milik($mhs_id, $periode = NULL)
	{
		$this->db->select('krs.*, k.periode, k.nama_kelas, k.hari, k.jam_mulai, k.jam_selesai, k.ruang, k.mk_id, mk.kode, mk.nama AS mk_nama, mk.sks, d.nama AS dosen_nama')
			->from('krs')
			->join('kelas k', 'k.id = krs.kelas_id')
			->join('mata_kuliah mk', 'mk.id = k.mk_id')
			->join('dosen d', 'd.id = k.dosen_id')
			->where('krs.mahasiswa_id', $mhs_id);
		if ($periode) $this->db->where('k.periode', $periode);
		return $this->db->order_by('k.periode, FIELD(k.hari, "Senin","Selasa","Rabu","Kamis","Jumat"), k.jam_mulai', '', FALSE)->get()->result_array();
	}

	// Mengembalikan NULL bila berhasil, atau alasan penolakan.
	public function ambil($mhs_id, $kelas_id, $periode, $maks_sks)
	{
		$this->db->trans_begin();
		// Kunci baris kelas agar dua mahasiswa tidak sama-sama mengambil kursi terakhir.
		$k = $this->db->query('SELECT k.*, mk.nama AS mk_nama, mk.sks FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mk_id WHERE k.id = ? FOR UPDATE', array($kelas_id))->row_array();
		$alasan = $this->_cek($mhs_id, $k, $periode, $maks_sks);
		if ($alasan)
		{
			$this->db->trans_rollback();
			return $alasan;
		}
		$this->db->insert('krs', array('mahasiswa_id' => $mhs_id, 'kelas_id' => $kelas_id));
		$this->db->trans_commit();
		return NULL;
	}

	private function _cek($mhs_id, $k, $periode, $maks_sks)
	{
		if ( ! $k) return 'Kelas tidak ditemukan.';
		if ($k['periode'] !== $periode) return 'Kelas '.$k['mk_nama'].' bukan kelas periode aktif ('.$periode.').';

		$krs = $this->milik($mhs_id, $periode);
		$sks = 0;
		foreach ($krs as $r)
		{
			if ($r['kelas_id'] == $k['id']) return 'Kelas ini sudah ada di KRS Anda.';
			if ($r['mk_id'] == $k['mk_id']) return 'Mata kuliah '.$k['mk_nama'].' sudah diambil di kelas '.$r['nama_kelas'].'.';
			if ($r['hari'] === $k['hari'] && $r['jam_mulai'] < $k['jam_selesai'] && $k['jam_mulai'] < $r['jam_selesai'])
			{
				return 'Jadwal bentrok dengan '.$r['mk_nama'].' '.$r['nama_kelas'].' ('.$r['hari'].' '.jam($r['jam_mulai']).'-'.jam($r['jam_selesai']).').';
			}
			$sks += $r['sks'];
		}

		$terisi = $this->db->where('kelas_id', $k['id'])->count_all_results('krs');
		if ($terisi >= $k['kuota']) return 'Kuota kelas '.$k['mk_nama'].' '.$k['nama_kelas'].' sudah penuh ('.$terisi.'/'.$k['kuota'].').';
		if ($sks + $k['sks'] > $maks_sks) return 'Total SKS akan menjadi '.($sks + $k['sks']).', melebihi batas '.$maks_sks.' SKS.';
		return NULL;
	}

	public function batal($mhs_id, $krs_id, $periode)
	{
		$r = $this->db->select('krs.*, k.periode')->from('krs')->join('kelas k', 'k.id = krs.kelas_id')
			->where(array('krs.id' => $krs_id, 'krs.mahasiswa_id' => $mhs_id))->get()->row_array();
		if ( ! $r) return 'Baris KRS tidak ditemukan.';
		if ($r['periode'] !== $periode) return 'Hanya KRS periode aktif yang bisa dibatalkan.';
		if ($r['huruf'] !== NULL) return 'Mata kuliah yang sudah dinilai tidak bisa dibatalkan.';
		$this->db->delete('krs', array('id' => $krs_id));
		return NULL;
	}

	public function peserta($kelas_id)
	{
		return $this->db->select('krs.*, m.nim, m.nama')->from('krs')->join('mahasiswa m', 'm.id = krs.mahasiswa_id')
			->where('krs.kelas_id', $kelas_id)->order_by('m.nim')->get()->result_array();
	}
}
