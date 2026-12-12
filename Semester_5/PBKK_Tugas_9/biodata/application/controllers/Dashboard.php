<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller {

	public function index()
	{
		$this->load->model('mahasiswa_model');
		$this->render('dashboard/index', array(
			'judul'        => 'Dashboard',
			'total'        => $this->mahasiswa_model->count_all(),
			'jml_jurusan'  => $this->mahasiswa_model->count_jurusan(),
			'per_jurusan'  => $this->mahasiswa_model->per_jurusan(),
			'terbaru'      => $this->mahasiswa_model->terbaru(5),
			'dengan_foto'  => $this->mahasiswa_model->count_foto(),
		));
	}
}
