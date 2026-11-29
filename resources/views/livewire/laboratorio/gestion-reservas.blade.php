<div class="space-y-5">
    @error('pago') <p class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $message }}</p> @enderror
    @error('reserva') <p class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $message }}</p> @enderror

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-[1400px] w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3">Reserva</th>
                    <th scope="col" class="px-4 py-3">Cita</th>
                    <th scope="col" class="px-4 py-3">Cliente</th>
                    <th scope="col" class="px-4 py-3">Paciente</th>
                    <th scope="col" class="px-4 py-3">Pruebas</th>
                    <th scope="col" class="px-4 py-3">Pagos</th>
                    <th scope="col" class="px-4 py-3">Total</th>
                    <th scope="col" class="px-4 py-3">Estado</th>
                    <th scope="col" class="px-4 py-3">Gestión</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($reservas as $reserva)
                    @php
                        $estadoReserva = match ($reserva->estado) {
                            \App\Models\Reserva::ESTADO_PENDIENTE_PAGO => ['label' => 'Pendiente de pago', 'class' => 'bg-warning-100 text-warning-800'],
                            \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO => ['label' => 'Pendiente de revisión del laboratorio', 'class' => 'bg-info-100 text-info-700'],
                            \App\Models\Reserva::ESTADO_ACEPTADA => ['label' => 'Confirmada', 'class' => 'bg-success-100 text-success-800'],
                            \App\Models\Reserva::ESTADO_RECHAZADA => ['label' => 'Rechazada', 'class' => 'bg-danger-100 text-danger-800'],
                            \App\Models\Reserva::ESTADO_CANCELADA => ['label' => 'Cancelada', 'class' => 'bg-slate-100 text-slate-700'],
                            \App\Models\Reserva::ESTADO_EXPIRADA => ['label' => 'Expirada', 'class' => 'bg-slate-100 text-slate-700'],
                            \App\Models\Reserva::ESTADO_COMPLETADA => ['label' => 'Completada', 'class' => 'bg-success-100 text-success-800'],
                            default => ['label' => ucfirst(str_replace('_', ' ', $reserva->estado)), 'class' => 'bg-slate-100 text-slate-700'],
                        };
                    @endphp
                    <tr wire:key="reserva-{{ $reserva->id }}" class="align-top hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900">
                            #{{ $reserva->id }}
                            <p class="mt-1 text-xs font-normal text-slate-500">Recibida {{ $reserva->created_at->format('d/m/Y') }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <p class="font-medium text-slate-900">{{ $reserva->fecha_preferida->format('d/m/Y') }}</p>
                            <p class="text-slate-600">{{ substr($reserva->hora_preferida, 0, 5) }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="font-medium text-slate-900">{{ $reserva->comprador->name }}</p>
                            <p class="text-slate-600">{{ $reserva->comprador->email }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <p class="font-medium text-slate-900">{{ $reserva->paciente_nombres }} {{ $reserva->paciente_apellidos }}</p>
                            <p class="text-slate-600">{{ $reserva->paciente_nacionalidad }}-{{ $reserva->paciente_cedula }}</p>
                            <p class="text-xs text-slate-500">Nac. {{ $reserva->fecha_nacimiento_paciente->format('d/m/Y') }}</p>
                        </td>
                        <td class="px-4 py-4">
                            <ul class="space-y-1">
                                @foreach ($reserva->items as $item)
                                    <li>{{ $item->nombre_prueba }} × {{ $item->cantidad }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="min-w-64 px-4 py-4">
                            @forelse ($reserva->pagos as $pago)
                                <div wire:key="pago-{{ $pago->id }}"
                                    @class(['space-y-1', 'border-t border-slate-200 pt-2 mt-2' => ! $loop->first])>
                                    <p class="font-medium text-slate-900">{{ ucfirst(str_replace('_', ' ', $pago->metodo)) }} · {{ ucfirst(str_replace('_', ' ', $pago->estado)) }}</p>
                                    <p class="text-xs text-slate-600">
                                        Ref: {{ $pago->referencia ?: '—' }} · {{ number_format((float) $pago->monto_bs, 2, ',', '.') }} Bs
                                    </p>
                                    @if ($pago->comprobante_path)
                                        <a href="{{ route('reservas.pagos.comprobante', $pago) }}" class="text-brand-600 underline">
                                            Ver comprobante
                                        </a>
                                    @endif
                                    @if ($pago->estado === \App\Models\ReservaPago::ESTADO_COMPROBANTE_RECIBIDO)
                                        <button type="button" wire:click="verificarPago({{ $pago->id }})"
                                            class="block rounded bg-brand-600 px-2 py-1 text-xs font-semibold text-white">
                                            Confirmar pago recibido
                                        </button>
                                        <div class="flex flex-wrap gap-1">
                                            <input wire:key="motivo-comprobante-{{ $pago->id }}"
                                                wire:model="motivosComprobante.{{ $pago->id }}"
                                                placeholder="Motivo de rechazo"
                                                class="w-36 rounded border-slate-300 text-xs">
                                            <button type="button" wire:click="rechazarComprobante({{ $pago->id }})"
                                                class="rounded border border-danger-300 px-2 py-1 text-xs font-semibold text-danger-700">
                                                Rechazar pago
                                            </button>
                                        </div>
                                        @error('motivosComprobante.'.$pago->id)
                                            <p class="text-xs text-danger-600">{{ $message }}</p>
                                        @enderror
                                    @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_RECHAZADO)
                                        <p class="text-xs text-danger-700">
                                            Rechazado: {{ $pago->observacion_rechazo }} · {{ $pago->rechazado_en?->format('d/m/Y H:i') }}
                                        </p>
                                    @endif
                                    @if ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSO_PENDIENTE)
                                        <div class="space-y-1">
                                            <input wire:key="referencia-reembolso-{{ $pago->id }}"
                                                wire:model="referenciasReembolso.{{ $pago->id }}"
                                                placeholder="Referencia del reembolso"
                                                class="w-full rounded border-slate-300 text-xs">
                                            <button type="button" wire:click="registrarReembolso({{ $pago->id }})"
                                                class="rounded bg-success-700 px-2 py-1 text-xs font-semibold text-white">
                                                Registrar reembolso
                                            </button>
                                        </div>
                                        @error('referenciasReembolso.'.$pago->id)
                                            <p class="text-xs text-danger-600">{{ $message }}</p>
                                        @enderror
                                        <p class="text-xs text-slate-500">El reembolso se procesa fuera de la plataforma.</p>
                                    @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSADO)
                                        <p class="text-xs text-success-700">
                                            Reembolso: {{ $pago->referencia_reembolso }} · {{ $pago->reembolsado_en?->format('d/m/Y H:i') }}
                                        </p>
                                    @endif
                                </div>
                            @empty
                                <span class="text-slate-500">Sin pagos registrados</span>
                            @endforelse
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <p class="font-semibold text-slate-900">${{ number_format((float) $reserva->total_usd, 2) }} USD</p>
                            <p>{{ number_format((float) $reserva->total_bs, 2, ',', '.') }} Bs</p>
                            <p class="text-xs text-slate-500">Tasa: {{ number_format((float) $reserva->tasa_bcv, 3, ',', '.') }}</p>
                        </td>
                        <td class="min-w-56 px-4 py-4">
                            <span @class(['inline-flex rounded-full px-3 py-1 text-xs font-semibold', $estadoReserva['class']])>
                                {{ $estadoReserva['label'] }}
                            </span>
                            @if ($reserva->observacion_laboratorio)
                                <p class="mt-2 rounded bg-warning-50 p-2 text-xs text-warning-900">{{ $reserva->observacion_laboratorio }}</p>
                            @endif
                        </td>
                        <td class="min-w-56 px-4 py-4">
                            <div class="space-y-2">
                                @if ($reserva->estado === \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                                    <button type="button" wire:click="aceptarReserva({{ $reserva->id }})"
                                        class="w-full rounded bg-success-700 px-3 py-2 text-xs font-semibold text-white">
                                        Confirmar cita
                                    </button>
                                    <input wire:key="motivo-rechazo-reserva-{{ $reserva->id }}"
                                        wire:model="motivosRechazoReserva.{{ $reserva->id }}"
                                        placeholder="Motivo de rechazo"
                                        class="w-full rounded border-slate-300 text-xs">
                                    @error('motivosRechazoReserva.'.$reserva->id)
                                        <p class="text-xs text-danger-600">{{ $message }}</p>
                                    @enderror
                                    <button type="button" wire:click="rechazarReserva({{ $reserva->id }})"
                                        class="w-full rounded bg-danger-700 px-3 py-2 text-xs font-semibold text-white">
                                        Rechazar y reembolsar
                                    </button>
                                @endif
                                @if ($reserva->estado === \App\Models\Reserva::ESTADO_ACEPTADA)
                                    <button type="button" wire:click="marcarRealizada({{ $reserva->id }})"
                                        class="w-full rounded bg-brand-600 px-3 py-2 text-xs font-semibold text-white">
                                        Marcar prueba realizada
                                    </button>
                                @endif
                                @if (in_array($reserva->estado, [
                                    \App\Models\Reserva::ESTADO_PENDIENTE_PAGO,
                                    \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                                    \App\Models\Reserva::ESTADO_ACEPTADA,
                                ], true) && $reserva->prueba_realizada_en === null)
                                    <input wire:key="motivo-cancelacion-{{ $reserva->id }}"
                                        wire:model="motivosCancelacion.{{ $reserva->id }}"
                                        placeholder="Motivo de cancelación (opcional)"
                                        class="w-full rounded border-slate-300 text-xs">
                                    @error('motivosCancelacion.'.$reserva->id)
                                        <p class="text-xs text-danger-600">{{ $message }}</p>
                                    @enderror
                                    <button type="button" wire:click="cancelarReserva({{ $reserva->id }})"
                                        wire:confirm="¿Cancelar? Si hubo un pago, quedará pendiente el reembolso completo."
                                        class="w-full rounded border border-danger-300 px-3 py-2 text-xs text-danger-700">
                                        Cancelar reserva
                                    </button>
                                @endif
                                @if (
                                    $reserva->estado !== \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO
                                    && $reserva->estado !== \App\Models\Reserva::ESTADO_ACEPTADA
                                    && ! in_array($reserva->estado, [
                                        \App\Models\Reserva::ESTADO_PENDIENTE_PAGO,
                                    ], true)
                                )
                                    <span class="text-xs text-slate-400">Sin acciones disponibles</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-10 text-center text-slate-600">Aún no has recibido reservas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $reservas->links() }}</div>
</div>
