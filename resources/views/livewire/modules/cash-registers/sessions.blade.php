<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">Turnos de
                    {{ $cashRegister->name }}
                </h1>
                <span
                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">Caja
                    {{ $cashRegister->code ?? '' }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Administra la apertura, los movimientos y el
                arqueo de efectivo.</p>
        </div>
        <x-w-button label="Volver" icon="arrow-left" flat :href="route('cash-registers.index')" wire:navigate />
    </div>

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">
        @can('cash.registers.assign')
            <section class="min-w-0 rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:col-span-12">
                <div class="border-b border-slate-200 bg-slate-50/70 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/60">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Asignar responsable de la caja</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-zinc-400">La reasignación requiere un motivo y sólo está disponible sin turno abierto.</p>
                </div>
                <form wire:submit="assign" class="grid gap-3 p-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_auto] md:items-end">
                    <div class="min-w-0"><x-w-select label="Empleado" wire:model="assignmentUserId" :options="$assignableUsers" option-label="name" option-value="id" placeholder="Selecciona empleado" /></div>
                    <div class="min-w-0"><x-w-input label="Motivo de asignación" wire:model="assignmentReason" /></div>
                    <x-w-button type="submit" label="Asignar caja" primary wire:loading.attr="disabled" wire:target="assign" class="min-h-11" />
                    @error('assignmentUserId') <p role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400 md:col-span-3">{{ $message }}</p> @enderror
                    @error('assignmentReason') <p role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400 md:col-span-3">{{ $message }}</p> @enderror
                </form>
            </section>
        @endcan
        <section
            class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 {{ $mayOpen && auth()->user()->can('cash.sessions.open') ? 'lg:col-span-5' : 'lg:col-span-12' }}">
            <div class="mb-4 flex items-center gap-2">
                <span
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300"><svg
                        class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6.75h16.5M6.75 12h10.5m-7.5 5.25h4.5" />
                    </svg></span>
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Filtrar turnos</h2>
                    <p class="text-xs text-slate-500 dark:text-zinc-400">Consulta por estado o fecha de apertura.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <x-w-select label="Estado" wire:model.live="filterStatus" :options="[['name' => 'Todos', 'id' => ''], ['name' => 'Abiertos', 'id' => 'open'], ['name' => 'Cerrados', 'id' => 'closed'], ['name' => 'En revisión', 'id' => 'pending_review'], ['name' => 'Rechazados', 'id' => 'review_rejected']]" option-label="name"
                    option-value="id" />
                <x-w-input type="date" label="Fecha de apertura" wire:model.live="filterDate" />
            </div>
        </section>

        @if($mayOpen && auth()->user()->can('cash.sessions.open'))
            <section
                class="min-w-0 rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900 lg:col-span-7">
                <div class="space-y-4 p-4">
                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400"><svg
                            class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                        </svg></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Abrir un turno</h2>
                        <p class="text-xs text-slate-600 dark:text-zinc-400">Responsable: {{ auth()->user()->name }}. Cuenta el fondo inicial por denominación.</p>
                    </div>
                </div>
                <form wire:submit="open" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-6">
                        @foreach(\App\Services\Cash\CloseCashSession::DENOMINATIONS as $denomination)
                            <div class="min-w-0" wire:key="opening-denomination-{{ str_replace('.', '_', (string) $denomination) }}"><x-w-input type="number" min="0" step="1" label="$ {{ $denomination }}" wire:model.live="openingCounts.{{ str_replace('.', '_', (string) $denomination) }}" /></div>
                        @endforeach
                    </div>
                    <p class="border-t border-slate-200 pt-3 text-sm font-semibold tabular-nums text-slate-900 dark:border-zinc-700 dark:text-white">Fondo calculado: ${{ number_format(\App\Services\Cash\CloseCashSession::total(\App\Services\Cash\CloseCashSession::normalizeCounts(collect($openingCounts)->mapWithKeys(fn ($quantity, $denomination) => [str_replace('_', '.', $denomination) => max(0, (int) $quantity)])->all())), 2) }}</p>
                    @error('openingCounts') <p role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    <x-w-button type="submit" label="Abrir turno" positive icon="lock-open" wire:loading.attr="disabled"
                        wire:target="open" wire:confirm="¿Confirmas el fondo inicial contado y la apertura de este turno?" class="min-h-10" />
                </form>
                </div>
            </section>
        @endif
    </div>

    <div class="space-y-4">
        @forelse($sessions as $session)
            @php
                $isOpen = $session->status === 'open';
                $approvedIn = (float) $session->cashMovements->where('approval_status', 'approved')->where('direction', 'in')->sum('amount');
                $approvedOut = (float) $session->cashMovements->where('approval_status', 'approved')->where('direction', 'out')->sum('amount');
                $pendingMovements = $session->cashMovements->where('approval_status', 'pending')->count();
            @endphp
            <section wire:key="session-{{ $session->id }}"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div
                    class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700 dark:bg-zinc-800/60">
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $isOpen ? 'bg-emerald-600/10 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-slate-200 text-slate-600 dark:bg-zinc-700 dark:text-zinc-300' }}"><svg
                                class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                            </svg></span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Turno #{{ $session->id }}
                                </h2><span
                                    class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $isOpen ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-200 text-slate-700 dark:bg-zinc-700 dark:text-zinc-300' }}">{{ ['open' => 'Abierto', 'pending_review' => 'En revisión', 'review_rejected' => 'Rechazado', 'closed' => 'Cerrado'][$session->status] ?? $session->status }}</span>
                            </div>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-zinc-400">Responsable {{ $session->responsibleUser?->name ?? '—' }} · Abrió
                                {{ $session->openedBy?->name ?? '—' }} · {{ $session->opened_at->format('d/m/Y H:i') }} ·
                                Fondo <span
                                    class="font-semibold tabular-nums">${{ number_format((float) $session->opening_amount, 2) }}</span>
                            </p>
                        </div>
                    </div>
                    @if (!$isOpen)<x-w-button label="Imprimir arqueo" icon="printer" xs flat target="_blank"
                    :href="route('cash-registers.sessions.print', [$cashRegister, $session])" />@endif
                </div>

                <div class="space-y-5 p-4 sm:p-5">
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-xs text-slate-500 dark:text-zinc-400">Ingresos aprobados</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">${{ number_format($approvedIn, 2) }}</span>
                        </div>
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-xs text-slate-500 dark:text-zinc-400">Salidas aprobadas</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-slate-800 dark:text-zinc-200">${{ number_format($approvedOut, 2) }}</span>
                        </div>
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span class="block text-xs text-slate-500 dark:text-zinc-400">Pendientes</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-amber-700 dark:text-amber-400">{{ $pendingMovements }}</span>
                        </div>
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <span
                                class="block text-xs text-slate-500 dark:text-zinc-400">{{ $isOpen ? 'Efectivo esperado' : 'Diferencia' }}</span><span
                                class="mt-1 block text-sm font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format($isOpen ? $summary->expected($session) : (float) $session->cash_difference, 2) }}</span>
                        </div>
                    </div>

                    @if ($isOpen)
                        <div class="grid grid-cols-1 items-start gap-4 2xl:grid-cols-2">
                            @if(auth()->user()->can('cash.movements.create') && (int) $session->responsible_user_id === auth()->id())
                                <div class="min-w-0 rounded-lg border border-slate-200 p-4 dark:border-zinc-700">
                                    <div class="mb-3">
                                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Registrar movimiento</h3>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400">Solicita un ingreso o retiro para
                                            autorización.</p>
                                    </div>
                                    <form wire:submit="record({{ $session->id }})" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <x-w-select label="Categoría" wire:model.live="category" :options="[['name' => 'Retiro', 'id' => 'withdrawal'], ['name' => 'Gasto', 'id' => 'expense'], ['name' => 'Devolución', 'id' => 'refund'], ['name' => 'Depósito', 'id' => 'deposit'], ['name' => 'Ajuste', 'id' => 'adjustment'], ['name' => 'Corrección', 'id' => 'correction']]" option-label="name" option-value="id" />
                                        <x-w-input type="number" min="0.01" step="0.01" label="Importe" wire:model="amount"
                                            prefix="$" />
                                        <div class="sm:col-span-2"><x-w-input label="Motivo" wire:model="reason"
                                                placeholder="Describe el movimiento" /></div>
                                        @error('amount')
                                            <p class="text-xs font-medium text-rose-600 dark:text-rose-400 sm:col-span-2">{{ $message }}
                                        </p> @enderror @error('reason')
                                            <p class="text-xs font-medium text-rose-600 dark:text-rose-400 sm:col-span-2">{{ $message }}
                                        </p> @enderror
                                        <div class="sm:col-span-2"><x-w-button type="submit" label="Solicitar movimiento"
                                                icon="plus" flat wire:loading.attr="disabled" wire:target="record" /></div>
                                    </form>
                                </div>
                            @endif
                            @if(auth()->user()->can('cash.sessions.close') && (int) $session->responsible_user_id === auth()->id())
                                <div class="min-w-0 rounded-lg border border-slate-200 p-4 dark:border-zinc-700">
                                    <div class="mb-3">
                                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Arqueo por denominación
                                        </h3>
                                        <p class="text-xs text-slate-500 dark:text-zinc-400">Captura la cantidad contada para cerrar
                                            el turno.</p>
                                    </div>
                                    <form wire:submit="close({{ $session->id }})" class="space-y-3">
                                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 2xl:grid-cols-3">
                                            @foreach(\App\Services\Cash\CloseCashSession::DENOMINATIONS as $denomination)<div class="min-w-0" wire:key="closing-denomination-{{ $session->id }}-{{ str_replace('.', '_', (string) $denomination) }}"><x-w-input
                                                type="number" min="0" step="1" label="$ {{ $denomination }}"
                                            wire:model.live="counts.{{ str_replace('.', '_', (string) $denomination) }}" /></div>@endforeach
                                        </div>
                                        <div class="grid grid-cols-1 gap-2 border-t border-slate-200 pt-3 text-sm dark:border-zinc-700 sm:grid-cols-3">
                                            <p class="text-slate-500 dark:text-zinc-400">Esperado <span class="block font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format($summary->expected($session), 2) }}</span></p>
                                            <p class="text-slate-500 dark:text-zinc-400">Contado <span class="block font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format(\App\Services\Cash\CloseCashSession::total(collect($counts)->mapWithKeys(fn ($quantity, $denomination) => [str_replace('_', '.', $denomination) => max(0, (int) $quantity)])->all()), 2) }}</span></p>
                                            <p class="text-slate-500 dark:text-zinc-400">Diferencia <span class="block font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format(\App\Services\Cash\CloseCashSession::total(collect($counts)->mapWithKeys(fn ($quantity, $denomination) => [str_replace('_', '.', $denomination) => max(0, (int) $quantity)])->all()) - $summary->expected($session), 2) }}</span></p>
                                        </div>
                                        <x-w-textarea label="Motivo de diferencia / notas de cierre" wire:model="notes" rows="2"
                                            placeholder="Observaciones opcionales" />
                                        @error('counts')
                                            <p role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}
                                        </p> @enderror
                                        <x-w-button type="submit" label="Guardar conteo y enviar cierre" icon="lock-closed" primary
                                            wire:confirm="¿Cerrar este turno con el arqueo capturado?" wire:loading.attr="disabled"
                                            wire:target="close" class="w-full" />
                                    </form>
                                </div>
                            @endif
                        </div>
                    @else
                        @if($session->status === 'pending_review' && auth()->user()->can('cash.differences.approve') && (int) $session->closed_by !== auth()->id())
                            <div class="space-y-3 rounded-lg border border-amber-200 bg-amber-50/50 p-4 dark:border-amber-900/70 dark:bg-amber-950/10">
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">Diferencia pendiente de revisión: <span class="tabular-nums">${{ number_format((float) $session->cash_difference, 2) }}</span></p>
                                <x-w-textarea label="Motivo de la decisión" wire:model="reviewReason" />
                                @error('reviewReason') <p role="alert" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                <div class="flex flex-wrap gap-2"><x-w-button label="Aprobar cierre" wire:click="review({{ $session->id }}, true)" wire:loading.attr="disabled" wire:target="review" positive /><x-w-button label="Rechazar e iniciar incidencia" wire:click="review({{ $session->id }}, false)" wire:loading.attr="disabled" wire:target="review" negative flat /></div>
                            </div>
                        @endif
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50/70 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                                <p><span class="block text-xs text-slate-500 dark:text-zinc-400">Esperado</span><span
                                        class="font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format((float) $session->expected_cash, 2) }}</span>
                                </p>
                                <p><span class="block text-xs text-slate-500 dark:text-zinc-400">Contado</span><span
                                        class="font-semibold tabular-nums text-slate-900 dark:text-white">${{ number_format((float) $session->counted_cash, 2) }}</span>
                                </p>
                                <p><span class="block text-xs text-slate-500 dark:text-zinc-400">Resultado</span><span
                                        class="font-semibold text-slate-900 dark:text-white">{{ $session->cash_difference > 0 ? 'Sobrante' : ($session->cash_difference < 0 ? 'Faltante' : 'Sin diferencia') }}</span>
                                </p>
                            </div>
                            <p
                                class="mt-3 border-t border-slate-200 pt-3 text-xs text-slate-500 dark:border-zinc-700 dark:text-zinc-400">
                                Cerró {{ $session->closedBy?->name ?? '—' }} · {{ $session->closed_at?->format('d/m/Y H:i') }}
                            </p>
                        </div>
                    @endif

                    <div>
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Movimientos</h3><span
                                class="text-xs text-slate-500 dark:text-zinc-400">{{ $session->cashMovements->count() }}
                                registrados</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-zinc-700">
                            @forelse($session->cashMovements as $movement)
                                <div wire:key="movement-{{ $movement->id }}"
                                    class="flex flex-col gap-3 border-b border-slate-200 p-3 last:border-b-0 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-slate-900 dark:text-zinc-100"><span
                                                class="mr-1 inline-flex rounded-md px-1.5 py-0.5 text-xs font-semibold {{ $movement->direction === 'in' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-300' }}">{{ $movement->direction === 'in' ? 'Ingreso' : 'Salida' }}</span>
                                            ${{ number_format((float) $movement->amount, 2) }}</p>
                                        <p class="mt-1 text-xs leading-relaxed break-words text-slate-500 dark:text-zinc-400">
                                            {{ $movement->description }} · Solicitó: {{ $movement->createdBy?->name ?? '—' }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2"><span
                                            class="text-xs font-medium {{ $movement->approval_status === 'approved' ? 'text-emerald-700 dark:text-emerald-400' : ($movement->approval_status === 'rejected' ? 'text-rose-700 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400') }}">{{ ['pending' => 'Pendiente', 'approved' => 'Aprobado', 'rejected' => 'Rechazado'][$movement->approval_status] ?? $movement->approval_status }}</span>
                                        @if($movement->approval_status === 'pending') @can('cash.movements.authorize')
                                            @if($movement->created_by !== auth()->id())<x-w-button label="Aprobar" xs positive
                                                wire:confirm="¿Aprobar este movimiento?"
                                                wire:click="decide({{ $movement->id }}, true)" /><x-w-button label="Rechazar" xs
                                                negative flat wire:confirm="¿Rechazar este movimiento?"
                                        wire:click="decide({{ $movement->id }}, false)" />@endif @endcan @endif
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-sm text-slate-500 dark:text-zinc-400">No hay movimientos
                                    registrados en este turno.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        @empty
            <div
                class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <p class="text-sm font-semibold text-slate-800 dark:text-zinc-200">No hay turnos para mostrar</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Ajusta los filtros o abre un nuevo turno para
                    comenzar.</p>
            </div>
        @endforelse
    </div>
    <div>{{ $sessions->links() }}</div>
</div>
