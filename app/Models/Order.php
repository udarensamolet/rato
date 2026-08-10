<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\SourcePlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * A manually recorded order.
 *
 * Created only in the admin panel, after a customer has contacted PATO by
 * message or phone. The public site has no write path to this model.
 */
class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_contact',
        'source_platform',
        'product_id',
        'color_id',
        'quantity',
        'price',
        'status',
        'deadline',
        'delivery_method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'source_platform' => SourcePlatform::class,
            'status' => OrderStatus::class,
            'quantity' => 'integer',
            'price' => 'decimal:2',
            'deadline' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $order->order_number ??= static::generateOrderNumber();
            $order->status ??= OrderStatus::New;
        });
    }

    /**
     * Next order number for the current year, e.g. PATO-2026-000001.
     *
     * The row lock makes concurrent admin saves safe on MySQL; it is a no-op
     * on SQLite, which is only used by the test suite.
     */
    public static function generateOrderNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $prefix = sprintf('PATO-%d-', $year);

        return DB::transaction(function () use ($prefix): string {
            $latest = static::query()
                ->where('order_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->max('order_number');

            $sequence = $latest
                ? ((int) substr($latest, strlen($prefix))) + 1
                : 1;

            return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }
}
