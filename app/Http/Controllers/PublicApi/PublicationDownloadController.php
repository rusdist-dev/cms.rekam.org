<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicApi\StorePublicationDownloadRequest;
use App\Mail\PublicationDownloadLink;
use App\Models\PublicationDownload;
use App\Services\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PublicationDownloadController extends Controller
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function store(StorePublicationDownloadRequest $request): JsonResponse
    {
        // Same accepted-but-discarded contract as POST contact: no row, no
        // email, and nothing in the response that tells a bot it was caught.
        if ($request->isHoneypotTripped()) {
            Log::info('Permintaan unduhan publikasi dibuang: honeypot `website` terisi.', [
                'ip' => $request->ip(),
                'email' => $request->validated('email'),
            ]);

            return response()->json(['message' => 'Tautan unduhan telah dikirim ke email Anda.'], 201);
        }

        $publication = $request->publication();

        $download = PublicationDownload::create([
            'publication_id' => $publication->id,
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'description' => $request->validated('description'),
            'ip' => $request->ip(),
        ]);

        try {
            Mail::to($download->email, $download->name)
                ->send(new PublicationDownloadLink($download, $publication, $this->tenants->currentOrFail()));
        } catch (Throwable $e) {
            // The request is still recorded; the visitor is told to retry
            // rather than shown a success that never reaches their inbox.
            Log::error('Gagal mengirim email tautan unduhan publikasi.', [
                'publication_download_id' => $download->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Email tautan unduhan gagal dikirim. Silakan coba lagi nanti.'], 503);
        }

        $download->update(['emailed_at' => now()]);

        return response()->json(['message' => 'Tautan unduhan telah dikirim ke email Anda.'], 201);
    }
}
