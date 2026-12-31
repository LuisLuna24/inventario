<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Turnos de
                    {{ $cashRegister->name }}
                </h1>
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-zinc-300">Administra la apertura, los movimientos y el
                arqueo de efectivo.</p>
        </div>
        <x-w-button label="Volver" icon="arrow-left" flat :href="route('cash-registers.index')" wire:navigate />
    </div>

    @if($mayOpen && auth()->user()->can('cash.sessions.open'))
        @php
            $openingTotal = (float) \App\Services\Cash\CloseCashSession::total(collect($openingCounts)->mapWithKeys(fn ($quantity, $denomination) => [str_replace('_', '.', $denomination) => max(0, (int) $quantity)])->all());
            $hasPreload = $openingPreloaded;
        @endphp
        <section class="rounded-xl border border-emerald-300 bg-white p-4 dark:border-emerald-700 dark:bg-zinc-900 sm:p-5" x-data="{ counting: {{ $hasPreload ? 'false' : 'true' }} }">
            <form wire:submit="open" class="space-y-4">
                <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Abrir turno</h2>
                        <p class="text-sm text-slate-600 dark:text-zinc-300">Responsable: {{ auth()->user()->name }}</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-zinc-300">Fondo inicial{{ $hasPreload ? ' (sugerido del último cierre)' : '' }}</p>
                        <p class="text-3xl font-bold tabular-nums text-slate-900 dark:text-white" aria-live="polite">${{ number_format($openingTotal, 2) }}</p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <x-w-button type="button" flat label="Contar por denominación" icon="calculator" class="min-h-11"
                            x-on:click="counting = ! counting" x-bind:aria-expanded="counting.toString()" />
                        <x-w-button type="submit" label="Abrir turno" icon="lock-open" primary class="min-h-11" spinner="open"
                            wire:loading.attr="disabled" wire:target="open"
                            wire:confirm="¿Abrir el turno con un fondo inicial de ${{ number_format($openingTotal, 2) }}?" />
                    </div>
                </div>
                <div x-show="counting" x-collapse>
                    <div class="grid grid-cols-2 gap-3 border-t border-slate-200 pt-4 dark:border-zinc-700 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach(\App\Services\Cash\CloseCashSession::DENOMINATIONS as $denomination)
                            @php $key = str_replace('.', '_', (string) $denomination); @endphp
                            <div class="min-w-0" wire:key="opening-denomination-{{ $key }}">
                                <x-w-number min="0" step="1" label="${{ number_format($denomination, 2) }} · cantidad"
                                    wire:model.live="openingCounts.{{ $key }}" x-on:focusin="$event.target.select()" />
                                <p class="mt-1 text-sm tabular-nums text-slate-600 dark:text-zinc-300">{{ (int) ($openingCounts[$key] ?? 0) }} × ${{ number_format($denomination, 2) }} = ${{ number_format((int) ($openingCounts[$key] ?? 0) * $denomination, 2) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                @error('openingCounts') <p role="alert" class="text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
            </form>
        </section>
    @endif

    @can('cash.registers.assign')
        <section class="rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" x-data="{ open: {{ $errors->has('assignmentUserId') || $errors->has('assignmentReason') ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                <p class="text-sm text-slate-600 dark:text-zinc-300">Responsable actual: <span class="font-semibold text-slate-900 dark:text-white">{{ $cashRegister->assignedUsers->first()?->name ?? 'Sin asignar' }}</span></p>
                <x-w-button type="button" flat label="Cambiar responsable" icon="user" class="min-h-11" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" />
            </div>
            <div x-show="open" x-collapse>
                <form wire:submit="assign" class="grid gap-3 border-t border-slate-200 p-4 dark:border-zinc-700 md:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_auto] md:items-end">
                    <div class="min-w-0"><x-w-select label="Empleado" wire:model="assignmentUserId" :options="$assignableUsers" option-label="name" option-value="id" placeholder="Selecciona empleado" /></div>
                    <div class="min-w-0"><x-w-input label="Motivo del cambio" wire:model="assignmentReason" placeholder="Ej. Cambio de turno" /></div>
                    <x-w-button type="submit" label="Asignar caja" primary class="min-h-11" spinner="assign" wire:loading.attr="disabled" wire:target="assign" />
                    <p class="text-sm text-slate-600 dark:text-zinc-300 md:col-span-3">La reasignación requiere un motivo y sólo está disponible sin turno abierto.</p>
                    @error('assignmentUserId') <p role="alert" class="text-sm font-medium text-rose-700 dark:text-rose-300 md:col-span-3">{{ $message }}</p> @enderror
                    @error('assignmentReason') <p role="alert" class="text-sm font-medium text-rose-700 dark:text-rose-300 md:col-span-3">{{ $message }}</p> @enderror
                </form>
            </div>
        </section>
    @endcan

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white sm:mr-auto">Historial de turnos</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:w-96">
            <x-w-select label="Estado" wire:model.live="filterStatus" :options="[['name' => 'Todos', 'id' => ''], ['name' => 'Abiertos', 'id' => 'open'], ['name' => 'Cerrados', 'id' => 'closed'], ['name' => 'En revisión', 'id' => 'pending_review'], ['name' => 'Rechazados', 'id' => 'review_rejected']]" option-label="name" option-value="id" />
            <x-w-input type="date" label="Fecha de apertura" wire:model.live="filterDate" />
        </div>
    </div>

    <div class="space-y-4">
        @forelse($sessions as $session)
            @php
                $isOpen = $session->status === 'open';
                $approvedIn = (float) $session->cashMovements->where('approval_status', 'approved')->where('direction', 'in')->sum('amount');
                $approvedOut = (float) $session->cashMovements->where('approval_status', 'approved')->where('direction', 'out')->sum('amount');
                $pendingMovements = $session->cashMovements->where('approval_status', 'pending')->count();
                $money = fn (float $value) => ($value < 0 ? '-' : '') . '$' . number_format(abs($value), 2);
                $statusBadge = ['open' => ['Abierto', 'emerald', 'bg-emerald-700!'], 'pending_review' => ['En revisión', 'amber', 'bg-amber-700!'], 'review_rejected' => ['Rechazado', 'red', 'bg-red-700!'], 'closed' => ['Cerrado', 'slate', 'bg-slate-700!']][$session->status] ?? [$session->status, 'slate', 'bg-slate-700!'];
                $difference = (float) $session->cash_difference;
                $canReview = $session->status === 'pending_review' && auth()->user()->can('cash.differences.approve') && (int) $session->closed_by !== auth()->id();
                $diffBadge = $difference < 0 ? ['Faltante', 'red', 'bg-red-700!'] : ($difference > 0 ? ['Sobrante', 'amber', 'bg-amber-700!'] : ['Cuadrado', 'emerald', 'bg-emerald-700!']);
            @endphp
            <section wire:key="session-{{ $session->id }}" x-data="{ open: {{ $isOpen || $canReview ? 'true' : 'false' }} }"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex flex-col gap-2 px-2 py-2 sm:px-3 lg:flex-row lg:items-center">
                    <h3 class="flex min-w-0 flex-1"><button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="session-detail-{{ $session->id }}"
                        class="flex min-h-11 w-full min-w-0 flex-1 flex-col gap-3 rounded-lg px-2 py-1 text-left hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-600 dark:hover:bg-zinc-800 dark:focus-visible:ring-sky-400 lg:flex-row lg:items-center lg:justify-between">
                        <span class="flex min-w-0 items-center gap-3">
                            <svg class="h-5 w-5 shrink-0 text-slate-600 transition-transform dark:text-zinc-300" x-bind:class="open && 'rotate-90'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-semibold text-slate-900 dark:text-white">Turno #{{ $session->id }}</span>
                                    <x-w-badge :label="$statusBadge[0]" :color="$statusBadge[1]" class="{{ $statusBadge[2] }}" />
                                </span>
                                <span class="mt-0.5 block text-sm text-slate-600 dark:text-zinc-300">Abrió {{ $session->opened_at->format('d/m/Y H:i') }}@if($session->closed_at) · Cerró {{ $session->closed_at->format('d/m/Y H:i') }}@endif</span>
                            </span>
                        </span>
                        @if($isOpen && config('cash.blind_close'))
                        @elseif($isOpen)
                            <span class="text-sm text-slate-600 dark:text-zinc-300">Esperado <span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money($summary->expected($session)) }}</span></span>
                        @else
                            <span class="grid grid-cols-3 items-center gap-4 text-sm text-slate-600 dark:text-zinc-300 lg:gap-6">
                                <span>Esperado <span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money((float) $session->expected_cash) }}</span></span>
                                <span>Contado <span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money((float) $session->counted_cash) }}</span></span>
                                <span>Diferencia <span class="flex flex-wrap items-center gap-1.5"><span class="text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money($difference) }}</span><x-w-badge :label="$diffBadge[0]" :color="$diffBadge[1]" class="{{ $diffBadge[2] }}" /></span></span>
                            </span>
                        @endif
                    </button></h3>
                    @if (!$isOpen)<x-w-button label="Imprimir arqueo" icon="printer" secondary outline class="min-h-11" target="_blank"
                    :href="route('cash-registers.sessions.print', [$cashRegister, $session])" />@endif
                </div>

                <div x-show="open" x-collapse id="session-detail-{{ $session->id }}" class="border-t border-slate-200 dark:border-zinc-700">
                <div class="space-y-5 p-4 sm:p-5">
                    <p class="text-sm text-slate-600 dark:text-zinc-300">Responsable {{ $session->responsibleUser?->name ?? '—' }}@if($session->opened_by !== $session->responsible_user_id) · Abrió {{ $session->openedBy?->name ?? '—' }}@endif @unless($isOpen && config('cash.blind_close'))· Fondo <span class="font-semibold tabular-nums">{{ $money((float) $session->opening_amount) }}</span>@endunless @if(!$isOpen) · Cerró {{ $session->closedBy?->name ?? '—' }}@endif</p>
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                        @unless($isOpen && config('cash.blind_close'))
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-sm text-slate-600 dark:text-zinc-300">Ingresos validados</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-emerald-800 dark:text-emerald-300">${{ number_format($approvedIn, 2) }}</span>
                        </div>
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-sm text-slate-600 dark:text-zinc-300">Salidas validadas</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format($approvedOut, 2) }}</span>
                        </div>
                        @endunless
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-sm text-slate-600 dark:text-zinc-300">Pendientes</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-amber-800 dark:text-amber-300">{{ $pendingMovements }}</span>
                        </div>
                    </div>

                    @if ($isOpen)
                        <div class="grid grid-cols-1 items-start gap-4 2xl:grid-cols-2">
                            @if(auth()->user()->can('cash.movements.create') && (int) $session->responsible_user_id === auth()->id())
                                @php
                                    $categoryLabels = ['withdrawal' => 'Retiro', 'expense' => 'Gasto', 'refund' => 'Devolución', 'deposit' => 'Depósito', 'adjustment' => 'Ajuste', 'correction' => 'Corrección'];
                                    $categoryOptions = collect(\App\Services\Cash\RecordManualCashMovement::CATEGORIES)->filter(fn ($direction) => $direction === $movementDirection)->keys()->map(fn ($key) => ['id' => $key, 'name' => $categoryLabels[$key]])->values()->all();
                                @endphp
                                <div class="min-w-0 rounded-lg border border-slate-200 p-4 dark:border-zinc-700">
                                    <div class="mb-3">
                                        <h4 class="text-sm font-semibold text-slate-900 dark:text-white">Registrar movimiento</h4>
                                        <p class="text-sm text-slate-600 dark:text-zinc-300">Un encargado debe validarlo antes de afectar el efectivo.</p>
                                    </div>
                                    <form wire:submit="record({{ $session->id }})" data-movement-form class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div class="grid grid-cols-2 gap-2 sm:col-span-2" role="group" aria-label="Tipo de movimiento">
                                            <x-w-button type="button" label="Ingreso" icon="arrow-down-tray" class="min-h-11" :color="$movementDirection === 'in' ? 'primary' : 'secondary'" :variant="$movementDirection === 'in' ? 'solid' : 'outline'" aria-pressed="{{ $movementDirection === 'in' ? 'true' : 'false' }}" wire:click="$set('movementDirection', 'in')" />
                                            <x-w-button type="button" label="Retiro" icon="arrow-up-tray" class="min-h-11" :color="$movementDirection === 'out' ? 'primary' : 'secondary'" :variant="$movementDirection === 'out' ? 'solid' : 'outline'" aria-pressed="{{ $movementDirection === 'out' ? 'true' : 'false' }}" wire:click="$set('movementDirection', 'out')" />
                                        </div>
                                        <x-w-select label="Tipo" wire:model.live="category" :options="$categoryOptions" option-label="name" option-value="id" />
                                        <div data-movement-amount><x-w-currency label="Importe" wire:model="amount" prefix="$" placeholder="0.00" /></div>
                                        <div class="sm:col-span-2"><x-w-input label="Motivo" wire:model="reason" placeholder="Describe el movimiento" /></div>
                                        <div class="sm:col-span-2"><x-w-button type="submit" :label="$movementDirection === 'in' ? 'Registrar ingreso' : 'Registrar retiro'" icon="plus" primary class="min-h-11 w-full sm:w-auto" spinner="record" wire:loading.attr="disabled" wire:target="record" /></div>
                                    </form>
                                </div>
                            @endif
                            @if(auth()->user()->can('cash.sessions.close') && (int) $session->responsible_user_id === auth()->id())
                                <div class="flex min-w-0 flex-col justify-between gap-3 rounded-lg border border-slate-200 p-4 dark:border-zinc-700">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Cerrar turno</h3>
                                        <p class="text-sm text-slate-600 dark:text-zinc-300">Cuenta el efectivo por denominación, revisa la diferencia y confirma el cierre.</p>
                                    </div>
                                    @if($pendingMovements > 0)
                                        <p class="text-sm font-medium text-amber-800 dark:text-amber-300">Hay {{ $pendingMovements }} {{ $pendingMovements === 1 ? 'movimiento' : 'movimientos' }} por validar. Un encargado debe validarlos o cancelarlos antes de cerrar.</p>
                                    @endif
                                    <x-w-button label="Cerrar turno" icon="lock-closed" primary class="min-h-11 w-full" :disabled="$pendingMovements > 0"
                                        wire:click="startClose({{ $session->id }})" spinner="startClose" />
                                </div>
                            @endif
                        </div>
                    @else
                        @if($canReview)
                            <div class="space-y-3 rounded-lg border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-900/70 dark:bg-amber-950/10">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">Diferencia pendiente de revisión: <span class="tabular-nums">{{ $money($difference) }}</span></p>
                                <x-w-textarea label="Motivo de la decisión" wire:model="reviewReason" />
                                @error('reviewReason') <p role="alert" class="text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror
                                <div class="flex flex-wrap gap-2"><x-w-button label="Aprobar cierre" wire:click="review({{ $session->id }}, true)" wire:loading.attr="disabled" wire:target="review" spinner="review" positive class="min-h-11" /><x-w-button label="Rechazar e iniciar incidencia" wire:click="review({{ $session->id }}, false)" wire:loading.attr="disabled" wire:target="review" spinner="review" negative flat class="min-h-11" /></div>
                            </div>
                        @endif
                        @if($session->status === 'pending_review' && ! $canReview)
                            <p class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-200">Siguiente paso: un encargado con permiso de revisión, distinto de {{ $session->closedBy?->name ?? 'quien cerró' }}, debe aprobar o rechazar esta diferencia.</p>
                        @endif
                        @if($session->status === 'review_rejected' && $session->review_reason)
                            <p class="rounded-lg border border-rose-300 bg-rose-50 p-3 text-sm text-rose-900 dark:border-rose-700 dark:bg-rose-950/30 dark:text-rose-200">Cierre rechazado: {{ $session->review_reason }}</p>
                        @endif
                    @endif

                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Movimientos</h3><span
                                class="text-sm text-slate-600 dark:text-zinc-300">{{ $session->cashMovements->count() }}
                                registrados</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-zinc-700">
                            @forelse($session->cashMovements as $movement)
                                @php
                                    $isCancelled = $movement->approval_status === 'rejected';
                                    $isPending = $movement->approval_status === 'pending';
                                    $isAdmin = auth()->user()->hasRole('Administrador');
                                    $blockedReason = match (true) {
                                        $isAdmin => null,
                                        (int) $movement->created_by === auth()->id() => 'Tú lo registraste: otra persona debe validarlo o cancelarlo.',
                                        $movement->amount > config('cash.approval_limit', 1000) => 'Por su importe, solo un Administrador puede validarlo o cancelarlo.',
                                        default => null,
                                    };
                                @endphp
                                <div wire:key="movement-{{ $movement->id }}"
                                    class="flex flex-col gap-3 border-b border-slate-200 p-3 last:border-b-0 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-slate-900 dark:text-zinc-100"><span
                                                class="mr-1 inline-flex rounded-md px-1.5 py-0.5 text-sm font-semibold {{ $movement->direction === 'in' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-300' }}">{{ $movement->direction === 'in' ? 'Ingreso' : 'Salida' }}</span>
                                            <span class="tabular-nums {{ $isCancelled ? 'line-through' : '' }}">${{ number_format((float) $movement->amount, 2) }}</span></p>
                                        <p class="mt-1 text-sm leading-relaxed break-words text-slate-600 dark:text-zinc-300">
                                            {{ $movement->description }} · Solicitó: {{ $movement->createdBy?->name ?? '—' }}
                                        </p>
                                        @if(! $isPending && $movement->authorizedBy)
                                            <p class="text-sm leading-relaxed break-words text-slate-600 dark:text-zinc-300">{{ $isCancelled ? 'Canceló' : 'Validó' }}: {{ $movement->authorizedBy->name }} · {{ $movement->authorized_at?->format('d/m/Y H:i') }}</p>
                                        @endif
                                        @if($isCancelled && $movement->cancellation_reason)
                                            <p class="text-sm leading-relaxed break-words text-slate-600 dark:text-zinc-300">Motivo: {{ $movement->cancellation_reason }}</p>
                                        @endif
                                    </div>
                                    <div class="flex flex-col gap-2 sm:items-end">
                                        <span class="text-sm font-medium {{ $movement->approval_status === 'approved' ? 'text-emerald-800 dark:text-emerald-300' : ($isCancelled ? 'text-rose-700 dark:text-rose-400' : 'text-amber-800 dark:text-amber-300') }}">{{ ['pending' => 'Pendiente', 'approved' => 'Validado', 'rejected' => 'Cancelado'][$movement->approval_status] ?? $movement->approval_status }}</span>
                                        @if($isOpen && $isPending && $movement->movement_type === 'manual')
                                            @can('cash.movements.authorize')
                                                @if($blockedReason)
                                                    <p class="max-w-xs text-sm text-slate-600 dark:text-zinc-300 sm:text-right">{{ $blockedReason }}</p>
                                                @else
                                                    <div class="grid grid-cols-2 gap-2 sm:flex">
                                                        <x-w-button label="Validar" icon="check" positive class="min-h-11" spinner="validateMovement({{ $movement->id }})"
                                                            wire:loading.attr="disabled" wire:target="validateMovement({{ $movement->id }})"
                                                            wire:confirm="¿Validar este movimiento de ${{ number_format((float) $movement->amount, 2) }}?"
                                                            wire:click="validateMovement({{ $movement->id }})" />
                                                        <x-w-button label="Cancelar" icon="x-mark" negative flat class="min-h-11" spinner="startCancel({{ $movement->id }})"
                                                            wire:click="startCancel({{ $movement->id }})" />
                                                    </div>
                                                @endif
                                            @endcan
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-sm text-slate-600 dark:text-zinc-300">
                                    <p>No hay movimientos registrados en este turno.</p>
                                    @if($isOpen && auth()->user()->can('cash.movements.create') && (int) $session->responsible_user_id === auth()->id())
                                        <x-w-button type="button" label="Registrar el primer movimiento" icon="plus" outline secondary class="mt-3 min-h-11"
                                            x-on:click="$el.closest('section').querySelector('[data-movement-amount] input:not([type=hidden])')?.focus()" />
                                    @endif
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
                </div>
            </section>
        @empty
            <div
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-semibold text-slate-800 dark:text-zinc-200">No hay turnos para mostrar</p>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-300">Ajusta los filtros o abre un nuevo turno para
                    comenzar.</p>
            </div>
        @endforelse
    </div>
    <div>{{ $sessions->links() }}</div>

    <x-w-modal-card title="Cancelar movimiento" wire:model="showCancel">
        <p class="text-sm font-semibold break-words text-slate-900 dark:text-white">{{ $cancelSummary }}</p>
        <p class="mt-1 mb-4 text-sm text-slate-600 dark:text-zinc-300">No se borra: queda en el historial como Cancelado y no afecta el efectivo. Esta acción no se puede deshacer.</p>
        <x-w-textarea label="Motivo de la cancelación" wire:model="cancelReason" rows="2" maxlength="255" placeholder="Ej. Se capturó dos veces" />

        <x-slot name="footer" class="flex justify-end gap-x-3">
            <x-w-button flat label="Volver" class="min-h-11" wire:click="$set('showCancel', false)" />
            <x-w-button negative label="Cancelar movimiento" class="min-h-11" wire:click="cancelMovement" spinner="cancelMovement" wire:loading.attr="disabled" wire:target="cancelMovement" />
        </x-slot>
    </x-w-modal-card>

    <x-w-modal-card title="Cerrar turno" wire:model="showClose" persistent>
        @if($closingSessionId)
            @php
                $money = fn (float $value) => ($value < 0 ? '-' : '') . '$' . number_format(abs($value), 2);
                $countedNow = (float) \App\Services\Cash\CloseCashSession::total(collect($counts)->mapWithKeys(fn ($quantity, $denomination) => [str_replace('_', '.', $denomination) => max(0, (int) $quantity)])->all());
                $diffNow = round($countedNow - $closingExpected, 2);
                $diffTone = $diffNow < 0 ? 'text-rose-700 dark:text-rose-300' : ($diffNow > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-emerald-700 dark:text-emerald-300');
                $diffText = $diffNow < 0 ? 'Faltan ' . $money(abs($diffNow)) : ($diffNow > 0 ? 'Sobran ' . $money($diffNow) : 'Cuadrado: sin diferencia');
            @endphp

            <div class="mb-4 flex items-center gap-2" aria-label="Progreso del cierre">
                <span class="rounded-md px-2 py-1 text-sm font-semibold {{ $closeStep === 1 ? 'bg-slate-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-slate-200 text-slate-800 dark:bg-zinc-700 dark:text-zinc-100' }}">1. Contar efectivo</span>
                <span class="rounded-md px-2 py-1 text-sm font-semibold {{ $closeStep === 2 ? 'bg-slate-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-slate-200 text-slate-800 dark:bg-zinc-700 dark:text-zinc-100' }}">2. Confirmar y cerrar</span>
            </div>

            @if($closeStep === 1)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach(\App\Services\Cash\CloseCashSession::DENOMINATIONS as $denomination)
                        @php $key = str_replace('.', '_', (string) $denomination); @endphp
                        <div class="min-w-0" wire:key="closing-denomination-{{ $key }}">
                            <x-w-number min="0" step="1" label="${{ number_format($denomination, 2) }} · cantidad"
                                wire:model.live="counts.{{ $key }}" x-on:focusin="$event.target.select()" />
                            <p class="mt-1 text-sm tabular-nums text-slate-600 dark:text-zinc-300">{{ (int) ($counts[$key] ?? 0) }} × ${{ number_format($denomination, 2) }} = {{ $money((int) ($counts[$key] ?? 0) * $denomination) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            @php $hideExpected = config('cash.blind_close') && $closeStep === 1; @endphp
            <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 p-4 text-sm dark:border-zinc-700 {{ $hideExpected ? 'sm:grid-cols-1' : 'sm:grid-cols-3' }}">
                @unless($hideExpected)
                    <p class="text-slate-600 dark:text-zinc-300">Esperado <span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money($closingExpected) }}</span></p>
                @endunless
                <p class="text-slate-600 dark:text-zinc-300">Contado <span class="block text-base font-semibold tabular-nums text-slate-900 dark:text-white">{{ $money($countedNow) }}</span></p>
                @unless($hideExpected)
                    <p class="text-slate-600 dark:text-zinc-300" aria-live="polite">Diferencia <span class="block text-base font-semibold tabular-nums {{ $diffTone }}">{{ $diffText }}</span></p>
                @endunless
            </div>
            @if($hideExpected)
                <p class="mt-2 text-sm text-slate-600 dark:text-zinc-300">Cierre a ciegas: el esperado y la diferencia se muestran al confirmar.</p>
            @endif

            @error('counts') <p role="alert" class="mt-3 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p> @enderror

            @if(config('cash.blind_close') ? $closeStep === 2 : $closeStep === 1)
                <div class="mt-4">
                    <x-w-textarea label="{{ $diffNow != 0 ? 'Motivo de la diferencia (obligatorio)' : 'Notas de cierre (opcional)' }}" wire:model="notes" rows="2" placeholder="Explica qué pasó con el efectivo" />
                </div>
            @endif
            @if($closeStep === 2)
                @if($countedNow <= 0 && $closingExpected > 0)
                    <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 p-3 dark:border-amber-700 dark:bg-amber-950/30">
                        <p class="mb-2 text-sm font-semibold text-amber-900 dark:text-amber-200">Contaste $0.00 pero se esperaban {{ $money($closingExpected) }}. ¿Confirmas?</p>
                        <x-w-checkbox label="Confirmo que no hay efectivo en caja" wire:model.live="confirmZero" />
                    </div>
                @endif
                @if(! config('cash.blind_close') && trim($notes) !== '')
                    <p class="mt-4 text-sm text-slate-700 dark:text-zinc-200"><span class="font-semibold">Notas:</span> {{ $notes }}</p>
                @endif
            @endif
        @endif

        <x-slot name="footer" class="flex justify-end gap-x-3">
            <x-w-button flat label="Cancelar" class="min-h-11" wire:click="$set('showClose', false)" />
            @if($closeStep === 1)
                <x-w-button primary label="Continuar" class="min-h-11" wire:click="reviewClose" spinner="reviewClose" />
            @else
                <x-w-button flat label="Volver a contar" class="min-h-11" wire:click="$set('closeStep', 1)" />
                <x-w-button primary label="Cerrar turno" icon="lock-closed" class="min-h-11" wire:click="close({{ (int) $closingSessionId }})" spinner="close" wire:loading.attr="disabled" wire:target="close" />
            @endif
        </x-slot>
    </x-w-modal-card>
</div>
