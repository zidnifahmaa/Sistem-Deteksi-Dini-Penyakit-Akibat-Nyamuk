<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class Pengguna extends Model
{
    use HasFactory;

    protected $table = 'pengguna';       // Sesuai nama tabel di DBeaver
    protected $primaryKey = 'id_user';   // Sesuai nama kolom primary key di DBeaver

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
        'alamat',
        'no_hp',
    ];

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'id_user', 'id_user');
    }

    public static function normalisasiEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Menghapus spasi/tanda hubung dan menyeragamkan awalan +62 / 62 menjadi 0.
     */
    public static function normalisasiNoHp(string $noHp): string
    {
        $angka = preg_replace('/[^0-9]/', '', $noHp) ?? '';

        if (str_starts_with($angka, '62')) {
            return '0' . substr($angka, 2);
        }

        return $angka;
    }

    public static function daftarAdmin(): Collection
    {
        return self::whereRaw('LOWER(TRIM(role)) = ?', ['admin'])->get();
    }

    public static function buatDariAdmin(array $data): self
    {
        return self::create([
            'nama'     => trim((string) $data['nama']),
            'email'    => self::normalisasiEmail((string) $data['email']),
            'password' => Hash::make((string) $data['password']),
            'no_hp'    => self::normalisasiNoHp((string) $data['no_hp']),
            'alamat'   => trim((string) $data['alamat']),
            'role'     => $data['role'],
        ]);
    }

    public function isSelf(?int $authId): bool
    {
        return $authId !== null && (int) $this->id_user === $authId;
    }

    public function perbaruiDariAdmin(array $data, bool $isSelf = false): bool
    {
        $dataUpdate = [
            'nama'  => trim((string) $data['nama']),
            'email' => self::normalisasiEmail((string) $data['email']),
            'no_hp' => self::normalisasiNoHp((string) $data['no_hp']),
            'role'  => $isSelf ? $this->role : $data['role'],
        ];

        if (isset($data['alamat']) && trim((string) $data['alamat']) !== '') {
            $dataUpdate['alamat'] = trim((string) $data['alamat']);
        }

        if (!empty($data['password'])) {
            $dataUpdate['password'] = Hash::make((string) $data['password']);
        }

        return $this->update($dataUpdate);
    }
}
