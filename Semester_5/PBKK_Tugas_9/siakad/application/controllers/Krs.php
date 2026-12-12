<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Krs extends MY_Controller {

	protected $peran = 'mahasiswa';

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('krs_model', 'kelas_model'));
	}

	public function index()
	{
		$krs = $this->krs_model->milik($this->user['ref_id'], $this->periode());
		$diambil_kelas = array_column($krs, 'kelas_id');
		$this->render('krs/index', array(
			'judul'    => 'KRS',
			'krs'      => $krs,
			'sks'      => array_sum(array_column($krs, 'sks')),
			'maks'     => $this->config->item('maks_sks'),
			// Kelas lain tetap ditampilkan; aturan KRS diperiksa server saat tombol Ambil ditekan.
			'tersedia' => array_filter($this->kelas_model->semua($this->periode()), function ($k) use ($diambil_kelas) {
				return ! in_array($k['id'], $diambil_kelas);
			}),
		));
	}

	public function ambil($kelas_id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Ambil.', 405);
		$alasan = $this->krs_model->ambil($this->user['ref_id'], (int) $kelas_id, $this->periode(), $this->config->item('maks_sks'));
		$this->session->set_flashdata($alasan ? 'gagal' : 'sukses', $alasan ?: 'Kelas berhasil ditambahkan ke KRS.');
		redirect('krs');
	}

	public function batal($krs_id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Batal.', 405);
		$alasan = $this->krs_model->batal($this->user['ref_id'], (int) $krs_id, $this->periode());
		$this->session->set_flashdata($alasan ? 'gagal' : 'sukses', $alasan ?: 'Kelas dihapus dari KRS.');
		redirect('krs');
	}
}
