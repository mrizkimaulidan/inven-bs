<?php

namespace App\Http\Controllers;

use App\Models\Commodity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Find commodities by QR code and render their verification details.
 */
class CommodityVerificationController extends Controller
{
    /**
     * Find the commodity by QR code and render its verification page or a not-found response.
     */
    public function __invoke(string $qrcode): Response|View
    {
        $commodity = Commodity::query()
            ->with([
                'brand',
                'material',
                'commodityLocation',
                'commodityFundingSource',
            ])
            ->firstWhere('qr_code', $qrcode);

        if (! $commodity) {
            return response()->view('verifications.404', [
                'icon' => 'fa-qrcode',
                'color' => 'danger',
                'title' => 'Barang Tidak Ditemukan',
                'message' => 'Kode QR yang Anda scan tidak terdaftar dalam sistem inventaris. Pastikan QR code dalam kondisi baik dan benar.',
                'backUrl' => url('/'),
                'backIcon' => 'fa-home',
                'backLabel' => 'Kembali ke Beranda',
            ], 404);
        }

        $conditionStyle = $commodity->condition?->style() ?? [
            'icon' => 'fa-question-circle',
            'badge' => 'badge-secondary',
            'label' => 'Tidak Diketahui',
        ];

        return view('verifications.commodity', compact('commodity', 'conditionStyle'));
    }
}
