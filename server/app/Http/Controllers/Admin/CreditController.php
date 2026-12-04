<?php

namespace App\Http\Controllers\Admin;

use App\Credit\CreditLedger;
use App\Credit\CreditSummary;
use App\Enums\ProfileRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListCreditRequest;
use App\Http\Requests\Admin\RecordRepaymentRequest;
use App\Http\Resources\CreditEntryResource;
use App\Models\CreditEntry;
use App\Models\Profile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * What distributors owe Eyecon for stock: balances, due dates and the overdue flag (A-64,
 * A-65), the full history (A-67) and in-person repayments (A-62, A-63).
 */
class CreditController extends Controller
{
    public function __construct(private CreditLedger $ledger) {}

    /**
     * Distributor balances.
     *
     * Every distributor with what they owe, their next due date and whether it is late,
     * sorted by name. Not paginated, so the overdue filter covers everyone. `?overdue=true`
     * lists only those who are late.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(ListCreditRequest $request): JsonResponse
    {
        $entries = CreditEntry::all()->groupBy('distributor_id');

        $rows = Profile::where('role', ProfileRole::Distributor)->orderBy('full_name')->orderBy('id')->get()
            ->map(fn (Profile $distributor): array => [
                'distributor' => ['id' => $distributor->id, 'full_name' => $distributor->full_name],
                ...$this->summaryArray($this->ledger->summarize($entries->get($distributor->id, collect()))),
            ])
            ->when($request->boolean('overdue'), fn ($rows) => $rows->where('overdue', true))
            ->values();

        return response()->json(['data' => $rows]);
    }

    /**
     * A distributor's credit.
     *
     * What they owe now, the next due date, the overdue flag, and every entry newest first:
     * charges, repayments and returns (A-67).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     */
    public function show(string $distributor): JsonResponse
    {
        return response()->json(['data' => $this->credit($this->findDistributor($distributor))]);
    }

    /**
     * Record a repayment.
     *
     * Cash a distributor handed over in person: the amount, the day, and the signed-in admin
     * as the one who received it (A-62, A-63). It can't be more than they owe. Returns their
     * credit as `GET` does.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     * @throws ValidationException 422: invalid amount or date, or more than they owe
     */
    public function recordRepayment(RecordRepaymentRequest $request, string $distributor): JsonResponse
    {
        $profile = $this->findDistributor($distributor);

        $this->ledger->recordRepayment(
            $profile->id,
            $request->integer('amount_pesewas'),
            $request->validated('paid_on'),
            $request->user()?->getAuthIdentifier(),
            $request->validated('note'),
        );

        return response()->json(['data' => $this->credit($profile)], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function credit(Profile $distributor): array
    {
        $entries = CreditEntry::where('distributor_id', $distributor->id)->orderByDesc('id')->get();

        return [
            ...$this->summaryArray($this->ledger->summarize($entries)),
            'entries' => CreditEntryResource::collection($entries),
        ];
    }

    /**
     * @return array{balance_pesewas: int, next_due_on: string|null, overdue: bool}
     */
    private function summaryArray(CreditSummary $summary): array
    {
        return [
            'balance_pesewas' => $summary->balancePesewas,
            'next_due_on' => $summary->nextDueOn?->toDateString(),
            'overdue' => $summary->overdue,
        ];
    }

    private function findDistributor(string $id): Profile
    {
        return Profile::where('role', ProfileRole::Distributor)->whereKey($id)->firstOrFail();
    }
}
