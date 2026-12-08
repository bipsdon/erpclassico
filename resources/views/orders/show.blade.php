@extends('layouts.app')

@section('title', $order->whatsapp_order_id ?? $order->order_number)
@section('page-title')
    <i class="bi bi-receipt me-2 text-primary"></i>{{ $order->whatsapp_order_id ?? $order->order_number }}
@endsection

@section('content')

{{-- ── Back + action buttons ─────────────────────────────── --}}
<div class="d-flex align-items-center gap-2 mb-4 flex-wrap">
    <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>All Orders
    </a>

    {{-- Export buttons — available to all authenticated users --}}
    <a href="{{ route('orders.export.pdf', $order) }}" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-file-pdf me-1"></i>Export PDF
    </a>
    @if($order->players->isNotEmpty())
        <a href="{{ route('orders.export.xlsx', $order) }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Name/Number XLSX
        </a>
    @endif

    @if(auth()->user()->isPipelineManager() || auth()->user()->isDeliveryIncharge())
        {{-- Mark as Delivered — only when order is Ready --}}
        @if($order->stage === 'ready')
            @if(auth()->user()->isPipelineManager())
                {{-- PM: simple confirm, no challan required --}}
                <form method="POST" action="{{ route('production.deliver', $order) }}" class="d-inline">
                    @csrf @method('PATCH')
                    <button type="submit"
                            class="btn btn-sm btn-success"
                            onclick="return confirm('Mark {{ addslashes($order->whatsapp_order_id ?? $order->order_number) }} as delivered?')">
                        <i class="bi bi-truck me-1"></i>Mark as Delivered
                    </button>
                </form>
            @else
                {{-- Delivery Incharge: prompt for challan if not already saved --}}
                <form method="POST" action="{{ route('production.deliver', $order) }}"
                      class="d-inline" id="showDeliverForm">
                    @csrf @method('PATCH')
                    @if($order->challan_number)
                        {{-- Challan already saved, pass it through --}}
                        <input type="hidden" name="challan_number" value="{{ $order->challan_number }}">
                        <button type="submit"
                                class="btn btn-sm btn-success"
                                onclick="return confirm('Mark {{ addslashes($order->whatsapp_order_id ?? $order->order_number) }} as delivered? Challan: {{ $order->challan_number }}')">
                            <i class="bi bi-truck me-1"></i>Mark as Delivered
                        </button>
                    @else
                        <button type="button"
                                class="btn btn-sm btn-success"
                                id="showDeliverBtn"
                                data-order-ref="{{ addslashes($order->whatsapp_order_id ?? $order->order_number) }}">
                            <i class="bi bi-truck me-1"></i>Mark as Delivered
                        </button>
                    @endif
                </form>
            @endif
        @endif
    @endif
    @if(auth()->user()->isPipelineManager())
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-primary ms-auto">
            <i class="bi bi-pencil me-1"></i>Edit Order
        </a>
        <form method="POST"
              action="{{ route('orders.duplicate', $order) }}"
              onsubmit="return confirm('Duplicate {{ addslashes($order->whatsapp_order_id ?? $order->order_number) }}? A new order will be created in the Design queue with the same details.')">
            @csrf
            <button class="btn btn-sm btn-outline-primary">
                <i class="bi bi-copy me-1"></i>Duplicate
            </button>
        </form>
        <form method="POST"
              action="{{ route('orders.destroy', $order) }}"
              onsubmit="return confirm('Delete {{ $order->whatsapp_order_id ?? $order->order_number }}?')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">
                <i class="bi bi-trash me-1"></i>Delete
            </button>
        </form>
    @endif
</div>

<div class="row g-4">

    {{-- ── Left column: order details ─────────────────────── --}}
    <div class="col-12 col-xl-8">

        {{-- Header card --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-3 align-items-center">

                    <div class="col-12 col-sm-6">
                        <div class="text-muted small mb-1">WhatsApp Order ID</div>
                        <div class="fw-bold fs-5">{{ $order->whatsapp_order_id ?? '—' }}</div>
                        <div class="text-muted small">Ref: {{ $order->order_number }}</div>
                    </div>

                    <div class="col-6 col-sm-3 text-sm-center">
                        <div class="text-muted small mb-1">Stage</div>
                        <span class="badge bg-secondary fs-6">{{ $order->stage_label }}</span>
                        @if($order->stage === 'design' && $order->design_subphase)
                            <span class="badge {{ $order->design_subphase === 'print_files' ? 'bg-primary' : 'bg-warning text-dark' }}"
                                  style="font-size:.7rem">
                                {{ $order->design_subphase_label }}
                            </span>
                        @endif
                    </div>

                    <div class="col-6 col-sm-3 text-sm-end">
                        <div class="text-muted small mb-1">Status</div>
                        <span class="badge bg-{{ $order->status_badge }} fs-6">
                            {{ ucwords(str_replace('_', ' ', $order->status)) }}
                        </span>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <div class="col-6 col-md-3">
                        <div class="text-muted small">Customer</div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <x-order-avatar
                                :url="$order->photo_url"
                                :initials="$order->avatar_initials"
                                :size="52"
                                fontSize=".85rem"
                            />
                            <div>
                                <div class="fw-semibold">{{ $order->customer_name }}</div>
                                <div class="text-muted small">{{ $order->customer_phone }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-md-2 text-center">
                        <div class="text-muted small">Quantity</div>
                        <div class="fw-bold fs-4 text-primary">{{ number_format($order->quantity) }}</div>
                        <div class="text-muted small">{{ $order->product_type_label }}</div>
                    </div>

                    <div class="col-6 col-md-2 text-center">
                        <div class="text-muted small">Priority</div>
                        <span class="badge bg-{{ $order->priority_badge }} fs-6 mt-1">
                            {{ ucfirst($order->priority) }}
                        </span>
                    </div>

                    <div class="col-6 col-md-2 text-center">
                        <div class="text-muted small">Order Date</div>
                        <div class="fw-semibold">{{ $order->order_date->format('d M Y') }}</div>
                    </div>

                    <div class="col-6 col-md-3 text-center">
                        <div class="text-muted small">Delivery Date</div>
                        <div class="fw-semibold {{ $order->is_late ? 'text-danger' : '' }}">
                            {{ $order->delivery_date->format('d M Y') }}
                        </div>
                        @if($order->stage === 'delivered')
                            @if($order->was_delivered_late)
                                <span class="days-chip mt-1 bg-danger text-white">Delivered {{ $order->days_delivered_late }}d late</span>
                            @else
                                <span class="days-chip mt-1 bg-success text-white">Delivered on time</span>
                            @endif
                        @elseif($order->stage === 'ready')
                            <span class="days-chip mt-1 bg-info text-white">Ready</span>
                        @elseif($order->days_remaining < 0)
                            <span class="days-chip mt-1 bg-danger text-white">{{ abs($order->days_remaining) }} day(s) late</span>
                        @elseif($order->days_remaining === 0)
                            <span class="days-chip mt-1 bg-warning text-dark">Due today</span>
                        @else
                            <span class="days-chip mt-1 bg-light border text-secondary">{{ $order->days_remaining }} day(s) remaining</span>
                        @endif
                    </div>

                </div>
            </div>
        </div>

        {{-- Delivery info card — shown when order is ready or delivered --}}
        @if(in_array($order->stage, ['ready', 'delivered']))
            <div class="card border-0 shadow-sm mb-4 {{ $order->stage === 'ready' ? 'border-success' : '' }}"
                 style="{{ $order->stage === 'ready' ? 'border-left: 4px solid #198754 !important' : '' }}">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                    <span class="fw-semibold">
                        <i class="bi bi-truck me-2 text-{{ $order->stage === 'delivered' ? 'secondary' : 'success' }}"></i>
                        Delivery Information
                    </span>
                    @if($order->stage === 'ready')
                        <span class="badge bg-success">Ready for Delivery</span>
                    @else
                        <span class="badge bg-secondary">Delivered</span>
                    @endif
                </div>
                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-6 col-md-3">
                            <div class="text-muted small">Delivery Method</div>
                            <div class="fw-semibold mt-1">
                                @if($order->delivery_method)
                                    <span class="badge bg-light text-dark border">{{ $order->delivery_method_label }}</span>
                                @else
                                    <span class="text-muted fst-italic">Not set</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-6 col-md-3">
                            <div class="text-muted small">Delivery Priority</div>
                            <div class="fw-semibold mt-1">
                                <span class="badge bg-{{ $order->delivery_priority_badge }}">
                                    {{ ucfirst($order->delivery_priority) }}
                                </span>
                            </div>
                        </div>

                        @if($order->challan_number)
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Challan Number</div>
                                <div class="fw-semibold mt-1">{{ $order->challan_number }}</div>
                            </div>
                        @elseif(in_array($order->stage, ['ready','delivered']) && (auth()->user()->isPipelineManager() || auth()->user()->isDeliveryIncharge()))
                            <div class="col-12 col-sm-6">
                                <div class="text-muted small mb-1">Challan Number</div>
                                <form method="POST" action="{{ route('production.save-challan', $order) }}" class="d-flex gap-2">
                                    @csrf @method('PATCH')
                                    <input type="text" name="challan_number"
                                           class="form-control form-control-sm"
                                           placeholder="Enter challan number" required>
                                    <button class="btn btn-sm btn-outline-primary flex-shrink-0">
                                        <i class="bi bi-save me-1"></i>Save
                                    </button>
                                </form>
                            </div>
                        @endif

                        @if($order->deliveredByUser)
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Delivered By</div>
                                <div class="fw-semibold mt-1">{{ $order->deliveredByUser->name }}</div>
                            </div>
                        @endif

                        @if($order->delivery_details)
                            <div class="col-12">
                                <div class="text-muted small">Delivery Details</div>
                                <div class="mt-1 p-2 rounded" style="background:#f8f9fa;font-size:.875rem;white-space:pre-wrap">{{ $order->delivery_details }}</div>
                            </div>
                        @endif

                    </div>

                    {{-- PM can edit delivery info inline --}}
                    @if(auth()->user()->isPipelineManager() && $order->stage === 'ready')
                        <hr class="my-3">
                        <form method="POST" action="{{ route('production.delivery-info', $order) }}">
                            @csrf @method('PATCH')
                            <div class="row g-3">
                                <div class="col-12 col-sm-5">
                                    <label class="form-label fw-semibold" style="font-size:.825rem">Delivery Method</label>
                                    <select name="delivery_method" class="form-select form-select-sm">
                                        <option value="">— Select —</option>
                                        @foreach(['pathao' => 'Pathao', 'company_delivery' => 'Company Delivery', 'bus_ma_haldine' => 'Bus Ma Haldine', 'customer_pickup' => 'Customer Pickup', 'ncm' => 'NCM'] as $val => $label)
                                            <option value="{{ $val }}" {{ $order->delivery_method === $val ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-sm-7">
                                    <label class="form-label fw-semibold" style="font-size:.825rem">Delivery Details</label>
                                    <textarea name="delivery_details" class="form-control form-control-sm" rows="2"
                                              placeholder="Address, contact, special instructions…">{{ $order->delivery_details }}</textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-save me-1"></i>Save Delivery Info
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        {{-- Production pipeline progress --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-semibold">
                <i class="bi bi-diagram-3 me-2 text-primary"></i>Production Pipeline
            </div>
            <div class="card-body py-4">
                <div class="d-flex align-items-center justify-content-between position-relative">
                    {{-- connector line --}}
                    <div class="position-absolute w-100 top-50 translate-middle-y"
                         style="height:3px;background:#dee2e6;z-index:0;left:0"></div>

                    @php
                        $stageOrder = ['design' => 0, 'print' => 1, 'sew' => 2, 'ready' => 3, 'delivered' => 4];
                        $currentIdx = $stageOrder[$order->stage] ?? 0;
                        $steps = [
                            ['key' => 'design',    'label' => 'Design',    'icon' => 'bi-pencil-square'],
                            ['key' => 'print',     'label' => 'Print',     'icon' => 'bi-printer'],
                            ['key' => 'sew',       'label' => 'Sewing',    'icon' => 'bi-scissors'],
                            ['key' => 'ready',     'label' => 'Ready',     'icon' => 'bi-box-seam'],
                            ['key' => 'delivered', 'label' => 'Delivered', 'icon' => 'bi-truck'],
                        ];
                    @endphp

                    @foreach($steps as $step)
                        @php
                            $idx  = $stageOrder[$step['key']];
                            $done = $idx < $currentIdx;
                            $now  = $idx === $currentIdx;
                        @endphp
                        <div class="d-flex flex-column align-items-center flex-fill" style="z-index:1">
                            <div class="rounded-circle d-flex align-items-center justify-content-center mb-2
                                {{ $done ? 'bg-success text-white' : ($now ? 'bg-primary text-white' : 'bg-white border-2 border text-muted') }}"
                                 style="width:44px;height:44px;border-width:2px!important">
                                @if($done)
                                    <i class="bi bi-check2-all fs-5"></i>
                                @else
                                    <i class="bi {{ $step['icon'] }}"></i>
                                @endif
                            </div>
                            <span style="font-size:.72rem;font-weight:{{ $now ? '700' : '400' }}"
                                  class="{{ $now ? 'text-primary' : ($done ? 'text-success' : 'text-muted') }}">
                                {{ $step['label'] }}
                            </span>

                            {{-- Design sub-phase dots under the Design step --}}
                            @if($step['key'] === 'design')
                                <div class="d-flex gap-1 mt-1">
                                    @php
                                        $subDone1 = $done || ($now && $order->design_subphase === 'print_files');
                                        $subNow1  = $now && $order->design_subphase === 'confirmation';
                                        $subDone2 = $done;
                                        $subNow2  = $now && $order->design_subphase === 'print_files';
                                    @endphp
                                    <span class="rounded-circle d-inline-block"
                                          style="width:8px;height:8px;{{ $subDone1 || $subNow1 ? 'background:#0d6efd' : 'background:#dee2e6' }}"
                                          title="Confirmation phase"></span>
                                    <span class="rounded-circle d-inline-block"
                                          style="width:8px;height:8px;{{ $subDone2 || $subNow2 ? 'background:#0d6efd' : 'background:#dee2e6' }}"
                                          title="Print files phase"></span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Order Details (rich text) --}}
        @if($order->details)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-semibold">
                    <i class="bi bi-file-text me-2 text-primary"></i>Order Specifications
                </div>
                <div class="card-body prose" style="line-height:1.7">
                    <style>
                        .prose a { color: #0d6efd; text-decoration: underline; }
                        .prose a:hover { color: #0a58ca; }
                    </style>
                    @php
                        // Auto-linkify any bare URLs in the stored HTML that aren't already inside an <a> tag
                        $details = $order->details;
                        if ($details) {
                            $details = preg_replace(
                                '/(?<!href=["\'])(?<!src=["\'])(https?:\/\/[^\s<>"\']+)/i',
                                '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
                                $details
                            );
                        }
                    @endphp
                    {!! $details !!}
                </div>
            </div>
        @endif

        {{-- Internal Notes --}}
        @if($order->notes)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 fw-semibold">
                    <i class="bi bi-sticky me-2 text-warning"></i>Internal Notes
                </div>
                <div class="card-body text-secondary" style="white-space:pre-wrap;font-size:.9rem">{{ $order->notes }}</div>
            </div>
        @endif

        {{-- Players list --}}
        @if($order->players->isNotEmpty())
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-people me-1 text-primary"></i>
                    <span class="fw-semibold">Name & Number List</span>
                    <span class="badge bg-primary rounded-pill ms-1">{{ $order->players->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table id="players-table" class="table table-sm table-hover mb-0 align-middle" data-sortable>
                        <thead class="table-light queue-table">
                            <tr>
                                <th class="ps-3 sort-th" data-col="0" data-default="asc">#</th>
                                <th class="sort-th" data-col="1">Player Name</th>
                                <th class="text-center sort-th" data-col="2">Jersey #</th>
                                <th class="text-center sort-th" data-col="3">Size</th>
                                <th class="sort-th" data-col="4">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->players as $player)
                                <tr>
                                    <td class="ps-3 text-muted" data-val="{{ $loop->iteration }}">{{ $loop->iteration }}</td>
                                    <td class="fw-semibold" data-val="{{ $player->player_name }}">{{ $player->player_name }}</td>
                                    <td class="text-center" data-val="{{ $player->jersey_number }}">
                                        <span class="badge bg-dark fs-6">{{ $player->jersey_number }}</span>
                                    </td>
                                    <td class="text-center" data-val="{{ $player->size ?? '' }}">
                                        @if($player->size)
                                            <span class="badge bg-light text-dark border">{{ $player->size }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted" data-val="{{ $player->notes ?? '' }}" style="font-size:.85rem">{{ $player->notes ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Attachments --}}
        @if($order->attachments->isNotEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex align-items-center gap-2">
                    <i class="bi bi-paperclip text-primary"></i>
                    <span class="fw-semibold">Guidelines & Attachments</span>
                    <span class="badge bg-secondary rounded-pill ms-1">{{ $order->attachments->count() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach($order->attachments as $attachment)
                            <div class="col-12 col-sm-6">
                                <div class="d-flex align-items-center gap-2 p-2 border rounded">
                                    <i class="bi {{ $attachment->file_icon }} fs-4 text-secondary flex-shrink-0"></i>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="text-truncate fw-semibold" style="font-size:.85rem">
                                            {{ $attachment->original_name }}
                                        </div>
                                        <div class="text-muted" style="font-size:.75rem">
                                            {{ $attachment->file_size_human }}
                                            · Uploaded by {{ $attachment->uploader->name ?? 'Unknown' }}
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <a href="{{ route('orders.attachments.download', [$order, $attachment]) }}"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        @if(auth()->user()->isPipelineManager())
                                            <form method="POST"
                                                  action="{{ route('orders.attachments.delete', [$order, $attachment]) }}"
                                                  onsubmit="return confirm('Delete this attachment?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

    </div>

    {{-- ── Right column: timeline ───────────────────────── --}}
    <div class="col-12 col-xl-4">

        {{-- Production schedule --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-semibold">
                <i class="bi bi-calendar-check me-2 text-primary"></i>Production Schedule
            </div>
            <ul class="list-group list-group-flush">
                @php
                    $deptRoles = [
                        'design' => 'designer',
                        'print'  => 'printing_manager',
                        'sew'    => 'sewing_manager',
                    ];
                    $authUser = auth()->user();
                @endphp
                @foreach(['design' => 'Design', 'print' => 'Print', 'sew' => 'Sewing'] as $dept => $label)
                    @php
                        $slot        = $order->productionSchedules->firstWhere('department', $dept);
                        $canAct      = $authUser->isPipelineManager() || $authUser->role === $deptRoles[$dept];
                        $isActive    = $order->stage === $dept;
                        $isInProgress = $isActive && $order->status === 'in_progress';
                    @endphp
                    <li class="list-group-item px-3 py-2">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="fw-semibold" style="font-size:.875rem">{{ $label }}</span>
                                @if($isActive && $dept === 'design' && $order->design_subphase)
                                    <span class="badge ms-1 {{ $order->design_subphase === 'print_files' ? 'bg-primary' : 'bg-warning text-dark' }}"
                                          style="font-size:.65rem">
                                        <i class="bi {{ $order->design_subphase === 'print_files' ? 'bi-file-earmark-image' : 'bi-hourglass-split' }} me-1"></i>
                                        {{ $order->design_subphase_label }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-end">
                                @if($slot && $slot->completed_at)
                                    <span class="badge bg-success">
                                        <i class="bi bi-check2 me-1"></i>Done
                                    </span>
                                    <div class="text-muted mt-1" style="font-size:.7rem">
                                        {{ $slot->completed_at->format('d M Y H:i') }}
                                    </div>
                                @elseif($slot)
                                    <span class="badge bg-primary">
                                        {{ $slot->scheduled_date->format('d M Y') }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size:.7rem">
                                        {{ number_format($slot->quantity_scheduled) }} {{ $order->product_type_label }}
                                        @if($slot->is_overtime)
                                            <span class="badge bg-danger ms-1">OT</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">Not scheduled</span>
                                @endif
                            </div>
                        </div>

                        {{-- Action buttons — only for the active stage and authorised roles --}}
                        @if($canAct && $isActive)
                            <div class="d-flex gap-2 mt-2">
                                @if(! $isInProgress)
                                    <form method="POST"
                                          action="{{ route('production.start', [$dept, $order->id]) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-play-fill me-1"></i>Start
                                        </button>
                                    </form>
                                @endif
                                <form method="POST"
                                      action="{{ route('production.complete', [$dept, $order->id]) }}"
                                      onsubmit="return confirm('Mark {{ $label }} as complete for this order?')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $dept === 'design' && $order->design_subphase === 'confirmation' ? 'btn-warning' : 'btn-success' }}">
                                        <i class="bi bi-check2 me-1"></i>
                                        @if($dept === 'design')
                                            {{ $order->design_subphase === 'print_files' ? 'Print Files Done' : 'Confirmation Done' }}
                                        @else
                                            Mark Complete
                                        @endif
                                    </button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- ── Bill card (pipeline manager only) ────────────── --}}
        @if(auth()->user()->isPipelineManager())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-2 text-success"></i>Billing</span>
                <div class="d-flex gap-2 align-items-center">
                    <a href="{{ route('orders.bill.pdf', $order) }}"
                       class="btn btn-sm btn-outline-danger"
                       title="Download Bill PDF">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Download Bill
                    </a>
                    @if($order->client)
                        <a href="{{ route('clients.show', $order->client) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-person-lines-fill me-1"></i>Client Ledger
                        </a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if(session('success') && str_contains(session('success'), 'Bill'))
                    <div class="alert alert-success py-2 mb-3">{{ session('success') }}</div>
                @endif
                @php $bill = $order->bill; @endphp
                @if($bill)
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-4">
                            <div class="border rounded-2 py-2 px-1">
                                <div class="fw-bold text-dark">{{ number_format($bill->amount, 2) }}</div>
                                <div class="text-muted" style="font-size:.7rem">Amount</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded-2 py-2 px-1">
                                <div class="fw-bold text-success">{{ number_format($bill->received, 2) }}</div>
                                <div class="text-muted" style="font-size:.7rem">Received</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="border rounded-2 py-2 px-1">
                                <div class="fw-bold {{ $bill->balance > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($bill->balance, 2) }}
                                </div>
                                <div class="text-muted" style="font-size:.7rem">Balance</div>
                            </div>
                        </div>
                    </div>
                    @if($bill->notes)
                        <div class="text-muted small mb-3"><i class="bi bi-sticky me-1"></i>{{ $bill->notes }}</div>
                    @endif
                @else
                    <p class="text-muted small mb-3">No bill recorded yet.</p>
                @endif
                <form method="POST" action="{{ route('orders.bill.upsert', $order) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Total Amount</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Rs.</span>
                            <input type="number" name="amount" step="0.01" min="0"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount', $bill?->amount ?? '') }}"
                                   placeholder="0.00" required>
                        </div>
                        @error('amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Amount Received</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Rs.</span>
                            <input type="number" name="received" step="0.01" min="0"
                                   class="form-control @error('received') is-invalid @enderror"
                                   value="{{ old('received', $bill?->received ?? '0') }}"
                                   placeholder="0.00" required>
                        </div>
                        @error('received') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Notes</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm"
                                  placeholder="e.g. 50% advance paid">{{ old('notes', $bill?->notes ?? '') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100">
                        <i class="bi bi-check2-circle me-1"></i>{{ $bill ? 'Update Bill' : 'Save Bill' }}
                    </button>
                </form>
            </div>
        </div>
        @endif

        {{-- Stage audit log --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-semibold">
                <i class="bi bi-clock-history me-2 text-secondary"></i>Activity Log
            </div>
            <ul class="list-group list-group-flush">
                @forelse($order->stageLogs as $log)
                    <li class="list-group-item px-3 py-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                @if($log->from_stage)
                                    <span class="badge bg-secondary">{{ ucfirst($log->from_stage) }}</span>
                                    <i class="bi bi-arrow-right mx-1 text-muted" style="font-size:.7rem"></i>
                                @endif
                                <span class="badge bg-primary">{{ ucfirst($log->to_stage) }}</span>
                                @if($log->notes)
                                    <div class="text-muted mt-1" style="font-size:.75rem">{{ $log->notes }}</div>
                                @endif
                            </div>
                            <div class="text-end text-muted" style="font-size:.72rem">
                                <div>{{ $log->changedBy->name ?? 'System' }}</div>
                                <div>{{ $log->created_at->format('d M H:i') }}</div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-muted text-center py-3" style="font-size:.85rem">
                        No activity recorded yet
                    </li>
                @endforelse
            </ul>
        </div>

    </div>

</div>

{{-- ── Deliver: JS for delivery incharge challan prompt ── --}}
@if($order->stage === 'ready' && auth()->user()->isDeliveryIncharge() && !$order->challan_number)
@push('scripts')
<script>
document.getElementById('showDeliverBtn')?.addEventListener('click', function () {
    const ref = this.dataset.orderRef;
    alert('⚠️ Cannot deliver order ' + ref + ' — please save a challan number first using the form below.');
});
</script>
@endpush
@endif

{{-- ── Designer skin ────────────────────────────────────── --}}
@auth
@if(auth()->user()->isDesigner())
@push('styles')
<style>
:root { --ds-accent: #6366f1; --ds-card-r: .75rem; }

/* Background */
#main-content { background: #f0f0ff; }

/* All cards get rounded corners + indigo shadow */
.card { border-radius: var(--ds-card-r) !important; }
.card.border-0 { box-shadow: 0 2px 12px rgba(99,102,241,.09) !important; }

/* Page title accent */
#topbar h1 { color: var(--ds-accent) !important; }

/* Back button + export buttons — keep standard but make them pill */
.btn-outline-secondary, .btn-outline-danger, .btn-outline-success, .btn-outline-primary {
    border-radius: 2rem !important;
}

/* Header card: indigo left border accent */
.col-12.col-xl-8 > .card:first-child {
    border-left: 4px solid var(--ds-accent) !important;
}

/* Stage badge: override secondary to indigo */
.badge.bg-secondary { background: var(--ds-accent) !important; }

/* Production Schedule sidebar: active stage row highlight */
.list-group-item .btn-outline-primary { border-radius: 2rem !important; }
.list-group-item .btn-success         { border-radius: 2rem !important; }

/* Pipeline stepper: active circle to indigo */
.rounded-circle.bg-primary { background: var(--ds-accent) !important; }

/* Order spec card: indigo header accent */
.card-header { border-left: none !important; }
.prose { font-size: .9rem; line-height: 1.75; }

/* Attachments section: each file item gets a left accent on hover */
.col-12.col-sm-6 > .d-flex.align-items-center.gap-2.p-2.border.rounded {
    border-radius: .5rem !important;
    transition: border-color .15s, box-shadow .15s;
}
.col-12.col-sm-6 > .d-flex.align-items-center.gap-2.p-2.border.rounded:hover {
    border-color: var(--ds-accent) !important;
    box-shadow: 0 0 0 3px rgba(99,102,241,.12);
}

/* Internal notes card: amber left stripe */
.card-header:has(.bi-sticky) { border-left: 4px solid #f59e0b !important; }

/* Activity log timeline: left stripe */
.col-12.col-xl-4 .card:last-child { border-top: 3px solid var(--ds-accent) !important; }
.list-group-item .badge.bg-primary { background: var(--ds-accent) !important; }

/* "Back to All Orders" button — de-emphasised for designers (they navigate via dashboard) */
.btn-outline-secondary:first-child { opacity: .75; }

/* Players table: jersey number badge dark */
.badge.bg-dark { background: var(--ds-accent) !important; }
</style>
@endpush

@push('scripts')
<script>
/* Designer: highlight the current stage production row */
document.querySelectorAll('.list-group-item').forEach(function (li) {
    if (li.querySelector('.btn-success, .btn-outline-primary')) {
        li.style.background = '#f0f0ff';
        li.style.borderLeft = '3px solid #6366f1';
    }
});
</script>
@endpush
@endif
@endauth

@endsection
