<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pelanggan extends Admin_Controller {

	public function index()
	{
		$rows = $this->db->select("u.*, COUNT(ps.id) AS jml_pesanan, COALESCE(SUM(CASE WHEN ps.status != 'batal' THEN ps.total END), 0) AS belanja", FALSE)
			->from('user u')->join('pesanan ps', 'ps.user_id = u.id', 'left')
			->where('u.role', 'pelanggan')->group_by('u.id')->order_by('belanja', 'DESC')->get()->result_array();
		$this->render('pelanggan', array('judul' => 'Pelanggan', 'rows' => $rows));
	}
}
