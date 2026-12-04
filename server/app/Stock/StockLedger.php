<?php

namespace App\Stock;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use App\Models\StoreStock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            fn (array $item): StockMovement => $this->addToStore($item['lens_power'], $item['quantity'], $note),
            $items,
        ));
    }

    private function addToStore(float|string $lensPower, int $quantity, ?string $note): StockMovement
    {
        // Lock the row so two deliveries recorded at once can't overwrite each other's count.
        $stock = StoreStock::where('lens_power', $lensPower)->lockForUpdate()->first()
            ?? new StoreStock(['lens_power' => $lensPower]);

        $stock->quantity += $quantity;
        $stock->save();

        return StockMovement::create([
            'type' => StockMovementType::Received,
            'lens_power' => $lensPower,
            'quantity' => $quantity,
            'distributor_id' => null,
            'user_id' => Auth::id(),
            'note' => $note,
        ]);
    }
}
