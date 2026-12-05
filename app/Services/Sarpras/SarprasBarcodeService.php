<?php

namespace App\Services\Sarpras;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Collection;
use Milon\Barcode\Facades\DNS1DFacade;
use Milon\Barcode\Facades\DNS2DFacade;

/**
 * Logika barcode/label modul Sarpras.
 *
 * Hanya komputasi murni (query resolve + generate gambar PNG base64-decoded).
 * Pembentukan HTTP response dan logging tetap dilakukan di controller.
 */
class SarprasBarcodeService
{
    /**
     * Resolve barang berdasarkan barcode, qr_code, atau kode_barang (hasil scan).
     */
    public function resolveByCode(string $code): ?Barang
    {
        return Barang::where('barcode', $code)
            ->orWhere('qr_code', $code)
            ->orWhere('kode_barang', $code)
            ->with(['kategori', 'ruang'])
            ->first();
    }

    /**
     * Generate barcode PNG sebagai binary string (Code 39+).
     *
     * @throws \Exception
     */
    public function generateBarcodePng(string $code): string
    {
        // getBarcodePNG returns base64 encoded string, we need to decode it
        $barcodeBase64 = DNS1DFacade::getBarcodePNG($code, 'C39+', 3, 33);

        return base64_decode($barcodeBase64);
    }

    /**
     * Generate QR code PNG sebagai binary string.
     *
     * @throws \Exception
     */
    public function generateQrCodePng(string $code): string
    {
        // getBarcodePNG returns base64 encoded string, we need to decode it
        $qrCodeBase64 = DNS2DFacade::getBarcodePNG($code, 'QRCODE', 10, 10);

        return base64_decode($qrCodeBase64);
    }

    /**
     * Ambil barang untuk bulk print berdasarkan daftar id.
     *
     * @param  array<int, int|string>  $ids
     */
    public function findForBulkPrint(array $ids): Collection
    {
        return Barang::whereIn('id', $ids)
            ->with(['kategori', 'ruang'])
            ->get();
    }
}
