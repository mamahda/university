<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Nilai extends MY_Controller {

	protected $peran = 'dosen';

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('kelas_model', 'krs_model'));
	}

	public function index()
	{
		$kelas = $this->kelas_model->semua(NULL, $this->user['ref_id']);
		foreach ($kelas as &$k)
		{
			$k['dinilai'] = $this->db->where('kelas_id', $k['id'])->where('huruf IS NOT NULL')->count_all_results('krs');
		}
		$this->render('nilai/index', array('judul' => 'Input Nilai', 'kelas' => $kelas));
	}

	public function kelas($id)
	{
		$k = $this->kelas_model->get($id) OR show_404();
		// Dosen hanya boleh menilai kelasnya sendiri.
		if ($k['dosen_id'] != $this->user['ref_id']) show_error('Anda bukan pengampu kelas ini.', 403, '403 - Akses ditolak');

		$peserta = $this->krs_model->peserta($id);
		$errors = array();

		if ($this->input->method() === 'post')
		{
			$input = (array) $this->input->post('nilai');
			$update = array();
			foreach ($peserta as $p)
			{
				$n = isset($input[$p['id']]) ? $input[$p['id']] : array();
				$isi = array_map('trim', array($n['tugas'] ?? '', $n['uts'] ?? '', $n['uas'] ?? ''));
				$kosong = count(array_filter($isi, 'strlen'));
				if ($kosong === 0)
				{
					$update[$p['id']] = array('tugas' => NULL, 'uts' => NULL, 'uas' => NULL, 'nilai_akhir' => NULL, 'huruf' => NULL);
					continue;
				}
				if ($kosong < 3)
				{
					$errors[$p['id']] = 'Lengkapi ketiga komponen nilai atau kosongkan semuanya.';
					continue;
				}
				foreach ($isi as $v)
				{
					if ( ! is_numeric($v) || $v < 0 || $v > 100)
					{
						$errors[$p['id']] = 'Nilai harus angka 0 sampai 100.';
						continue 2;
					}
				}
				$akhir = nilai_akhir($isi[0], $isi[1], $isi[2]);
				$update[$p['id']] = array('tugas' => $isi[0], 'uts' => $isi[1], 'uas' => $isi[2], 'nilai_akhir' => $akhir, 'huruf' => huruf_mutu($akhir));
			}

			// Atomik: satu baris salah berarti tidak ada yang disimpan.
			if ( ! $errors)
			{
				$this->db->trans_start();
				foreach ($update as $krs_id => $d)
				{
					$this->db->update('krs', $d, array('id' => $krs_id, 'kelas_id' => $id));
				}
				$this->db->trans_complete();
				$this->session->set_flashdata('sukses', 'Nilai '.count($update).' peserta tersimpan.');
				redirect('nilai/kelas/'.$id);
			}
		}

		$this->render('nilai/kelas', array(
			'judul'   => 'Input Nilai '.$k['mk_nama'].' '.$k['nama_kelas'],
			'k'       => $k,
			'peserta' => $peserta,
			'errors'  => $errors,
			'post'    => (array) $this->input->post('nilai'),
		));
	}
}
