<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'division_name', 'permissions', 'is_active', 'registration_status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_DIVISION = 'division';

    public const REGISTRATION_PENDING = 'pending';

    public const REGISTRATION_APPROVED = 'approved';

    public const REGISTRATION_REJECTED = 'rejected';

    /**
     * Daftar modul/menu yang dapat diatur hak aksesnya oleh Admin.
     *
     * @var array<string, array{label: string, route: string, active: string, description: string}>
     */
    public const MODULES = [
        'dashboard' => [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'active' => 'dashboard*',
            'description' => 'Ringkasan omzet, piutang, grafik bulanan, dan jadwal acara terdekat.',
        ],
        'orders' => [
            'label' => 'Pesanan',
            'route' => 'orders.index',
            'active' => 'orders*',
            'description' => 'Lihat, buat, edit pesanan catering, ubah status, dan cetak/ekspor invoice.',
        ],
        'weddings' => [
            'label' => 'Event Wedding',
            'route' => 'weddings.index',
            'active' => 'weddings*',
            'description' => 'Kelola acara wedding, pembagian divisi lapangan, checklist tugas, dan inventaris.',
        ],
        'tasks' => [
            'label' => 'Tugas Divisi',
            'route' => 'tasks.index',
            'active' => 'tasks*',
            'description' => 'Admin memberi tugas ke divisi & memantau kesiapan; divisi melaporkan barang yang sudah disiapkan.',
        ],
        'customers' => [
            'label' => 'Pelanggan',
            'route' => 'customers.index',
            'active' => 'customers*',
            'description' => 'Kelola data pelanggan perorangan/instansi dan riwayat pemesanan.',
        ],
        'menus' => [
            'label' => 'Menu & Paket',
            'route' => 'menus.index',
            'active' => 'menus*',
            'description' => 'Atur daftar menu satuan, kategori hidangan, dan paket catering.',
        ],
        'payments' => [
            'label' => 'Pembayaran',
            'route' => 'payments.index',
            'active' => 'payments*',
            'description' => 'Lihat kas masuk, catat pembayaran DP/pelunasan, bukti bayar, dan kuitansi.',
        ],
        'reports' => [
            'label' => 'Laporan',
            'route' => 'reports.index',
            'active' => 'reports*',
            'description' => 'Laporan penjualan, rekap piutang usaha, komparasi kanal, dan ekspor Excel.',
        ],
    ];

    /**
     * Preset hak akses cepat untuk mempermudah Admin saat membuat akun divisi.
     *
     * @var array<string, array{label: string, permissions: list<string>}>
     */
    public const PRESETS = [
        'peralatan' => [
            'label' => 'Divisi Peralatan / Perlengkapan',
            'permissions' => ['tasks'],
        ],
        'dapur' => [
            'label' => 'Divisi Dapur / Produksi',
            'permissions' => ['tasks', 'orders', 'menus'],
        ],
        'wedding' => [
            'label' => 'Divisi Event Wedding',
            'permissions' => ['tasks', 'orders', 'weddings'],
        ],
        'kasir' => [
            'label' => 'Divisi Kasir / Keuangan',
            'permissions' => ['dashboard', 'orders', 'customers', 'payments', 'reports'],
        ],
        'logistik' => [
            'label' => 'Divisi Logistik & Lapangan',
            'permissions' => ['tasks', 'orders', 'weddings'],
        ],
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_ADMIN,
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'division_name',
        'permissions',
        'is_active',
        'registration_status',
        'google_id',
        'google_token',
        'google_refresh_token',
    ];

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
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDivision(): bool
    {
        return $this->role === self::ROLE_DIVISION;
    }

    public function hasAccess(string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        return in_array($module, $this->permissions ?? [], true);
    }

    /**
     * @return array<string, array{label: string, route: string, active: string, description: string}>
     */
    public function accessibleModules(): array
    {
        $allowed = [];

        foreach (self::MODULES as $key => $module) {
            if ($this->hasAccess($key)) {
                $allowed[$key] = $module;
            }
        }

        return $allowed;
    }

    public function defaultRouteName(): string
    {
        if ($this->isAdmin()) {
            return 'dashboard';
        }

        foreach (self::MODULES as $key => $module) {
            if ($this->hasAccess($key)) {
                return $module['route'];
            }
        }

        return 'dashboard';
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(DivisionTask::class, 'assigned_user_id');
    }
}
