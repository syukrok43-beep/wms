<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Models;
use Illuminate\Database\Eloquent\Relational\HasMany;

class Kategori extends Models{

    protected $table = 'kategori';
    protected $fillable = [
        'nama',
        'deskripsi',
    ];

    public function barang(): HasMany{
        return $this->hasMany(Barang::class, 'kategori_id');
    }
    //mencari berdasarkan nama. ini adalah scope
    public function scopeCari($query, string $keyword){
        return $query->where('name', 'like', "%{$keyword}%");
    }
  
    // mencari kategori yang ada barangnya
    public function scopePunyaBarang($query){
        return $query->has('barang');
    }


    //Membuat accesor
    // hitung jumlah barang di kategori
    public function getJumlahBarangAttribute(): int{
        return $this->barang()->count();
    }

    public function getStatusBadgeAttribute(): string{
        $count = $this->jumlah_barang;

        if ($count > 10) {
            return '<span class="badge badge-success">Banyak (' . $count . ')</span>';
        } elseif ($count > 0) {
            return '<span class="badge badge-warning">Sedikit (' . $count . ')</span>';
        }
        return '<span class="badge badge-danger">Kosong</span>';
    }
}



?>