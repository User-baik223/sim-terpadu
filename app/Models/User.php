<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable {
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    use Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_user';
    public $timestamps = false;

    protected $fillable = [
        'id_role',
        'id_department',
        'username',
        'password',
        'nama_lengkap',
        'email',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    /**
     * Level hierarki:
     * user = 1 | staff = 2 | manajer = 3
     */
    public function accessLevel(): int
    {
        $roleName = strtolower(trim($this->role?->nama_role ?? ''));

        return match ($roleName) {
            'manajer', 'manager', 'admin' => 3,
            'staff', 'kasir', 'oas_staff', 'kms_admin' => 2,
            default => 1,
        };
    }

    public function hasMinimumRole(string $minimumRole): bool
    {
        $requiredLevel = match (strtolower(trim($minimumRole))) {
            'manajer', 'manager' => 3,
            'staff' => 2,
            default => 1,
        };

        return $this->accessLevel() >= $requiredLevel;
    }
}
