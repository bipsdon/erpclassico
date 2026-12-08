<?php

namespace App\Services\Scheduling\DTOs;

use App\Models\CapacityConfig;
use App\Models\Order;

/**
 * Represents a single order's slot in a department's daily queue.
 *
 * Immutable value object — constructed by the scheduler, consumed by views/tests.
 */
final class ScheduledOrderDTO
{
    public const STATUS_GREEN  = 'green';
    public const STATUS_YELLOW = 'yellow';
    public const STATUS_RED    = 'red';

    public function __construct(
        public readonly int     $orderId,
        public readonly string  $orderNumber,
        public readonly string  $customerName,
        public readonly ?string $whatsappOrderId,
        public readonly ?string $profilePictureUrl,
        public readonly ?string $profilePhotoPath,
        public readonly string  $avatarInitials,
        public readonly int     $quantity,
        public readonly string  $productType,
        public readonly string  $productTypeLabel,
        public readonly string  $deliveryDate,
        public readonly string  $priority,
        public readonly string  $orderStatus,       // pending | in_progress | completed | on_hold | cancelled
        public readonly string  $department,
        public readonly string  $scheduledDate,
        public readonly bool    $isOvertime,
        public readonly int     $daysUntilDelivery,
        public readonly string  $healthStatus,
        public readonly bool    $isLate,
        public readonly float   $dayFraction,
        public readonly ?int    $queuePosition = null,
        // Brief / spec indicators (used by designer queue)
        public readonly int     $attachmentsCount = 0,
        public readonly bool    $hasNotes = false,
        public readonly bool    $hasDetails = false,
        // Design sub-phase (confirmation | print_files) — only for design dept
        public readonly ?string $designSubphase = null,
    ) {}

    public static function fromOrder(
        Order  $order,
        string $department,
        string $scheduledDate,
        bool   $isOvertime,
        ?int   $queuePosition = null,
    ): self {
        $days = (int) now()->startOfDay()
            ->diffInDays(\Illuminate\Support\Carbon::parse($order->delivery_date), false);

        $rate       = CapacityConfig::rateFor($department, $order->product_type);
        $dayFraction = $rate > 0 ? $order->quantity / $rate : 0.0;

        return new self(
            orderId:            $order->id,
            orderNumber:        $order->order_number,
            customerName:       $order->customer_name,
            whatsappOrderId:    $order->whatsapp_order_id,
            profilePictureUrl:  $order->profile_picture_url,
            profilePhotoPath:   $order->profile_photo_path,
            avatarInitials:     $order->avatar_initials,
            quantity:           $order->quantity,
            productType:        $order->product_type,
            productTypeLabel:   $order->product_type_label,
            deliveryDate:       $order->delivery_date->toDateString(),
            priority:           $order->priority,
            orderStatus:        $order->status,
            department:         $department,
            scheduledDate:      $scheduledDate,
            isOvertime:         $isOvertime,
            daysUntilDelivery:  $days,
            healthStatus:       self::deriveHealth($order->priority, $days),
            isLate:             $days < 0 && $order->stage !== 'delivered',
            dayFraction:        $dayFraction,
            queuePosition:      $queuePosition,
            attachmentsCount:   (int) ($order->attachments_count ?? $order->attachments->count()),
            hasNotes:           ! empty($order->notes),
            hasDetails:         ! empty($order->details),
            designSubphase:     $department === 'design' ? $order->design_subphase : null,
        );
    }

    private static function deriveHealth(string $priority, int $daysRemaining): string
    {
        if ($priority === 'critical') {
            return self::STATUS_RED;
        }

        if ($priority === 'rush') {
            return $daysRemaining <= 1 ? self::STATUS_RED : self::STATUS_YELLOW;
        }

        return match (true) {
            $daysRemaining >= 2 => self::STATUS_GREEN,
            $daysRemaining === 1 => self::STATUS_YELLOW,
            default              => self::STATUS_RED,
        };
    }

    public function healthBadge(): string
    {
        return match ($this->healthStatus) {
            self::STATUS_GREEN  => 'success',
            self::STATUS_YELLOW => 'warning',
            self::STATUS_RED    => 'danger',
        };
    }

    public function priorityBadge(): string
    {
        return match ($this->priority) {
            'critical' => 'danger',
            'rush'     => 'warning',
            default    => 'secondary',
        };
    }

    public function isPinned(): bool
    {
        return $this->queuePosition !== null;
    }

    /**
     * Best available photo URL: uploaded file takes priority over CDN URL.
     */
    public function photoUrl(): ?string
    {
        if ($this->profilePhotoPath) {
            return '/storage/' . $this->profilePhotoPath;
        }

        return $this->profilePictureUrl ?: null;
    }

    /**
     * True when this design order has neither attachments nor a spec written —
     * the designer has nothing to work from.
     */
    public function isMissingBrief(): bool
    {
        return $this->attachmentsCount === 0 && ! $this->hasDetails;
    }

    /**
     * Design sub-phase display label.
     */
    public function designSubphaseLabel(): string
    {
        return match ($this->designSubphase) {
            'confirmation' => 'Awaiting Confirmation',
            'print_files'  => 'Print Files',
            default        => '',
        };
    }

    /**
     * What the "done" button means for this design order right now.
     */
    public function designDoneButtonLabel(): string
    {
        return $this->designSubphase === 'print_files'
            ? 'Print Files Done'
            : 'Confirmation Done';
    }

    /**
     * Human-readable urgency string for worker dashboards.
     * e.g. "Due today", "Due tomorrow", "3 days left", "2 days LATE"
     */
    public function urgencyLabel(): string
    {
        if ($this->daysUntilDelivery < 0) {
            return abs($this->daysUntilDelivery) . 'd LATE';
        }
        return match ($this->daysUntilDelivery) {
            0       => 'Due today',
            1       => 'Due tomorrow',
            default => $this->daysUntilDelivery . ' days left',
        };
    }

    public function urgencyColour(): string
    {
        if ($this->daysUntilDelivery < 0) return 'danger';
        return match ($this->daysUntilDelivery) {
            0       => 'danger',
            1       => 'warning',
            default => 'success',
        };
    }

    /**
     * Percentage of one working day this single order consumes (rounded, no cap).
     */
    public function dayPercent(): int
    {
        return (int) round($this->dayFraction * 100);
    }
}
