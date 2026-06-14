<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Models;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Barang extends Models {
    use HasFactory, SoftDeletes; //memakai trait factory dan softdeletes

    protected $table = 'barang';

    protected $fillable = [     // Kolom yang boleh digunakan untuk isian massal
        'kode_barang',
        'nama_barang',
        'kategori_id',
        'satuan',
        'berat',
        'panjang', 'lebar', 'tinggi',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'stok_maksimal',
        'status',
        'deskripsi',
        'gambar',
    ];
   
    //Fungsi auto konversi ketika mengambil barang dari db
    protected $casts = [
        'berat' => 'decimal:2',
        'panjang' => 'decimal:2',
        'lebar' => 'decimal:2',
        'tinggi' => 'integer',
        'harga_beli' => 'integer',
        'harga_jual' => 'integer',
        'stok_minimum' => 'integer',
        'stok_maksimal' => 'integer'
    ];

    //Mmembuat basis ketika ada data yang tidak memiliki nilai
    protected $attributes = [
        'status' => 'aktif',
        'berat' => 0,
        'panjang' => 0, 'lebar' => 0, 'tinggi' => 0,
        'stok_minimum' => 0,
        'stok_maksimal' => 0,
    ];

    //FUNsi relasi database

    // membuat relasi dari satu barang memiliki 1 kategori dengan belongsto
    public function kategori(): BelongsTo{
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
    
    //fungsi untuk membuat satu barang memiliki banyak stok dalam rak gudang
    public function stok(): HasMany{
        return $this->hasMany(Stok::class, 'barang_id');
    }

    // fungsi untuk membuat barang bergerak kemana
    public function mutasibarang(): HasMany{
        return $this->hasMany(MutasiBarang::class, 'barang_id');
    }
    //fungsi untuk melacak barang berasal dari mana saja
    public function penerimaDetail(): HasMany{
        return $this->hasMany(PenerimaDetail::class, 'barang_id');
    }

    // melacak barang pergi ke siapa 
    public function pickingDetail(): HasMany{
        return $this->hasMany(PickingDetail::class, 'barang_id');
    }

    // FUNGSI ASESS0R
    /** Memformat angka integer pada harga beloi menjadi string */
    public function getHargaBeliRupiahAtribute(): string{
        return 'Rp ' . number_format($this->harga_beli, 0, '-', '-');
    }
     public function getHargaJualRupiahAttribute(): string   // Accessor: Rp 15.000
    {
        return 'Rp ' . number_format($this->harga_jual, 0, ',', '.');
    }

    public function getTotalStokAttribute(): int            // Accessor: total stok di SEMUA gudang
    {
        return $this->stok()->sum('jumlah');
    }

    public function getIsStokRendahAttribute(): bool        // Accessor: true kalau stok <= minimum
    {
        return $this->total_stok <= $this->stok_minimum;
    }

    public function getGambarUrlAttribute(): ?string        // Accessor: full URL gambar (storage)
    {
        if (!$this->gambar) return null;
        return asset('storage/' . $this->gambar);
    }

    // ==================== SCOPE ====================

    public function scopeAktif($query)                      // Scope: filter barang aktif aja
    {
        return $query->where('status', 'aktif');
    }

    public function scopeStokRendah($query)                 // Scope: filter barang dibawah stok minimum
    {
        return $query->withSum('stok as total_stok', 'jumlah')
                     ->havingRaw('total_stok <= stok_minimum');
    }

    public function scopeSearch($query, string $keyword)    // Scope: cari berdasarkan kode/nama
    {
        return $query->where(function ($q) use ($keyword) {
            $q->where('kode_barang', 'like', "%{$keyword}%")
              ->orWhere('nama_barang', 'like', "%{$keyword}%");
        });
    }

    // ==================== BOOT ====================

    protected static function boot()                        // Jalan otomatis saat model di-load
    {
        parent::boot();

        static::creating(function ($barang) {               // Event: sebelum insert data baru
            if (empty($barang->kode_barang)) {              // Kalau ga diisi, generate otomatis
                $barang->kode_barang = self::generateKodeBarang();
            }
        });
    }

    public static function generateKodeBarang(): string
    {
        return DB::transaction(function () {                    // Biar ga konflik concurrent
            $prefix = 'BRG-' . date('Ymd') . '-';
            
            $last = self::where('kode_barang', 'like', $prefix . '%')
                        ->lockForUpdate()                       // Lock row biar aman concurrent
                        ->orderBy('kode_barang', 'desc')
                        ->first();

            $number = $last ? (int) substr($last->kode_barang, -4) + 1 : 1;
            
            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }

    public static function bulkInsert(array $records): void     // Import massal
    {
        DB::transaction(function () use ($records) {
            foreach (array_chunk($records, 500) as $chunk) {
                self::insert($chunk);
            }
        });
        Cache::tags(['barang'])->flush();
    }
}

?>