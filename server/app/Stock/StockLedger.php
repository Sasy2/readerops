<?php

namespace App\Stock;

use App\Enums\StockMovementType;
use App\Models\DistributorStock;
use App\Models\StockMovement;
use App\Models\StoreStock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place stock quantities change. Each change and its stock_movements row are written
 * in one transaction, so a balance never moves without the movement that explains it.
 */
class StockLedger
{
    /**
     * A-18: record stock that arrived at Eyecon's store, one movement per lens power.
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $items
     * @param  string|null  $note  e.g. the supplier's delivery reference
     * @return list<StockMovement> the movements written, in the order given
     */
    public function receive(array $items, ?string $note = null): array
    {
        return DB::transaction(fn (): array => array_map(
            fn (array $item): StockMovement => $this->changeStore($item['lens_power'], $item['quantity'], StockMovementType::Received, $note),
            $items,
        ));
    }

    /**
     * A-26: a distributor brings stock back to the store. Two movements per lens power: the
     * pairs leave the distributor and arrive in the store, so both balances can be explained.
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $items
     * @return list<StockMovement> per item: the distributor's movement, then the store's
     *
     * @throws ValidationException on `items.N.quantity` when the distributor holds fewer pairs
     */
    public function returnToStore(string $distributorId, array $items, ?string $note = null): array
    {
        return DB::transaction(function () use ($distributorId, $items, $note): array {
            $this->ensureEnough($items, fn (string $lensPower): int => $this->lockDistributorStock($distributorId, $lensPower)?->quantity ?? 0, 'The distributor');

            $movements = [];
            foreach ($items as $item) {
                $movements[] = $this->changeDistributor($distributorId, $item['lens_power'], -$item['quantity'], StockMovementType::Returned, $note);
                $movements[] = $this->changeStore($item['lens_power'], $item['quantity'], StockMovementType::Returned, $note);
            }

            return $movements;
        });
    }

    /**
     * A-21: pairs a distributor confirmed receiving leave the store and join their stock. Two
     * movements per lens power, so both balances can be explained. Lines of 0 pairs move
     * nothing and write no movement.
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $items
     * @param  string  $errorKey  sprintf format for the field a shortage is reported on
     * @return list<StockMovement> per moved item: the store's movement, then the distributor's
     *
     * @throws ValidationException when the store holds fewer pairs than a line moves
     */
    public function moveToDistributor(string $distributorId, array $items, ?string $note = null, string $errorKey = 'items.%d.quantity'): array
    {
        return DB::transaction(function () use ($distributorId, $items, $note, $errorKey): array {
            $this->ensureEnough($items, fn (string $lensPower): int => StoreStock::where('lens_power', $lensPower)->lockForUpdate()->value('quantity') ?? 0, 'The store', $errorKey);

            $movements = [];
            foreach ($items as $item) {
                if ($item['quantity'] === 0) {
                    continue;
                }
                $movements[] = $this->changeStore($item['lens_power'], -$item['quantity'], StockMovementType::Allocated, $note);
                $movements[] = $this->changeDistributor($distributorId, $item['lens_power'], $item['quantity'], StockMovementType::Allocated, $note);
            }

            return $movements;
        });
    }

    /**
     * A-27: pairs that are lost, broken or stolen leave the books, from a distributor's stock
     * or from the store (null distributor). The reason is required and kept on the movement.
     * It doesn't change what a distributor owes: stock in their care stays theirs to pay for,
     * and Eyecon's own losses are written off from the store (#27).
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $items
     * @return list<StockMovement> one per item
     *
     * @throws ValidationException on `items.N.quantity` when fewer pairs are held
     */
    public function writeOff(?string $distributorId, array $items, string $reason): array
    {
        return DB::transaction(function () use ($distributorId, $items, $reason): array {
            $held = $distributorId === null
                ? fn (string $lensPower): int => StoreStock::where('lens_power', $lensPower)->lockForUpdate()->value('quantity') ?? 0
                : fn (string $lensPower): int => $this->lockDistributorStock($distributorId, $lensPower)?->quantity ?? 0;
            $this->ensureEnough($items, $held, $distributorId === null ? 'The store' : 'The distributor');

            return array_map(
                fn (array $item): StockMovement => $distributorId === null
                    ? $this->changeStore($item['lens_power'], -$item['quantity'], StockMovementType::WrittenOff, $reason)
                    : $this->changeDistributor($distributorId, $item['lens_power'], -$item['quantity'], StockMovementType::WrittenOff, $reason),
                $items,
            );
        });
    }

    /**
     * D-27, D-28: one pair of a lens power leaves the distributor's stock in a sale. Only a
     * power they hold can be sold.
     *
     * @param  string  $note  the sale's id, so the movement can be traced to it
     *
     * @throws ValidationException on `sold_power` when the distributor holds none of this power
     */
    public function sell(string $distributorId, float|string $lensPower, string $note): StockMovement
    {
        return DB::transaction(function () use ($distributorId, $lensPower, $note): StockMovement {
            $this->ensureEnough(
                [['lens_power' => $lensPower, 'quantity' => 1]],
                fn (string $power): int => $this->lockDistributorStock($distributorId, $power)?->quantity ?? 0,
                'Your stock',
                'sold_power',
            );

            return $this->changeDistributor($distributorId, $lensPower, -1, StockMovementType::Sold, $note);
        });
    }

    /**
     * Refuse the whole change if any line takes more pairs than are held, so a count never goes
     * below zero. Rows are locked by $held, so nothing changes between the check and the write.
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $items
     * @param  callable(string): int  $held  pairs held of a lens power ("2.25")
     * @param  string  $errorKey  sprintf format for the field an error is reported on
     *
     * @throws ValidationException
     */
    private function ensureEnough(array $items, callable $held, string $holder, string $errorKey = 'items.%d.quantity'): void
    {
        $errors = [];
        foreach ($items as $position => $item) {
            $available = $held($this->lensPowerKey($item['lens_power']));
            if ($item['quantity'] > $available) {
                $errors[sprintf($errorKey, $position)] = "$holder holds only $available pairs of this power.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function changeStore(float|string $lensPower, int $quantity, StockMovementType $type, ?string $note): StockMovement
    {
        // Lock the row so two changes recorded at once can't overwrite each other's count.
        $stock = StoreStock::where('lens_power', $this->lensPowerKey($lensPower))->lockForUpdate()->first()
            ?? new StoreStock(['lens_power' => $lensPower]);

        $stock->quantity += $quantity;
        $stock->save();

        return $this->record($type, $lensPower, $quantity, null, $note);
    }

    private function changeDistributor(string $distributorId, float|string $lensPower, int $quantity, StockMovementType $type, ?string $note): StockMovement
    {
        $stock = $this->lockDistributorStock($distributorId, $this->lensPowerKey($lensPower))
            ?? new DistributorStock(['distributor_id' => $distributorId, 'lens_power' => $lensPower]);

        $stock->quantity += $quantity;
        $stock->save();

        return $this->record($type, $lensPower, $quantity, $distributorId, $note);
    }

    private function lockDistributorStock(string $distributorId, string $lensPower): ?DistributorStock
    {
        return DistributorStock::where('distributor_id', $distributorId)
            ->where('lens_power', $lensPower)
            ->lockForUpdate()
            ->first();
    }

    private function record(StockMovementType $type, float|string $lensPower, int $quantity, ?string $distributorId, ?string $note): StockMovement
    {
        return StockMovement::create([
            'type' => $type,
            'lens_power' => $lensPower,
            'quantity' => $quantity,
            'distributor_id' => $distributorId,
            'user_id' => Auth::id(),
            'note' => $note,
        ]);
    }

    /**
     * Lens powers are stored with two decimals ("2.00"); compare in that form.
     */
    private function lensPowerKey(float|string $lensPower): string
    {
        return number_format((float) $lensPower, 2, '.', '');
    }
}
