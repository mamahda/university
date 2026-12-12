<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Keranjang di sesi hanya berisi [produk_id => jumlah]; harga dan stok selalu dibaca ulang dari DB.
class Keranjang_model extends CI_Model {

	public function isi()
	{
		return (array) $this->session->userdata('keranjang');
	}

	private function simpan($k)
	{
		$this->session->set_userdata('keranjang', $k);
	}

	public function jumlah()
	{
		return array_sum($this->isi());
	}

	// Mengembalikan pesan galat atau NULL.
	public function set($id, $qty, $tambah = FALSE)
	{
		$p = $this->db->get_where('produk', array('id' => $id, 'aktif' => 1))->row_array();
		if ( ! $p) return 'Produk tidak tersedia.';
		$k = $this->isi();
		$qty = (int) $qty + ($tambah && isset($k[$id]) ? $k[$id] : 0);
		if ($qty < 1) return 'Jumlah minimal 1.';
		if ($qty > $p['stok']) return 'Stok '.$p['nama'].' hanya tersisa '.$p['stok'].'.';
		$k[$id] = $qty;
		$this->simpan($k);
		return NULL;
	}

	public function hapus($id)
	{
		$k = $this->isi();
		unset($k[$id]);
		$this->simpan($k);
	}

	public function kosongkan()
	{
		$this->session->unset_userdata('keranjang');
	}

	public function ringkasan()
	{
		$k = $this->isi();
		$items = array();
		$subtotal = 0;
		if ($k)
		{
			$rows = $this->db->select('p.*, kt.ikon')->from('produk p')->join('kategori kt', 'kt.id = p.kategori_id')
				->where_in('p.id', array_keys($k))->where('p.aktif', 1)->get()->result_array();
			foreach ($rows as $p)
			{
				$p['qty'] = $k[$p['id']];
				$p['total'] = $p['qty'] * $p['harga'];
				$subtotal += $p['total'];
				$items[] = $p;
			}
		}
		$ongkir = ( ! $items || $subtotal >= $this->config->item('gratis_min')) ? 0 : $this->config->item('ongkir');
		return array('items' => $items, 'subtotal' => $subtotal, 'ongkir' => $ongkir, 'total' => $subtotal + $ongkir);
	}
}
