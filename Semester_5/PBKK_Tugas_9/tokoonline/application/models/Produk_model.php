<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Produk_model extends CI_Model {

	private function _dasar()
	{
		return $this->db->select('p.*, k.nama AS kategori, k.slug, k.ikon')->from('produk p')->join('kategori k', 'k.id = p.kategori_id');
	}

	public function katalog($q = NULL, $slug = NULL)
	{
		$this->_dasar()->where('p.aktif', 1);
		if ($q) $this->db->group_start()->like('p.nama', $q)->or_like('p.deskripsi', $q)->group_end();
		if ($slug) $this->db->where('k.slug', $slug);
		return $this->db->order_by('p.stok = 0, p.nama', '', FALSE)->get()->result_array();
	}

	public function semua()
	{
		return $this->_dasar()->select('(SELECT COUNT(*) FROM pesanan_item i WHERE i.produk_id = p.id) AS dipesan', FALSE)
			->order_by('p.aktif DESC, p.nama', '', FALSE)->get()->result_array();
	}

	public function get($id, $hanya_aktif = TRUE)
	{
		$this->_dasar()->where('p.id', $id);
		if ($hanya_aktif) $this->db->where('p.aktif', 1);
		return $this->db->get()->row_array();
	}

	public function serupa($p, $n = 4)
	{
		return $this->_dasar()->where(array('p.kategori_id' => $p['kategori_id'], 'p.aktif' => 1, 'p.id !=' => $p['id']))
			->limit($n)->get()->result_array();
	}

	public function stok_menipis($batas)
	{
		return $this->_dasar()->where(array('p.aktif' => 1, 'p.stok <=' => $batas))->order_by('p.stok')->get()->result_array();
	}

	public function terlaris($n)
	{
		return $this->db->select('i.produk_id, i.nama, SUM(i.qty) AS terjual, SUM(i.qty * i.harga) AS omzet')
			->from('pesanan_item i')->join('pesanan ps', 'ps.id = i.pesanan_id')
			->where('ps.status !=', 'batal')->group_by('i.produk_id, i.nama')->order_by('terjual', 'DESC')->limit($n)->get()->result_array();
	}
}
