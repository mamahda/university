<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller {

	public function index()
	{
		$this->load->model(array('kelas_model', 'krs_model'));
		$periode = $this->periode();
		$data = array('judul' => 'Dashboard', 'periode' => $periode);

		if ($this->user['role'] === 'admin')
		{
			$kelas = $this->kelas_model->semua($periode);
			usort($kelas, function ($a, $b) { return $b['terisi'] / $b['kuota'] <=> $a['terisi'] / $a['kuota']; });
			$data += array(
				'total_mhs'  => $this->db->count_all('mahasiswa'),
				'per_prodi'  => $this->db->select('prodi, COUNT(*) AS n')->group_by('prodi')->order_by('n', 'DESC')->get('mahasiswa')->result_array(),
				'total_dosen'=> $this->db->count_all('dosen'),
				'total_mk'   => $this->db->count_all('mata_kuliah'),
				'jml_kelas'  => count($kelas),
				'terpadat'   => array_slice($kelas, 0, 5),
			);
		}
		elseif ($this->user['role'] === 'mahasiswa')
		{
			$krs = $this->krs_model->milik($this->user['ref_id'], $periode);
			$data += array(
				'krs' => $krs,
				'sks' => array_sum(array_column($krs, 'sks')),
				'ipk' => hitung_ip($this->krs_model->milik($this->user['ref_id'])),
			);
		}
		else
		{
			$kelas = $this->kelas_model->semua($periode, $this->user['ref_id']);
			$data += array(
				'kelas'   => $kelas,
				'peserta' => array_sum(array_column($kelas, 'terisi')),
				'belum'   => $this->db->from('krs')->join('kelas k', 'k.id = krs.kelas_id')
					->where(array('k.dosen_id' => $this->user['ref_id'], 'k.periode' => $periode))->where('krs.huruf IS NULL')->count_all_results(),
			);
		}
		$this->render('dashboard/'.$this->user['role'], $data);
	}
}
