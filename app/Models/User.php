<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'sekolah_id', 'is_aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public const PERAN = [
        'operator_sekolah' => 'Operator Sekolah',
        'kepala_sekolah' => 'Kepala Sekolah',
        'operator_korwil' => 'Operator Korwil',
        'korwilcam' => 'Korwilcam',
        'admin' => 'Admin',
    ];

    /** Sama dengan default kolom, supaya model baru (sebelum di-refresh) juga dianggap aktif. */
    protected $attributes = ['is_aktif' => true];

    /** Kolom yang mencatat user sebagai pelaku; dipakai punyaRiwayat(). */
    private const KOLOM_RIWAYAT = [
        'periode' => ['dibuka_oleh'],
        'laporan_bulanan' => ['dibuat_oleh'],
        'laporan_status_log' => ['oleh'],
        'rekap_mekanisme' => ['dibuat_oleh', 'ketidakseimbangan_dikonfirmasi_oleh', 'disetujui_oleh'],
        'realisasi_mutasi_manual' => ['dicatat_oleh'],
        'apel_korwil' => ['dicatat_oleh'],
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
            'is_aktif' => 'boolean',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function sekolahTerkait(): BelongsToMany
    {
        return $this->belongsToMany(Sekolah::class, 'user_sekolah')
            ->withPivot('is_plt')
            ->withTimestamps();
    }

    /**
     * Daftar sekolah yang boleh diakses user ini (lewat pivot user_sekolah,
     * dengan fallback ke sekolah_id untuk operator_sekolah / KS non-Plt).
     *
     * @return Collection<int, Sekolah>
     */
    public function sekolahList(): Collection
    {
        $lewatPivot = $this->sekolahTerkait()->get();

        if ($lewatPivot->isNotEmpty()) {
            return $lewatPivot;
        }

        return $this->sekolah ? new Collection([$this->sekolah]) : new Collection();
    }

    public function isPltKepalaSekolah(): bool
    {
        return $this->sekolahTerkait()->wherePivot('is_plt', true)->count() > 1;
    }

    /**
     * Sekolah yang sedang aktif dipilih user (relevan untuk KS Plt).
     * Dibaca dari session, dengan fallback ke sekolah pertama di sekolahList().
     */
    public function sekolahAktif(): ?Sekolah
    {
        $daftar = $this->sekolahList();

        if ($daftar->isEmpty()) {
            return null;
        }

        $idTersimpan = session('sekolah_aktif_id');
        $aktif = $idTersimpan ? $daftar->firstWhere('id', $idTersimpan) : null;

        return $aktif ?? $daftar->first();
    }

    /**
     * Pernah membuat/memproses data (laporan, log status, periode, rekap,
     * input manual, Apel). Akun seperti ini hanya boleh dinonaktifkan.
     */
    public function punyaRiwayat(): bool
    {
        foreach (self::KOLOM_RIWAYAT as $tabel => $kolom) {
            if (DB::table($tabel)->where(fn ($q) => collect($kolom)->each(fn ($k) => $q->orWhere($k, $this->id)))->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Set sekolah sesuai peran dan bersihkan yang tidak relevan:
     * operator_sekolah → 1 sekolah tanpa pivot; kepala_sekolah → sekolah utama
     * + pivot Plt (kosong bila tidak Plt di mana pun); peran lain → tanpa sekolah.
     *
     * @param  array<int>  $sekolahPlt  sekolah tambahan tempat ia menjabat Plt
     */
    public function aturSekolah(string $peran, ?int $sekolahId, array $sekolahPlt = [], bool $pltDiUtama = false): void
    {
        $this->forceFill(['sekolah_id' => in_array($peran, ['operator_sekolah', 'kepala_sekolah'], true) ? $sekolahId : null])->save();

        $tambahan = $peran === 'kepala_sekolah' ? array_values(array_diff(array_map('intval', $sekolahPlt), [$sekolahId])) : [];
        if (! $tambahan) {
            $this->sekolahTerkait()->detach();

            return;
        }

        $this->sekolahTerkait()->sync(
            [$sekolahId => ['is_plt' => $pltDiUtama]] + array_fill_keys($tambahan, ['is_plt' => true])
        );
    }
}
