<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pesanan_model extends CI_Model {

	// Checkout dalam satu transaksi. Mengembalikan [id, NULL] atau [NULL, pesan galat].
	public function buat($user_id, $penerima, $ringkasan)
	{
		if ( ! $ringkasan['items']) return array(NULL, 'Keranjang kosong.');

		$this->db->trans_begin();
		$this->db->insert('pesanan', $penerima + array(
			'kode'     => 'LK'.date('ymd').strtoupper(bin2hex(random_bytes(3))),
			'user_id'  => $user_id,
			'subtotal' => $ringkasan['subtotal'],
			'ongkir'   => $ringkasan['ongkir'],
			'total'    => $ringkasan['total'],
			'status'   => 'baru',
		));
		$id = $this->db->insert_id();

		foreach ($ringkasan['items'] as $it)
		{
			// Satu perintah atomik: stok tidak bisa negatif walau dua pelanggan checkout bersamaan.
			$this->db->query('UPDATE produk SET stok = stok - ? WHERE id = ? AND aktif = 1 AND stok >= ?', array($it['qty'], $it['id'], $it['qty']));
			if ($this->db->affected_rows() !== 1)
			{
				$this->db->trans_rollback();
				return array(NULL, 'Stok '.$it['nama'].' tidak lagi mencukupi. Periksa kembali keranjang Anda.');
			}
			// Nama dan harga disalin agar riwayat tidak berubah saat produk diubah.
			$this->db->insert('pesanan_item', array(
				'pesanan_id' => $id, 'produk_id' => $it['id'], 'nama' => $it['nama'], 'harga' => $it['harga'], 'qty' => $it['qty'],
			));
		}

		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			return array(NULL, 'Gagal menyimpan pesanan, silakan coba lagi.');
		}
		$this->db->trans_commit();
		return array($id, NULL);
	}

	public function get($id)
	{
		$p = $this->db->select('ps.*, u.nama AS pelanggan, u.email')->from('pesanan ps')->join('user u', 'u.id = ps.user_id')
			->where('ps.id', $id)->get()->row_array();
		if ($p) $p['items'] = $this->db->get_where('pesanan_item', array('pesanan_id' => $id))->result_array();
		return $p;
	}

	public function daftar($user_id = NULL, $status = NULL)
	{
		$this->db->select('ps.*, u.nama AS pelanggan, (SELECT SUM(qty) FROM pesanan_item WHERE pesanan_id = ps.id) AS jml_barang', FALSE)
			->from('pesanan ps')->join('user u', 'u.id = ps.user_id');
		if ($user_id) $this->db->where('ps.user_id', $user_id);
		if ($status) $this->db->where('ps.status', $status);
		return $this->db->order_by('ps.id', 'DESC')->get()->result_array();
	}

	// Maju satu langkah sesuai alur; WHERE status = lama mencegah lompatan atau klik ganda.
	public function maju($id, $dari)
	{
		$alur = $this->config->item('alur_status');
		if ( ! isset($alur[$dari])) return FALSE;
		$this->db->update('pesanan', array('status' => $alur[$dari]), array('id' => $id, 'status' => $dari));
		return $this->db->affected_rows() === 1;
	}

	// Batal hanya dari status yang diizinkan; stok dikembalikan tepat satu kali.
	public function batal($id, $boleh_dari)
	{
		$this->db->trans_begin();
		$this->db->where('id', $id)->where_in('status', $boleh_dari)->update('pesanan', array('status' => 'batal'));
		if ($this->db->affected_rows() !== 1)
		{
			$this->db->trans_rollback();
			return FALSE;
		}
		foreach ($this->db->get_where('pesanan_item', array('pesanan_id' => $id))->result_array() as $it)
		{
			$this->db->query('UPDATE produk SET stok = stok + ? WHERE id = ?', array($it['qty'], $it['produk_id']));
		}
		$this->db->trans_commit();
		return TRUE;
	}

	public function per_status()
	{
		$rows = $this->db->select('status, COUNT(*) AS n')->group_by('status')->get('pesanan')->result_array();
		return array_merge(array_fill_keys(array('baru', 'dibayar', 'dikirim', 'selesai', 'batal'), 0), array_column($rows, 'n', 'status'));
	}

	public function omzet()
	{
		return (int) $this->db->select_sum('total')->where_in('status', array('dibayar', 'dikirim', 'selesai'))->get('pesanan')->row()->total;
	}
}
