<?php

namespace App\Http\Controllers;

use App\Services\AsriDataService;
use App\Services\ProgressReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AsriController extends Controller
{
    public function __construct(
        private readonly AsriDataService $asriDataService,
        private readonly ProgressReportService $progressReportService,
    ) {}

    public function index(): View
    {
        $data = $this->asriDataService->getDashboardData();

        return view('landing', [
            'total' => $data['total'],
            'divisi' => $data['divisi'],
            'modules' => $data['modules'],
            'ins' => $data['insight'],
            'progress' => $this->progressReportService->getTimeline(),
        ]);
    }

    /**
     * Halaman laporan khusus cetak / simpan PDF.
     * ?divisi=Nama -> hanya satu divisi | ?lengkap=1 -> sertakan daftar modul tidak digunakan.
     */
    public function laporan(Request $request): View
    {
        $data = $this->asriDataService->getDashboardData();
        $divisi = $data['divisi'];
        $pilih = $request->query('divisi');

        return view('laporan', [
            'total' => $data['total'],
            'divisi' => $divisi,
            'tampil' => is_string($pilih) && $pilih !== '' ? $divisi->where('name', $pilih)->values() : $divisi,
            'modules' => $data['modules'],
            'ins' => $data['insight'],
            'progress' => $this->progressReportService->getTimeline(),
            'lengkap' => $request->boolean('lengkap'),
            'pilih' => is_string($pilih) && $pilih !== '' ? $pilih : null,
        ]);
    }
}
