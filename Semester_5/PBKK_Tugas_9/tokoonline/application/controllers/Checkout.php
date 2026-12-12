<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Checkout extends MY_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->wajib_login('pelanggan');
		$this->load->model('pesanan_model');
	}

	public function index()
	{
		$r = $this->keranjang_model->ringkasan();
		if ( ! $r['items']) redirect('keranjang');

		$metode = $this->config->item('metode');
		$this->form_validation->set_rules('nama_penerima', 'Nama penerima', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('telepon', 'Telepon', 'required|trim|regex_match[/^[0-9+ -]{8,20}$/]');
		$this->form_validation->set_rules('alamat', 'Alamat', 'required|trim|min_length[10]|max_length[255]');
		$this->form_validation->set_rules('metode', 'Metode pembayaran', 'required|in_list['.implode(',', array_keys($metode)).']');

		if ($this->form_validation->run())
		{
			list($id, $err) = $this->pesanan_model->buat($this->user['id'], array(
				'nama_penerima' => $this->input->post('nama_penerima'),
				'telepon'       => $this->input->post('telepon'),
				'alamat'        => $this->input->post('alamat'),
				'metode'        => $this->input->post('metode'),
			), $r);
			if ($err)
			{
				$this->session->set_flashdata('gagal', $err);
				redirect('keranjang');
			}
			$this->keranjang_model->kosongkan();
			$this->session->set_flashdata('sukses', 'Pesanan berhasil dibuat.');
			redirect('pesanan/detail/'.$id);
		}

		$this->render('checkout', array(
			'judul'  => 'Checkout',
			'r'      => $r,
			'metode' => $metode,
			'profil' => $this->db->get_where('user', array('id' => $this->user['id']))->row_array(),
		));
	}
}
