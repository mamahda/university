<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Jadwal mingguan: mahasiswa dari KRS-nya, dosen dari kelas yang diampu.
class Jadwal extends MY_Controller {

	protected $peran = array('mahasiswa', 'dosen');

	public function index()
	{
		if ($this->user['role'] === 'mahasiswa')
		{
			$this->load->model('krs_model');
			$rows = $this->krs_model->milik($this->user['ref_id'], $this->periode());
		}
		else
		{
			$this->load->model('kelas_model');
			$rows = $this->kelas_model->semua($this->periode(), $this->user['ref_id']);
		}

		$per_hari = array_fill_keys($this->config->item('hari'), array());
		foreach ($rows as $r) $per_hari[$r['hari']][] = $r;

		$this->render('jadwal/index', array(
			'judul'    => $this->user['role'] === 'dosen' ? 'Jadwal Mengajar' : 'Jadwal Kuliah',
			'per_hari' => $per_hari,
		));
	}
}
