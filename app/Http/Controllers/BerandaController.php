<?php

namespace App\Http\Controllers;

use App\Enums\KategoriLayanan;
use App\Enums\KategoriProduk;
use App\Models\Layanan;
use App\Models\Produk;
use App\Models\Ulasan;
use App\Services\LayananService;
use App\Services\ProdukService;
use App\Services\UlasanService;
use Illuminate\View\View;

class BerandaController extends Controller
{
    private const JUMLAH_KARTU = 4;

    private const JUMLAH_ULASAN = 3;

    public function __construct(
        private readonly LayananService $layananService,
        private readonly ProdukService $produkService,
        private readonly UlasanService $ulasanService,
    ) {}

    /**
     * Tampilkan beranda. Semua isinya dibaca dari database, sama dengan yang dikelola admin.
     * Galeri memakai foto layanan aktif.
     */
    public function index(): View
    {
        $layanan = $this->layananService->daftarAktif();

        return view('pengguna.beranda', [
            'galeri' => $layanan
                ->filter(fn (Layanan $item): bool => $item->url_gambar !== null && is_file(public_path($item->url_gambar)))
                ->map(fn (Layanan $item): array => ['gambar' => $item->url_gambar, 'keterangan' => $item->nama])
                ->values()
                ->all(),
            'ringkasanUlasan' => $this->ulasanService->ringkasan(),
            'layananUnggulan' => $layanan
                ->take(self::JUMLAH_KARTU)
                ->map(fn (Layanan $item): array => [
                    'slug' => $item->slug,
                    'nama' => $item->nama,
                    'deskripsi' => $item->ringkasan,
                    'ikon' => $this->ikonLayanan($item->kategori),
                    'harga_mulai' => $item->perlu_survei ? null : $item->tarif_mulai,
                ])
                ->all(),
            'produkUnggulan' => $this->produkService->daftarAktif()
                ->reject(fn (Produk $item): bool => $item->kategori === KategoriProduk::UnitAc)
                ->take(self::JUMLAH_KARTU)
                ->map(fn (Produk $item): array => [
                    'slug' => $item->slug,
                    'nama' => $item->nama,
                    'kategori' => $item->kategori->label(),
                    'harga' => $item->harga,
                    'stok' => $item->stok,
                    'gambar' => $item->url_gambar,
                ])
                ->values()
                ->all(),
            'ulasan' => $this->ulasanService->daftarTampil()
                ->take(self::JUMLAH_ULASAN)
                ->map(fn (Ulasan $item): array => [
                    'nama' => $item->nama_pelanggan,
                    'rating' => $item->rating,
                    'komentar' => $item->komentar,
                ])
                ->all(),
        ]);
    }

    private function ikonLayanan(?KategoriLayanan $kategori): string
    {
        return match ($kategori) {
            KategoriLayanan::CuciAc => 'air',
            KategoriLayanan::PerbaikanFreon => 'home_repair_service',
            KategoriLayanan::PasangBongkar => 'construction',
            KategoriLayanan::Komersial => 'apartment',
            default => 'ac_unit',
        };
    }
}
