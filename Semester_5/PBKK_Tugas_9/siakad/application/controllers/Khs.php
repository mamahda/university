<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Khs extends MY_Controller {

	protected $peran = 'mahasiswa';

	public function index()
	{
		$this->load->model('krs_model');
		$rows = $this->krs_model->milik($this->user['ref_id']);

		$per_periode = array();
		foreach ($rows as $r) $per_periode[$r['periode']][] = $r;
		krsort($per_periode);

		$this->render('khs/index', array(
			'judul'       => 'KHS',
			'per_periode' => $per_periode,
			'ipk'         => hitung_ip($rows),
			'mhs'         => $this->db->get_where('mahasiswa', array('id' => $this->user['ref_id']))->row_array(),
		));
	}
}
