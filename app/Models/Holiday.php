<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu rentang tanggal gerai tidak menerima tamu.
 */
class Holiday extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['barbershop_id', 'mulai', 'selesai', 'keterangan'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date'];
    }

    public function barbershop(): BelongsTo
    {
        return $this->belongsTo(Barbershop::class);
    }

    /** Libur yang mencakup tanggal tertentu. */
    public function scopePada(Builder $query, $tanggal): Builder
    {
        $hari = Carbon::parse($tanggal)->toDateString();

        return $query->where('mulai', '<=', $hari)->where('selesai', '>=', $hari);
    }

    /** Libur yang belum lewat, untuk ditampilkan di halaman jadwal. */
    public function scopeBelumLewat(Builder $query): Builder
    {
        return $query->where('selesai', '>=', today()->toDateString());
    }

    public function getJumlahHariAttribute(): int
    {
        return $this->mulai->diffInDays($this->selesai) + 1;
    }

    /** "23 Des 2026" atau "23–27 Des 2026" bila lebih dari sehari. */
    public function getRentangFormatAttribute(): string
    {
        if ($this->mulai->isSameDay($this->selesai)) {
            return tanggal_id($this->mulai, 'j M Y');
        }

        return $this->mulai->translatedFormat('j M').' – '.tanggal_id($this->selesai, 'j M Y');
    }
}
