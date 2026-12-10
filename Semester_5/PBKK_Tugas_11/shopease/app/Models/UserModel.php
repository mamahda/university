<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id_user';
    protected $returnType    = 'array';
    protected $allowedFields = ['name', 'email', 'password', 'role', 'phone', 'address'];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function cariByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Pengguna terbaru untuk dashboard, tanpa kolom password.
     */
    public function terbaru(int $jumlah = 8, ?string $role = null): array
    {
        $query = $this->select('id_user, name, email, role, phone, address, created_at')
            ->orderBy('created_at', 'DESC')
            ->orderBy('id_user', 'DESC');

        if ($role !== null) {
            $query->where('role', $role);
        }

        return $query->findAll($jumlah);
    }

    /**
     * Jumlah pengguna per peran, misalnya ['customer' => 3, 'admin' => 1, 'operator' => 1].
     *
     * @return array<string, int>
     */
    public function jumlahPerPeran(): array
    {
        $hasil = ['customer' => 0, 'operator' => 0, 'admin' => 0];
        foreach ($this->select('role, COUNT(*) AS jumlah')->groupBy('role')->findAll() as $baris) {
            $hasil[$baris['role']] = (int) $baris['jumlah'];
        }

        return $hasil;
    }
}
