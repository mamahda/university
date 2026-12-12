<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kelas extends MY_Controller {

	protected $peran = 'admin';

	public function __construct()
	{
		parent::__construct();
		$this->load->model('kelas_model');
	}

	public function index()
	{
		$periode = $this->input->get('periode') ?: $this->periode();
		$this->render('kelas/index', array(
			'judul'   => 'Kelas & Jadwal',
			'periode' => $periode,
			'daftar_periode' => array_unique(array_merge(array($this->periode()), $this->kelas_model->periode_list())),
			'rows'    => $this->kelas_model->semua($periode),
		));
	}

	public function tambah()
	{
		$this->_form(NULL);
	}

	public function ubah($id)
	{
		$k = $this->kelas_model->get($id) OR show_404();
		$this->_form($k);
	}

	public function hapus($id)
	{
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Hapus.', 405);
		$k = $this->kelas_model->get($id) OR show_404();
		if ($k['terisi'] > 0)
		{
			$this->session->set_flashdata('gagal', 'Kelas '.$k['mk_nama'].' '.$k['nama_kelas'].' sudah punya '.$k['terisi'].' peserta sehingga tidak bisa dihapus.');
		}
		else
		{
			$this->db->delete('kelas', array('id' => $id));
			$this->session->set_flashdata('sukses', 'Kelas '.$k['mk_nama'].' '.$k['nama_kelas'].' dihapus.');
		}
		redirect('kelas?periode='.urlencode($k['periode']));
	}

	private function _form($k)
	{
		$hari = $this->config->item('hari');
		$fv = $this->form_validation;
		$fv->set_rules('mk_id', 'Mata kuliah', 'required|integer');
		$fv->set_rules('dosen_id', 'Dosen', 'required|integer');
		$fv->set_rules('periode', 'Periode', 'required|trim|max_length[20]');
		$fv->set_rules('nama_kelas', 'Nama kelas', 'required|trim|alpha|max_length[2]');
		$fv->set_rules('hari', 'Hari', 'required|in_list['.implode(',', $hari).']');
		$fv->set_rules('jam_mulai', 'Jam mulai', 'required|regex_match[/^\d{2}:\d{2}$/]');
		$fv->set_rules('jam_selesai', 'Jam selesai', 'required|regex_match[/^\d{2}:\d{2}$/]');
		$fv->set_rules('ruang', 'Ruang', 'required|trim|max_length[20]');
		$fv->set_rules('kuota', 'Kuota', 'required|integer|greater_than[0]|less_than[201]');

		$error = NULL;
		if ($fv->run())
		{
			$d = array();
			foreach (array('mk_id', 'dosen_id', 'periode', 'nama_kelas', 'hari', 'jam_mulai', 'jam_selesai', 'ruang', 'kuota') as $f)
			{
				$d[$f] = $this->input->post($f);
			}
			$d['nama_kelas'] = strtoupper($d['nama_kelas']);
			$kembar = $this->db->where(array('mk_id' => $d['mk_id'], 'periode' => $d['periode'], 'nama_kelas' => $d['nama_kelas']))
				->where('id !=', $k ? $k['id'] : 0)->count_all_results('kelas');

			if ($d['jam_selesai'] <= $d['jam_mulai']) $error = 'Jam selesai harus setelah jam mulai.';
			elseif ($k && $k['terisi'] > $d['kuota']) $error = 'Kuota tidak boleh lebih kecil dari jumlah peserta ('.$k['terisi'].').';
			elseif ($kembar) $error = 'Kelas '.$d['nama_kelas'].' untuk mata kuliah ini sudah ada di periode tersebut.';
			else $error = $this->kelas_model->bentrok($d, $k ? $k['id'] : NULL);

			if ( ! $error)
			{
				if ($k) $this->db->update('kelas', $d, array('id' => $k['id']));
				else $this->db->insert('kelas', $d);
				$this->session->set_flashdata('sukses', 'Kelas tersimpan.');
				redirect('kelas?periode='.urlencode($d['periode']));
			}
		}

		$this->render('kelas/form', array(
			'judul' => $k ? 'Ubah Kelas' : 'Tambah Kelas',
			'k'     => $k,
			'error' => $error,
			'hari'  => $hari,
			'mk'    => $this->db->order_by('kode')->get('mata_kuliah')->result_array(),
			'dosen' => $this->db->order_by('nama')->get('dosen')->result_array(),
		));
	}
}
