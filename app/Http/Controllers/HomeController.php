<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman katalog buku dengan fitur pencarian, filter, sorting, dan paginasi.
     */
    public function index(Request $request)
    {
        $query = Buku::query();

        // 1. Pencarian judul / penulis / penerbit
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('penulis', 'like', "%{$search}%")
                  ->orWhere('penerbit', 'like', "%{$search}%");
            });
        }

        // 2. Filter penerbit & ketersediaan stok
        if ($request->filled('penerbit')) {
            $query->where('penerbit', $request->input('penerbit'));
        }
        if ($request->input('status') === 'tersedia') {
            $query->where('stok', '>', 0);
        } elseif ($request->input('status') === 'habis') {
            $query->where('stok', '<=', 0);
        }

        // 3. Pengurutan
        switch ($request->input('sort')) {
            case 'judul_asc':  $query->orderBy('judul', 'asc'); break;
            case 'judul_desc': $query->orderBy('judul', 'desc'); break;
            case 'tahun_desc': $query->orderBy('tahun_terbit', 'desc'); break;
            case 'tahun_asc':  $query->orderBy('tahun_terbit', 'asc'); break;
            case 'stok_desc':  $query->orderBy('stok', 'desc'); break;
            default:           $query->latest(); break;
        }

        // 4. Paginasi 8 data + pertahankan query string
        $buku = $query->paginate(8)->withQueryString();

        // 5. Daftar penerbit unik untuk dropdown filter
        $listPenerbit = Buku::select('penerbit')->distinct()->orderBy('penerbit')->pluck('penerbit');

        // 6. Kirim ke view
        return view('home', compact('buku', 'listPenerbit'));
    }

    /**
     * Menampilkan halaman detail informasi sebuah buku untuk publik/mahasiswa.
     */
    public function show(Buku $buku)
    {
        return view('home_show', compact('buku'));
    }
}