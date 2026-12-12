<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// CRUD data master. Tiap entitas cukup dideskripsikan di _entitas().
class Master extends MY_Controller {

	protected $peran = 'admin';
	private $e;
	private $edit_id;

	private function _entitas($nama)
	{
		$prodi = $this->config->item('prodi');
		$daftar = array(
			'mahasiswa' => array(
				'tabel' => 'mahasiswa', 'judul' => 'Mahasiswa', 'kunci' => 'nim', 'akun' => 'mahasiswa',
				'fields' => array(
					'nim'      => array('NIM', 'required|numeric|max_length[20]'),
					'nama'     => array('Nama', 'required|max_length[100]'),
					'prodi'    => array('Program studi', 'required|in_list['.implode(',', $prodi).']', $prodi),
					'angkatan' => array('Angkatan', 'required|integer|greater_than[1999]|less_than[2100]'),
				),
				'cek_hapus' => array('krs', 'mahasiswa_id', 'Mahasiswa ini sudah memiliki %d baris KRS sehingga tidak bisa dihapus.'),
			),
			'dosen' => array(
				'tabel' => 'dosen', 'judul' => 'Dosen', 'kunci' => 'nidn', 'akun' => 'dosen',
				'fields' => array(
					'nidn'  => array('NIDN', 'required|numeric|exact_length[10]'),
					'nama'  => array('Nama', 'required|max_length[100]'),
					'email' => array('Email', 'valid_email|max_length[100]'),
				),
				'cek_hapus' => array('kelas', 'dosen_id', 'Dosen ini masih mengampu %d kelas sehingga tidak bisa dihapus.'),
			),
			'matakuliah' => array(
				'tabel' => 'mata_kuliah', 'judul' => 'Mata Kuliah', 'kunci' => 'kode', 'akun' => NULL,
				'fields' => array(
					'kode'     => array('Kode', 'required|alpha_numeric|max_length[10]'),
					'nama'     => array('Nama', 'required|max_length[100]'),
					'sks'      => array('SKS', 'required|integer|greater_than[0]|less_than[7]'),
					'semester' => array('Semester', 'required|integer|greater_than[0]|less_than[9]'),
				),
				'cek_hapus' => array('kelas', 'mk_id', 'Mata kuliah ini sudah dipakai di %d kelas sehingga tidak bisa dihapus.'),
			),
		);
		isset($daftar[$nama]) OR show_404();
		$this->e = $daftar[$nama] + array('slug' => $nama);
		return $this->e;
	}

	public function index($nama)
	{
		$e = $this->_entitas($nama);
		$this->render('master/index', array(
			'judul' => 'Data '.$e['judul'],
			'e'     => $e,
			'rows'  => $this->db->order_by($e['kunci'])->get($e['tabel'])->result_array(),
		));
	}

	public function form($nama, $id = NULL)
	{
		$e = $this->_entitas($nama);
		$row = NULL;
		if ($id)
		{
			$row = $this->db->get_where($e['tabel'], array('id' => $id))->row_array() OR show_404();
		}
		$this->edit_id = $id;

		foreach ($e['fields'] as $f => $d)
		{
			$this->form_validation->set_rules($f, $d[0], 'trim|'.$d[1].($f === $e['kunci'] ? '|callback_unik' : ''));
		}

		if ($this->form_validation->run())
		{
			$data = array();
			foreach ($e['fields'] as $f => $d) $data[$f] = $this->input->post($f) === '' ? NULL : $this->input->post($f);

			$this->db->trans_start();
			if ($row)
			{
				$this->db->update($e['tabel'], $data, array('id' => $id));
				if ($e['akun'])
				{
					$this->db->update('user', array('username' => $data[$e['kunci']]), array('role' => $e['akun'], 'ref_id' => $id));
				}
			}
			else
			{
				$this->db->insert($e['tabel'], $data);
				if ($e['akun'])
				{
					// Akun baru: username dan password awal = NIM/NIDN.
					$this->db->insert('user', array(
						'username' => $data[$e['kunci']],
						'password' => password_hash($data[$e['kunci']], PASSWORD_DEFAULT),
						'role'     => $e['akun'],
						'ref_id'   => $this->db->insert_id(),
					));
				}
			}
			$this->db->trans_complete();
			$this->session->set_flashdata('sukses', $e['judul'].' '.$data['nama'].' tersimpan.');
			redirect($nama);
		}

		$this->render('master/form', array(
			'judul' => ($row ? 'Ubah ' : 'Tambah ').$e['judul'],
			'e'     => $e,
			'row'   => $row,
		));
	}

	public function hapus($nama, $id)
	{
		$e = $this->_entitas($nama);
		if ($this->input->method() !== 'post') show_error('Gunakan tombol Hapus.', 405);
		$row = $this->db->get_where($e['tabel'], array('id' => $id))->row_array() OR show_404();

		list($tabel, $kolom, $pesan) = $e['cek_hapus'];
		$n = $this->db->where($kolom, $id)->count_all_results($tabel);
		if ($n > 0)
		{
			$this->session->set_flashdata('gagal', sprintf($pesan, $n));
			redirect($nama);
		}

		$this->db->trans_start();
		$this->db->delete($e['tabel'], array('id' => $id));
		if ($e['akun']) $this->db->delete('user', array('role' => $e['akun'], 'ref_id' => $id));
		$this->db->trans_complete();
		$this->session->set_flashdata('sukses', $e['judul'].' '.$row['nama'].' dihapus.');
		redirect($nama);
	}

	public function unik($nilai)
	{
		$this->db->where($this->e['kunci'], $nilai);
		if ($this->edit_id) $this->db->where('id !=', $this->edit_id);
		if ($this->db->count_all_results($this->e['tabel']) > 0)
		{
			$this->form_validation->set_message('unik', '{field} '.$nilai.' sudah terdaftar.');
			return FALSE;
		}
		// Username akun juga harus unik (mis. NIM tidak boleh sama dengan NIDN).
		if ($this->e['akun'])
		{
			$this->db->where('username', $nilai);
			if ($this->edit_id) $this->db->where('NOT (role = '.$this->db->escape($this->e['akun']).' AND ref_id = '.(int) $this->edit_id.')', NULL, FALSE);
			if ($this->db->count_all_results('user') > 0)
			{
				$this->form_validation->set_message('unik', '{field} '.$nilai.' sudah dipakai sebagai username akun lain.');
				return FALSE;
			}
		}
		return TRUE;
	}
}
