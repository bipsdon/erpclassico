<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStageLog;
use App\Models\PipelineNotification;
use App\Models\ProductionSchedule;
use App\Services\Scheduling\SchedulingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ProductionController extends Controller
{
    /**
     * Which role is authorised to complete each department stage.
     * Pipeline manager can complete any stage.
     */
    private const STAGE_ROLES = [
        'design' => 'designer',
        'print'  => 'printing_manager',
        'sew'    => 'sewing_manager',
    ];

    /**
     * Valid department values accepted by routes.
     */
    private const VALID_DEPARTMENTS = ['design', 'print', 'sew'];

    /**
     * Which role receives a notification when an order enters a stage.
     */
    private const STAGE_NOTIFY = [
        'print' => 'printing_manager',
        'sew'   => 'sewing_manager',
    ];

    public function __construct(private readonly SchedulingService $scheduler) {}

    // ──────────────────────────────────────────────
    // Complete a department stage → advance to next
    // Route: PATCH /production/{department}/{orderId}/complete
    // ──────────────────────────────────────────────

    public function complete(string $department, int $orderId): RedirectResponse
    {
        // #12 — validate dept string before touching the DB
        abort_unless(in_array($department, self::VALID_DEPARTMENTS, true), 404);

        $order = Order::findOrFail($orderId);

        // Fix #1: Enforce per-department role authorisation.
        // Only the department's own role (or pipeline manager) may complete it.
        $user            = auth()->user();
        $allowedRole     = self::STAGE_ROLES[$department] ?? null;

        if (! $user->isPipelineManager() && $user->role !== $allowedRole) {
            abort(403, "Only a {$allowedRole} or pipeline manager can complete the {$department} stage.");
        }

        if ($order->stage !== $department) {
            return back()->with('error', 'This order is not currently in the ' . ucfirst($department) . ' stage.');
        }

        // ── Design has two sub-phases ─────────────────────────
        // confirmation → print_files → (then) stage advances to print.
        // When the designer completes the FIRST sub-phase, we only advance
        // the sub-phase — the order stays in design until print files are done.
        if ($department === 'design' && $order->design_subphase === 'confirmation') {
            $ref = $order->whatsapp_order_id ?? $order->order_number;

            DB::transaction(function () use ($order) {
                $fromStatus = $order->status;

                $order->update(['design_subphase' => 'print_files']);

                OrderStageLog::create([
                    'order_id'    => $order->id,
                    'from_stage'  => 'design',
                    'to_stage'    => 'design',
                    'from_status' => $fromStatus,
                    'to_status'   => $fromStatus,
                    'changed_by'  => auth()->id(),
                    'notes'       => 'Design confirmed — now awaiting print files. '
                                  . '(Design sub-phase: confirmation → print files)',
                ]);
            });

            return back()->with('success',
                "Order {$ref} — design confirmed. Next step: prepare print files, "
                . "then mark Print Files Done to send it to Printing."
            );
        }

        // If we get here for design, design_subphase is 'print_files' (or null
        // for legacy rows) → run the FULL completion which advances to print.

        $nextStage = $order->nextStage($department);

        if ($nextStage === null) {
            return back()->with('error', 'Invalid department for this order\'s pipeline.');
        }

        // Fix #2: Keep the DB transaction lean — only mutations that must be atomic.
        // rebuildSchedules runs AFTER commit so a rebuild failure can't roll back
        // the stage completion.
        DB::transaction(function () use ($order, $department, $nextStage) {
            ProductionSchedule::where('order_id', $order->id)
                ->where('department', $department)
                ->update([
                    'completed_at' => now(),
                    'completed_by' => auth()->id(),
                ]);

            $fromStage  = $order->stage;
            $fromStatus = $order->status;

            $order->update([
                'stage'  => $nextStage,
                'status' => $nextStage === 'ready' ? 'completed' : 'in_progress',
            ]);

            OrderStageLog::create([
                'order_id'    => $order->id,
                'from_stage'  => $fromStage,
                'to_stage'    => $nextStage,
                'from_status' => $fromStatus,
                'to_status'   => $nextStage === 'ready' ? 'completed' : 'in_progress',
                'changed_by'  => auth()->id(),
                'notes'       => $department === 'design'
                    ? 'Print files done — design stage completed.'
                    : ucfirst($department) . ' stage completed.',
            ]);

            $this->notifyNextStage($order, $department, $nextStage);
        });

        // Rebuild schedules outside the transaction — a failure here won't
        // undo the stage completion, it will just show stale schedule data.
        SchedulingService::clearScheduleCache();
        $this->scheduler->rebuildSchedules();

        $ref = $order->whatsapp_order_id ?? $order->order_number;

        return back()->with('success',
            "Order {$ref} marked complete in " . ucfirst($department) . ". "
            . "Advanced to: " . ucfirst($nextStage) . "."
        );
    }

    // ──────────────────────────────────────────────
    // Mark order as "In Progress" in current stage
    // Route: PATCH /production/{department}/{orderId}/start
    // ──────────────────────────────────────────────

    public function start(string $department, int $orderId): RedirectResponse
    {
        abort_unless(in_array($department, self::VALID_DEPARTMENTS, true), 404);

        $order       = Order::findOrFail($orderId);
        $user        = auth()->user();
        $allowedRole = self::STAGE_ROLES[$department] ?? null;

        if (! $user->isPipelineManager() && $user->role !== $allowedRole) {
            abort(403, "Only a {$allowedRole} or pipeline manager can update the {$department} stage.");
        }

        if ($order->stage !== $department) {
            return back()->with('error', 'This order is not currently in the ' . ucfirst($department) . ' stage.');
        }

        if ($order->status === 'in_progress') {
            return back()->with('error', 'Order is already marked as in progress.');
        }

        DB::transaction(function () use ($order, $department) {
            $fromStatus = $order->status;
            $order->update(['status' => 'in_progress']);

            OrderStageLog::create([
                'order_id'    => $order->id,
                'from_stage'  => $department,
                'to_stage'    => $department,
                'from_status' => $fromStatus,
                'to_status'   => 'in_progress',
                'changed_by'  => auth()->id(),
                'notes'       => ucfirst($department) . ' stage started.',
            ]);
        });

        return back()->with('success', "Order " . ($order->whatsapp_order_id ?? $order->order_number) . " marked as in progress.");
    }

    // ──────────────────────────────────────────────
    // Mark order as Delivered
    // Route: PATCH /production/{order}/deliver
    // ──────────────────────────────────────────────

    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $user = auth()->user();

        abort_unless(
            $user->isPipelineManager() || $user->isDeliveryIncharge(),
            403,
            'Only pipeline managers or delivery incharge can mark orders as delivered.'
        );

        if ($order->stage !== 'ready') {
            return back()->with('error', 'Order must be in Ready stage before it can be marked as delivered.');
        }

        // Delivery Incharge must have a challan number — either already saved or
        // submitted right now. If neither exists, validation will fail.
        if ($user->isDeliveryIncharge() && ! $order->challan_number) {
            $request->validate([
                'challan_number' => ['required', 'string', 'min:1', 'max:100'],
            ], [
                'challan_number.required' => 'A Challan Number is required to mark this order as delivered.',
            ]);
        }

        DB::transaction(function () use ($request, $order, $user) {
            $updateData = [
                'stage'        => 'delivered',
                'status'       => 'completed',
                'delivered_by' => $user->id,
            ];

            // Use newly submitted challan, or keep the already-saved one
            if ($request->filled('challan_number')) {
                $updateData['challan_number'] = $request->input('challan_number');
            }

            $order->update($updateData);

            $challanNote = $order->fresh()->challan_number
                ? ' Challan: ' . $order->fresh()->challan_number
                : '';

            OrderStageLog::create([
                'order_id'    => $order->id,
                'from_stage'  => 'ready',
                'to_stage'    => 'delivered',
                'from_status' => 'completed',
                'to_status'   => 'completed',
                'changed_by'  => $user->id,
                'notes'       => 'Order delivered to customer.' . $challanNote,
            ]);
        });

        $ref = $order->whatsapp_order_id ?? $order->order_number;

        return redirect()->back()
            ->with('success', "Order {$ref} marked as delivered.");
    }

    // ──────────────────────────────────────────────
    // Save Challan Number independently
    // Route: PATCH /production/{order}/save-challan
    // ──────────────────────────────────────────────

    public function saveChallan(Request $request, Order $order): RedirectResponse
    {
        $user = auth()->user();

        abort_unless(
            $user->isPipelineManager() || $user->isDeliveryIncharge(),
            403
        );

        if (! in_array($order->stage, ['ready', 'delivered'])) {
            return back()->with('error', 'Challan can only be saved for orders that are ready or delivered.');
        }

        $request->validate([
            'challan_number' => ['required', 'string', 'min:1', 'max:100'],
        ]);

        $order->update(['challan_number' => $request->input('challan_number')]);

        $ref = $order->whatsapp_order_id ?? $order->order_number;

        return back()->with('success', "Challan number saved for order {$ref}.");
    }

    // ──────────────────────────────────────────────
    // PM queue position override — all departments
    // Route: PATCH /production/{department}/{order}/reorder
    // ──────────────────────────────────────────────

    public function reorder(Request $request, string $department, Order $order): RedirectResponse
    {
        abort_unless(in_array($department, self::VALID_DEPARTMENTS, true), 404);
        abort_unless(auth()->user()->isPipelineManager(), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:pin_top,unpin,move_up,move_down'],
        ]);

        // For design (uncapped), a ProductionSchedule row may not exist yet.
        // Create it on-the-fly so pinning always works.
        $schedule = \App\Models\ProductionSchedule::firstOrCreate(
            ['order_id' => $order->id, 'department' => $department],
            [
                'scheduled_date'     => now()->toDateString(),
                'quantity_scheduled' => $order->quantity,
                'is_overtime'        => false,
                'queue_position'     => null,
            ]
        );

        switch ($validated['action']) {
            case 'pin_top':
                \App\Models\ProductionSchedule::where('department', $department)
                    ->whereNotNull('queue_position')
                    ->where('order_id', '!=', $order->id)
                    ->increment('queue_position');
                $schedule->update(['queue_position' => 1]);
                break;

            case 'unpin':
                $schedule->update(['queue_position' => null]);
                break;

            case 'move_up':
                if ($schedule->queue_position === null) {
                    \App\Models\ProductionSchedule::where('department', $department)
                        ->whereNotNull('queue_position')
                        ->increment('queue_position');
                    $schedule->update(['queue_position' => 1]);
                } else {
                    $above = \App\Models\ProductionSchedule::where('department', $department)
                        ->whereNotNull('queue_position')
                        ->where('queue_position', '<', $schedule->queue_position)
                        ->orderByDesc('queue_position')
                        ->first();

                    if ($above) {
                        $temp = $above->queue_position;
                        $above->update(['queue_position' => $schedule->queue_position]);
                        $schedule->update(['queue_position' => $temp]);
                    }
                }
                break;

            case 'move_down':
                if ($schedule->queue_position !== null) {
                    $below = \App\Models\ProductionSchedule::where('department', $department)
                        ->whereNotNull('queue_position')
                        ->where('queue_position', '>', $schedule->queue_position)
                        ->orderBy('queue_position')
                        ->first();

                    if ($below) {
                        $temp = $below->queue_position;
                        $below->update(['queue_position' => $schedule->queue_position]);
                        $schedule->update(['queue_position' => $temp]);
                    } else {
                        $schedule->update(['queue_position' => null]);
                    }
                }
                break;
        }

        SchedulingService::clearScheduleCache();

        return back()->with('success', 'Queue order updated.');
    }

    // ──────────────────────────────────────────────
    // Set delivery info (method + details) — PM only
    // Route: PATCH /production/{order}/delivery-info
    // ──────────────────────────────────────────────

    public function setDeliveryInfo(Request $request, Order $order): RedirectResponse
    {
            abort_unless(auth()->user()->isPipelineManager(), 403, 'Only pipeline managers can set delivery info.');

        if (! in_array($order->stage, ['ready', 'delivered'])) {
            return back()->with('error', 'Delivery info can only be set for orders that are ready or delivered.');
        }

        $validated = $request->validate([
            'delivery_method'  => ['nullable', 'in:pathao,company_delivery,bus_ma_haldine,customer_pickup,ncm'],
            'delivery_details' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update($validated);

        return back()->with('success', 'Delivery information updated.');
    }

    // ──────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────

    private function notifyNextStage(Order $order, string $fromStage, string $nextStage): void
    {
        $stageLabels = [
            'design' => 'Design',
            'print'  => 'Printing',
            'sew'    => 'Sewing',
            'ready'  => 'Ready for Delivery',
        ];

        $fromLabel = $stageLabels[$fromStage] ?? ucfirst($fromStage);
        $nextLabel = $stageLabels[$nextStage] ?? ucfirst($nextStage);

        $ref = $order->whatsapp_order_id ?? $order->order_number;

        if ($nextStage === 'ready') {
            // Notify pipeline manager
            PipelineNotification::create([
                'sent_by'           => auth()->id(),
                'target_department' => 'pipeline_manager',
                'subject'           => "✅ Order {$ref} is Ready for Delivery",
                'message'           => "Order {$ref} for {$order->customer_name} has completed all "
                                     . "production stages and is ready for delivery.\n\n"
                                     . "Quantity: {$order->quantity} × {$order->product_type_label}\n"
                                     . "Delivery date: {$order->delivery_date->format('d M Y')}\n"
                                     . "Priority: " . ucfirst($order->priority),
            ]);
            // Also notify delivery incharge
            PipelineNotification::create([
                'sent_by'           => auth()->id(),
                'target_department' => 'delivery_incharge',
                'subject'           => "📦 Order {$ref} is Ready for Delivery",
                'message'           => "Order {$ref} for {$order->customer_name} has completed all "
                                     . "production stages and is ready for delivery.\n\n"
                                     . "Quantity: {$order->quantity} × {$order->product_type_label}\n"
                                     . "Delivery date: {$order->delivery_date->format('d M Y')}\n"
                                     . "Priority: " . ucfirst($order->priority),
            ]);
            return;
        }

        $targetRole = self::STAGE_NOTIFY[$nextStage] ?? null;

        if ($targetRole === null) {
            return;
        }

        PipelineNotification::create([
            'sent_by'           => auth()->id(),
            'target_department' => $targetRole,
            'subject'           => "📦 New order arrived: {$ref} — {$nextLabel} stage",
            'message'           => "{$fromLabel} stage completed for order {$ref}.\n\n"
                                 . "Customer: {$order->customer_name}\n"
                                 . "Product: {$order->quantity} × {$order->product_type_label}\n"
                                 . "Delivery date: {$order->delivery_date->format('d M Y')}\n"
                                 . "Priority: " . ucfirst($order->priority) . "\n\n"
                                 . "Please check your queue for scheduling details.",
        ]);
    }
}
