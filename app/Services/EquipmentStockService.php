<?php

namespace App\Services;

use App\Models\BookingEquipment;
use App\Models\EquipmentItem;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use Illuminate\Support\Facades\DB;

class EquipmentStockService
{
    /**
     * R6. Equipment: reserved quantity = SUM(booking_equipment.quantity) for the same equipment_item_id
     * over room bookings with the same event_date, overlapping time, and request status PENDING or APPROVED.
     * Available = total_stock - reserved. Uses lockForUpdate on equipment_items when in transaction.
     */
    public function getAvailableStock(EquipmentItem $equipmentItem, string $eventDate, string $startTime, string $endTime, ?int $ignoreRequestId = null): int
    {
        if (DB::transactionLevel() > 0) {
            $locked = EquipmentItem::where('id', $equipmentItem->id)->lockForUpdate()->first();
            if ($locked) {
                $equipmentItem = $locked;
            }
        }

        $formattedStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $formattedEnd = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        $query = BookingEquipment::where('equipment_item_id', $equipmentItem->id)
            ->whereHas('roomBooking', function ($q) use ($eventDate, $formattedStart, $formattedEnd, $ignoreRequestId) {
                $q->whereDate('event_date', $eventDate)
                    ->whereHas('request', function ($rq) {
                        $rq->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]);
                    })
                    ->where('start_time', '<', $formattedEnd)
                    ->where('end_time', '>', $formattedStart);

                if ($ignoreRequestId) {
                    $q->where('request_id', '!=', $ignoreRequestId);
                }
            });

        $reserved = (int) $query->sum('quantity');

        return max(0, (int) $equipmentItem->total_stock - $reserved);
    }

    public function checkStockSufficiency(array $requestedEquipment, string $eventDate, string $startTime, string $endTime, ?int $ignoreRequestId = null): bool
    {
        foreach ($requestedEquipment as $item) {
            $qty = (int) ($item['quantity'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $equipmentItem = DB::transactionLevel() > 0
                ? EquipmentItem::where('id', $item['id'] ?? null)->lockForUpdate()->first()
                : EquipmentItem::find($item['id'] ?? null);

            if (! $equipmentItem) {
                return false;
            }

            $available = $this->getAvailableStock($equipmentItem, $eventDate, $startTime, $endTime, $ignoreRequestId);
            if ($qty > $available) {
                return false;
            }
        }

        return true;
    }

    public function holdEquipmentForBooking(RoomBooking $booking, array $equipment): void
    {
        $runner = function () use ($booking, $equipment): void {
            foreach ($equipment as $item) {
                $itemId = $item['id'] ?? null;
                $qty = (int) ($item['quantity'] ?? 0);
                $location = $item['usage_location'] ?? ($booking->room?->name ?? 'Booked Room');

                if ($itemId && $qty > 0) {
                    EquipmentItem::where('id', $itemId)->lockForUpdate()->firstOrFail();

                    BookingEquipment::create([
                        'request_id' => $booking->request_id,
                        'equipment_item_id' => $itemId,
                        'quantity' => $qty,
                        'usage_location' => $location,
                    ]);
                }
            }
        };

        if (DB::transactionLevel() > 0) {
            $runner();
            return;
        }

        DB::transaction($runner);
    }
}
