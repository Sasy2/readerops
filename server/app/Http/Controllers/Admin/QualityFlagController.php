<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListQualityFlagsRequest;
use App\Http\Resources\QualityFlagResource;
use App\Models\QualityFlag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * The integrity flags for admins to review (A-44, S-108 to S-116).
 */
class QualityFlagController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * List quality flags.
     *
     * Newest first, 50 a page, filtered by distributor, type and the day they were raised
     * (A-44). A flag never changed an outcome or blocked a sale; it asks a person to look.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ValidationException 422: an invalid filter
     */
    public function index(ListQualityFlagsRequest $request): AnonymousResourceCollection
    {
        $flags = QualityFlag::with('distributor')
            ->when($request->validated('distributor_id'), fn (Builder $query, string $id) => $query->where('distributor_id', $id))
            ->when($request->validated('type'), fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($request->validated('from'), fn (Builder $query, string $day) => $query->where('created_at', '>=', Carbon::parse($day)->startOfDay()))
            ->when($request->validated('to'), fn (Builder $query, string $day) => $query->where('created_at', '<=', Carbon::parse($day)->endOfDay()))
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return QualityFlagResource::collection($flags);
    }
}
