<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // Arahkan ke tabel dan primary key sesuai migration
    protected $table = 'pengguna';
    protected $primaryKey = 'id_user';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
        'alamat',
        'no_hp',
        'instansi',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Deteksi identitas login (email atau nomor HP) dan siapkan array kredensial Auth::attempt.
     */
    public static function resolveLoginCredentials(string $rawIdentitas, string $password): array
    {
        $trimmed = trim($rawIdentitas);

        if (filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            return [
                'email' => Pengguna::normalisasiEmail($trimmed),
                'password' => $password,
            ];
        }

        return [
            'no_hp' => Pengguna::normalisasiNoHp($trimmed),
            'password' => $password,
        ];
    }

    public static function registrasiMasyarakat(array $data): self
    {
        return self::create([
            'nama'     => trim((string) $data['nama']),
            'email'    => Pengguna::normalisasiEmail((string) $data['email']),
            'no_hp'    => Pengguna::normalisasiNoHp((string) $data['no_hp']),
            'alamat'   => trim((string) $data['alamat']),
            'password' => Hash::make((string) $data['password']),
            'role'     => 'user',
        ]);
    }

    public function roleNormalisasi(): string
    {
        return strtolower(trim((string) $this->role));
    }

    public function isAdmin(): bool
    {
        return $this->roleNormalisasi() === 'admin';
    }

    public function isMasyarakat(): bool
    {
        return $this->roleNormalisasi() === 'user';
    }

    public function inisialNama(): string
    {
        return collect(explode(' ', trim((string) $this->nama)))
            ->filter()
            ->take(2)
            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }
}
