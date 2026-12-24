<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\HasLampiran;
use App\Integrasi\Sumber\PesertaPembinaan;

class Absensi extends Model
{
    use \App\Models\Concerns\Auditable;
    use HasFactory;
    use HasLampiran;

    protected $guarded =['id'];
    protected $with = ['kegiatan'];

    public function kegiatan()
    {
        return $this ->belongsTo(Kegiatan::class);
    }

    /** Sudah presensi, atau baru mendaftar (Rencana Hadir)? Satu aturan dengan data yang dikirim ke Dashboard. */
    public function sudahHadir(): bool
    {
        return PesertaPembinaan::hadir($this);
    }

    public function sertifikat()
    {
        return $this->hasOne(Sertifikat::class);
    }

    /** POR-02: instansi/jabatan baku (salinan referensi PUSBIN). */
    public function instansiItem()
    {
        return $this->belongsTo(ReferensiItem::class, 'instansi_item_id');
    }

    public function jabatanItem()
    {
        return $this->belongsTo(ReferensiItem::class, 'jabatan_item_id');
    }

}
