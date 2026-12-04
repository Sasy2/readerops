<?php

namespace App\Http\Controllers\Distributor;

use App\Credit\CreditLedger;
use App\Credit\CreditSummary;
use App\Enums\CreditEntryType;
use App\Http\Controllers\Controller;
use App\Http\Resources\RepaymentResource;
use App\Http\Resources\UnpaidChargeResource;
use App\Models\CreditEntry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What the signed-in distributor owes Eyecon for stock and when (D-41 to D-43). Read-only:
 * repayments are recorded by an admin (A-62).
 */
class CreditController extends Controller
{
    public function __construct(private CreditLedger $ledger) {}

    /**
     * My credit.
     *
     * What I owe now, the next due date and whether it is late (D-41), each allocation not yet
     * fully paid with its due date, oldest due first (D-42), and my repayments, newest first
     * (D-43).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function show(Request $request): JsonResponse
    {
        // X-01: always the signed-in distributor; a distributor id in the request is ignored.
        $entries = CreditEntry::where('distributor_id', $request->user()->id)->orderByDesc('id')->get();
        $summary = $this->ledger->summarize($entries);

        return response()->json(['data' => [
            ...$this->summaryArray($summary),
            'unpaid_charges' => UnpaidChargeResource::collection($summary->unpaidCharges),
            'repayments' => RepaymentResource::collection($entries->where('type', CreditEntryType::Repayment)->values()),
        ]]);
    }

    /**
     * The balance part of the response (D-41): whole pesewas owed now, the due date of the oldest
     * unpaid charge (null when nothing is owed) and whether it has passed. The array shape types
     * `next_due_on` for the API docs, which cannot infer it from the nullable date.
     *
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
}
