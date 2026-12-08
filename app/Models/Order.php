<?php

namespace App\Models;

use App\Models\CapacityConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'order_number',
        'customer_name',
        'customer_phone',
        'whatsapp_order_id',
        'profile_picture_url',
        'profile_photo_path',
        'quantity',
        'product_type',
        'order_date',
        'delivery_date',
        'priority',
        'stage',
        'design_subphase',
        'pipeline',
        'status',
        'details',
        'notes',
        'created_by',
        // Delivery fields (set by pipeline manager before handover)
        'delivery_method',
        'delivery_details',
        'challan_number',
        'delivered_by',
    ];

    // ──────────────────────────────────────────────
    // Casts
    // ──────────────────────────────────────────────

    protected function casts(): array
    {
        return [
            'order_date'    => 'date',
            'delivery_date' => 'date',
            'quantity'      => 'integer',
            'pipeline'      => 'array',
        ];
    }

    // ──────────────────────────────────────────────
    // Accessors / computed properties
    // ──────────────────────────────────────────────

    /**
     * Resolve the best available photo URL for the avatar.
     *
     * Priority: directly-uploaded file > CDN/Facebook URL > null.
     * This means views never need to know which method was used —
     * they just pass $order->photo_url to x-order-avatar.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if ($this->profile_photo_path) {
            return '/storage/' . $this->profile_photo_path;
        }

        return $this->profile_picture_url ?: null;
    }

    /**
     * Human-readable product type label.
     */
    public function getProductTypeLabelAttribute(): string
    {
        return CapacityConfig::productTypes()[$this->product_type] ?? ucfirst($this->product_type);
    }

    /**
     * Generate short text initials from the customer name for the avatar fallback.
     * Algorithm: first letter of each word; if a "word" is purely numeric, keep
     * the whole number. Result is uppercased and capped at 5 characters.
     * e.g. "Ashad ord 23"  → "AO23"
     *      "FC United"     → "FCU"
     *      "Ali"           → "AL"
     */
    public function getAvatarInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->customer_name));
        $initials = '';

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
            // If the word is purely digits, append the whole number
            if (ctype_digit($word)) {
                $initials .= $word;
            } else {
                $initials .= mb_substr($word, 0, 1);
            }
        }

        return mb_strtoupper(mb_substr($initials, 0, 5));
    }

    /**
     * True when delivery_date is strictly before today and order is not yet delivered.
     * An order due today is not considered late.
     */
    public function getIsLateAttribute(): bool
    {
        return $this->delivery_date->copy()->startOfDay()->lt(now()->startOfDay())
            && $this->stage !== 'delivered';
    }

    /**
     * Human-readable delivery method label.
     */
    public function getDeliveryMethodLabelAttribute(): string
    {
        return match ($this->delivery_method) {
            'pathao'           => 'Pathao',
            'company_delivery' => 'Company Delivery',
            'bus_ma_haldine'   => 'Bus Ma Haldine',
            'customer_pickup'  => 'Customer Pickup',
            'ncm'              => 'NCM',
            default            => $this->delivery_method ? ucfirst($this->delivery_method) : '—',
        };
    }

    /**
     * Delivery priority automatically derived from delivery_date proximity.
     * urgent  = due today or overdue
     * high    = due within 1 day
     * normal  = due in 2+ days
     */
    public function getDeliveryPriorityAttribute(): string
    {
        $days = (int) now()->startOfDay()->diffInDays($this->delivery_date, false);

        if ($days <= 0) return 'urgent';
        if ($days === 1) return 'high';
        return 'normal';
    }

    public function getDeliveryPriorityBadgeAttribute(): string
    {
        return match ($this->delivery_priority) {
            'urgent' => 'danger',
            'high'   => 'warning',
            default  => 'secondary',
        };
    }

    /**
     * Human-readable stage label.
     */
    public function getStageLabelAttribute(): string
    {
        return match ($this->stage) {
            'design'    => 'Design',
            'print'     => 'Print',
            'sew'       => 'Sew',
            'ready'     => 'Ready for Delivery',
            'delivered' => 'Delivered',
            default     => ucfirst($this->stage),
        };
    }

    /**
     * Human-readable design sub-phase label (only meaningful while stage = design).
     */
    public function getDesignSubphaseLabelAttribute(): string
    {
        return match ($this->design_subphase) {
            'confirmation' => 'Awaiting Confirmation',
            'print_files'  => 'Print Files',
            default        => '',
        };
    }

    /**
     * Badge colour class (Bootstrap) for priority.
     */
    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'rush'     => 'warning',
            'critical' => 'danger',
            default    => 'secondary',
        };
    }

    /**
     * Badge colour class (Bootstrap) for status.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending'     => 'secondary',
            'in_progress' => 'primary',
            'completed'   => 'success',
            'on_hold'     => 'warning',
            'cancelled'   => 'danger',
            default       => 'light',
        };
    }

    /**
     * The timestamp when the order was actually delivered (stage set to 'delivered').
     * Returns null if not yet delivered.
     */
    public function getDeliveredAtAttribute(): ?\Illuminate\Support\Carbon
    {
        $log = $this->stageLogs->first(fn ($l) => $l->to_stage === 'delivered');

        return $log?->created_at;
    }

    /**
     * True when the order was delivered but after its promised delivery_date.
     */
    public function getWasDeliveredLateAttribute(): bool
    {
        if ($this->stage !== 'delivered' || ! $this->delivered_at) {
            return false;
        }

        return $this->delivered_at->copy()->startOfDay()
            ->gt($this->delivery_date->copy()->startOfDay());
    }

    /**
     * How many days late the delivery was (0 if on time or not yet delivered).
     */
    public function getDaysDeliveredLateAttribute(): int
    {
        if (! $this->was_delivered_late) {
            return 0;
        }

        return (int) $this->delivery_date->copy()->startOfDay()
            ->diffInDays($this->delivered_at->copy()->startOfDay());
    }

    /**
     * Days remaining until delivery (negative = overdue).
     */
    public function getDaysRemainingAttribute(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->delivery_date, false);
    }

    // ──────────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────────

    /** Orders currently in a given department stage. */
    public function scopeInStage($query, string $stage)
    {
        return $query->where('stage', $stage);
    }

    /** Active (not cancelled/delivered) orders. */
    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['cancelled'])
                     ->where('stage', '!=', 'delivered');
    }

    /** Rush and critical orders — always floated to top. */
    public function scopeRush($query)
    {
        return $query->whereIn('priority', ['rush', 'critical']);
    }

    /** Orders past their delivery date that are not yet delivered. */
    public function scopeLate($query)
    {
        return $query->where('delivery_date', '<', now()->toDateString())
                     ->where('stage', '!=', 'delivered');
    }

    /**
     * Standard priority sort: critical → rush → normal, then earliest delivery first.
     */
    public function scopePriorityOrdered($query)
    {
        return $query->orderByRaw("CASE priority WHEN 'critical' THEN 0 WHEN 'rush' THEN 1 ELSE 2 END")
                     ->orderBy('delivery_date');
    }

    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function bill(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Bill::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function players(): HasMany
    {
        return $this->hasMany(OrderPlayer::class)->orderBy('sort_order');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function productionSchedules(): HasMany
    {
        return $this->hasMany(ProductionSchedule::class);
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(OrderStageLog::class)->latest('created_at');
    }

    // ──────────────────────────────────────────────
    // Pipeline helpers
    // ──────────────────────────────────────────────

    /**
     * The ordered list of stages this order goes through.
     * Falls back to the full pipeline if the column is null (legacy rows).
     *
     * @return string[]
     */
    public function effectivePipeline(): array
    {
        return $this->pipeline ?? ['design', 'print', 'sew'];
    }

    /**
     * The stage that comes after $current in this order's pipeline.
     * Returns 'ready' when $current is the last production stage,
     * or null if $current is not in the pipeline at all.
     */
    public function nextStage(string $current): ?string
    {
        $stages = $this->effectivePipeline();
        $index  = array_search($current, $stages, true);

        if ($index === false) {
            return null;
        }

        // If there is a next stage in the pipeline, return it; otherwise 'ready'.
        return $stages[$index + 1] ?? 'ready';
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    /** Schedule slot for a specific department. */
    public function scheduleFor(string $department): ?ProductionSchedule
    {
        return $this->productionSchedules
            ->firstWhere('department', $department);
    }

    // ──────────────────────────────────────────────
    // Booted / lifecycle hooks
    // ──────────────────────────────────────────────

    /**
     * Auto-generate order number: ORD-YYYYMM-XXXX
     * Called before the model is created.
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            // New orders always enter design at the confirmation sub-phase.
            if ($order->stage === 'design' && empty($order->design_subphase)) {
                $order->design_subphase = 'confirmation';
            }

            if (empty($order->order_number)) {
                // Lock the last order row for this prefix so concurrent inserts
                // wait in line instead of racing to read the same sequence number.
                $prefix = 'ORD-' . now()->format('Ym') . '-';

                \Illuminate\Support\Facades\DB::transaction(function () use ($order, $prefix) {
                    $last = static::withTrashed()
                        ->where('order_number', 'like', $prefix . '%')
                        ->lockForUpdate()
                        ->orderByDesc('id')
                        ->value('order_number');

                    $sequence = $last
                        ? ((int) substr($last, -4)) + 1
                        : 1;

                    $order->order_number = $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
                });
            }
        });
    }
}
