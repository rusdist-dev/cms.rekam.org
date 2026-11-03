<?php

namespace App\Http\Controllers\DashApi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DashApi\Concerns\PaginatesJson;
use App\Http\Resources\Dash\PublicationDownloadResource;
use App\Models\PublicationDownload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only log of who requested a publication through the public API.
 * Rows are written only by PublicApi\PublicationDownloadController; the
 * dashboard can list them and delete one (publications.delete, enforced
 * by the route).
 */
class PublicationDownloadApiController extends Controller
{
    use PaginatesJson;

    private const SORTABLE = [
        'created_at' => 'created_at',
    ];

    public function index(Request $request): JsonResponse
    {
        $query = PublicationDownload::query()->with('publication');

        if ($term = $request->query('search')) {
            $query->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if ($publication = $request->query('publication_id')) {
            $query->where('publication_id', $publication);
        }

        $query = $this->applySort($query, $request, self::SORTABLE, 'created_at');

        return $this->paginate($query, $request, PublicationDownloadResource::class);
    }

    public function destroy(PublicationDownload $download): JsonResponse
    {
        $download->delete();

        return response()->json(null, 204);
    }
}
