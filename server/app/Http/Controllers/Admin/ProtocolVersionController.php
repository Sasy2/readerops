<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PublishProtocolVersionRequest;
use App\Http\Requests\Admin\SaveProtocolVersionRequest;
use App\Http\Resources\ProtocolVersionResource;
use App\Models\ProtocolVersion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Admins manage the screening protocol as versioned data (A-12 to A-14, A-68): create and
 * edit drafts, publish one with its review, and see every version. Each change is in the
 * audit log (X-07).
 */
class ProtocolVersionController extends Controller
{
    /**
     * List every protocol version.
     *
     * The change history (A-14): drafts and published versions, newest first, with who
     * reviewed each one and when it was published. `is_active` marks the version screenings
     * run under now. The field-by-field changes are in the audit log
     * (`entity_type: protocol_versions`).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $active = ProtocolVersion::active();
        $versions = ProtocolVersion::latest()->orderByDesc('id')->get();

        return ProtocolVersionResource::collection(
            $versions->map(fn (ProtocolVersion $version) => new ProtocolVersionResource($version, $version->is($active))),
        );
    }

    /**
     * Create a draft protocol version.
     *
     * Send the whole protocol; start from `GET /api/protocol/active` and change what you need.
     * A draft is not used by any screening until it is published.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function store(SaveProtocolVersionRequest $request): JsonResponse
    {
        $version = new ProtocolVersion($request->validated());
        $version->created_by = $request->user()?->getAuthIdentifier();
        $version->save();

        return (new ProtocolVersionResource($version))->response()->setStatusCode(201);
    }

    /**
     * Show one protocol version.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no version with this id
     */
    public function show(ProtocolVersion $protocolVersion): ProtocolVersionResource
    {
        return new ProtocolVersionResource($protocolVersion);
    }

    /**
     * Edit a draft protocol version.
     *
     * Send the whole protocol again. Only a draft can be edited: a published version never
     * changes (A-68), so make a new draft instead.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no version with this id
     * @throws ConflictHttpException 409: the version is already published
     */
    public function update(SaveProtocolVersionRequest $request, ProtocolVersion $protocolVersion): ProtocolVersionResource
    {
        $this->ensureDraft($protocolVersion);

        $protocolVersion->fill($request->validated())->save();

        return new ProtocolVersionResource($protocolVersion);
    }

    /**
     * Publish a draft protocol version.
     *
     * Needs the reviewer's name and the review date (A-68). The version becomes the active
     * one at once, for every screening from now on, and can never be edited again.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no version with this id
     * @throws ConflictHttpException 409: the version is already published
     */
    public function publish(PublishProtocolVersionRequest $request, ProtocolVersion $protocolVersion): ProtocolVersionResource
    {
        $published = DB::transaction(function () use ($request, $protocolVersion): ProtocolVersion {
            // Re-read under a lock, so two admins publishing at once get one 409, not a 500.
            $draft = ProtocolVersion::lockForUpdate()->findOrFail($protocolVersion->id);
            $this->ensureDraft($draft);

            $draft->publish(
                $request->validated('reviewer_name'),
                $request->validated('reviewed_on'),
                $request->user()?->getAuthIdentifier(),
            );

            return $draft;
        });

        return new ProtocolVersionResource($published, isActive: true);
    }

    /**
     * A-68: a published version is frozen. The database refuses the change too; this turns
     * it into a 409 the client can explain.
     */
    private function ensureDraft(ProtocolVersion $version): void
    {
        if ($version->isPublished()) {
            throw new ConflictHttpException('A published protocol version cannot be changed.');
        }
    }
}
