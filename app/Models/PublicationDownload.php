<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One visitor requesting a publication's file through the public API — who
 * they are and which publication they were sent. Written only by
 * PublicApi\PublicationDownloadController.
 */
class PublicationDownload extends TenantModel
{
    protected $table = 'publication_downloads';

    protected $fillable = [
        'publication_id',
        'name',
        'email',
        'description',
        'ip',
        'emailed_at',
    ];

    protected $casts = [
        'emailed_at' => 'datetime',
    ];

    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class);
    }
}
