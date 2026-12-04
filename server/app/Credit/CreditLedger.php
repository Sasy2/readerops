<?php

namespace App\Credit;

use App\Enums\CreditEntryType;
use App\Models\Allocation;
use App\Models\AllocationLine;
use App\Models\CreditEntry;
use App\Models\PriceSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What distributors owe Eyecon for stock (A-60 to A-67). The only place credit entries are
 * written. Every amount is whole pesewas.
 */
class CreditLedger
{
    /**
     * A-60: a confirmed allocation adds received pairs × unit cost to the balance, due on the
     * allocation's repayment date (A-61). The unit cost is fixed now, so a later price change
     * never rewrites this debt. Charging the same allocation again returns the first charge
     * (X-06), so a retried confirmation never charges twice.
     *
     * TODO(#39): the confirm endpoint calls this once it has set received_quantity.
     *
     * @throws ValidationException on `unit_cost_pesewas` when no unit cost is set yet (Q-05, Q-06)
     */
    public function charge(Allocation $allocation): CreditEntry
    {
        $existing = CreditEntry::where('allocation_id', $allocation->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $unitCost = $this->currentUnitCost();
        // D-23: the distributor pays for what arrived, not for what was sent.
        $quantity = (int) $allocation->lines->sum(fn (AllocationLine $line): int => $line->received_quantity ?? $line->quantity);

        return CreditEntry::create([
            'distributor_id' => $allocation->distributor_id,
            'type' => CreditEntryType::Charge,
            'amount_pesewas' => $quantity * $unitCost,
            'quantity' => $quantity,
            'unit_cost_pesewas' => $unitCost,
            'allocation_id' => $allocation->id,
            'due_on' => $allocation->repayment_due_on,
        ]);
    }

    /**
     * A-62, A-63: cash a distributor handed to an admin in person.
     *
     * @param  string  $paidOn  `Y-m-d`
     * @param  string|null  $receivedBy  the admin's Supabase user id
     *
     * @throws ValidationException on `amount_pesewas` when it is more than they owe
     */
    public function recordRepayment(string $distributorId, int $amountPesewas, string $paidOn, ?string $receivedBy, ?string $note): CreditEntry
    {
        return DB::transaction(function () use ($distributorId, $amountPesewas, $paidOn, $receivedBy, $note): CreditEntry {
            $balance = $this->lockedBalance($distributorId);
            if ($amountPesewas > $balance) {
                // A typed extra zero must not leave Eyecon owing the distributor money.
                throw ValidationException::withMessages([
                    'amount_pesewas' => "This is more than they owe ($balance pesewas).",
                ]);
            }

            return CreditEntry::create([
                'distributor_id' => $distributorId,
                'type' => CreditEntryType::Repayment,
                'amount_pesewas' => -$amountPesewas,
                'paid_on' => $paidOn,
                'recorded_by' => $receivedBy,
                'note' => $note,
            ]);
        });
    }

    /**
     * A-66: returned pairs lower the balance at the unit cost they were last charged at. The
     * credit never takes the balance below zero: stock they had already paid for is not
     * refunded through the ledger. Returns null when nothing is owed or nothing was charged.
     *
     * @param  string|null  $recordedBy  the admin's Supabase user id
     */
    public function creditReturn(string $distributorId, int $quantity, ?string $recordedBy): ?CreditEntry
    {
        return DB::transaction(function () use ($distributorId, $quantity, $recordedBy): ?CreditEntry {
            $balance = $this->lockedBalance($distributorId);
            $unitCost = CreditEntry::where('distributor_id', $distributorId)
                ->where('type', CreditEntryType::Charge)
                ->latest('id')
                ->value('unit_cost_pesewas');

            if ($balance <= 0 || $unitCost === null) {
                return null;
            }

            return CreditEntry::create([
                'distributor_id' => $distributorId,
                'type' => CreditEntryType::ReturnCredit,
                'amount_pesewas' => -min($quantity * $unitCost, $balance),
                'quantity' => $quantity,
                'unit_cost_pesewas' => $unitCost,
                'recorded_by' => $recordedBy,
            ]);
        });
    }

    /**
     * A-64, A-65, D-42: the balance, each charge not yet fully paid, the next due date and
     * whether it is overdue. Repayments and returns pay off the oldest charges first (by due
     * date), so the next due date is that of the oldest charge not yet fully paid.
     *
     * @param  Collection<int, CreditEntry>  $entries  all of one distributor's entries
     */
    public function summarize(Collection $entries, ?Carbon $today = null): CreditSummary
    {
        $today ??= Carbon::today();
        $balance = (int) $entries->sum('amount_pesewas');
        $paidOff = -(int) $entries->where('amount_pesewas', '<', 0)->sum('amount_pesewas');

        $unpaidCharges = [];
        $charges = $entries->where('type', CreditEntryType::Charge)->sortBy([['due_on', 'asc'], ['id', 'asc']]);
        foreach ($charges as $charge) {
            $cleared = min($paidOff, $charge->amount_pesewas);
            $paidOff -= $cleared;
            if ($cleared < $charge->amount_pesewas) {
                // A-65: being due today is not late.
                $unpaidCharges[] = new UnpaidCharge($charge, $charge->amount_pesewas - $cleared, $charge->due_on->lt($today));
            }
        }

        $nextUnpaid = $unpaidCharges[0] ?? null;

        return new CreditSummary(
            balancePesewas: $balance,
            nextDueOn: $nextUnpaid?->charge->due_on,
            overdue: $nextUnpaid !== null && $nextUnpaid->overdue,
            unpaidCharges: $unpaidCharges,
        );
    }

    /**
     * The balance, read under a lock on the distributor's entries, so two repayments recorded
     * at once can't both fit under the same balance.
     */
    private function lockedBalance(string $distributorId): int
    {
        return (int) CreditEntry::where('distributor_id', $distributorId)->lockForUpdate()->get(['amount_pesewas'])->sum('amount_pesewas');
    }

    /**
     * @throws ValidationException
     */
    private function currentUnitCost(): int
    {
        return PriceSetting::current()->unit_cost_pesewas
            ?? throw ValidationException::withMessages([
                'unit_cost_pesewas' => 'Set the unit cost in price settings before stock can be charged.',
            ]);
    }
}
