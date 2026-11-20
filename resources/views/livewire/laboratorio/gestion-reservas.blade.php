<div class="space-y-5">
    @error('pago') <p class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('reserva') <p class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('motivo') <p class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p> @enderror
    @error('referenciaReembolso') <p class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p> @enderror

    @forelse ($reservas as $reserva)
        <article class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">Reserva #{{ $reserva->id }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ $reserva->fecha_preferida->format('d/m/Y') }} · {{ substr($reserva->hora_preferida, 0, 5) }}
                    </p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm">{{ ucfirst(str_replace('_', ' ', $reserva->estado)) }}</span>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <h4 class="text-sm font-semibold text-slate-700">Cliente</h4>
                    <p>{{ $reserva->comprador->name }}</p>
                    <p class="text-sm text-slate-600">{{ $reserva->comprador->email }}</p>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-slate-700">Paciente</h4>
                    <p>{{ $reserva->paciente_nombres }} {{ $reserva->paciente_apellidos }}</p>
                    <p class="text-sm text-slate-600">{{ $reserva->paciente_nacionalidad }}-{{ $reserva->paciente_cedula }}</p>
                    <p class="text-sm text-slate-600">Nacimiento: {{ $reserva->fecha_nacimiento_paciente->format('d/m/Y') }}</p>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-slate-700">Cotización</h4>
                    <p>${{ number_format((float) $reserva->total_usd, 2) }} USD</p>
                    <p>{{ number_format((float) $reserva->total_bs, 2, ',', '.') }} Bs</p>
                    <p class="text-sm text-slate-600">Tasa: {{ number_format((float) $reserva->tasa_bcv, 3, ',', '.') }}</p>
                </div>
            </div>
            <ul class="mt-4 list-inside list-disc text-sm text-slate-700">
                @foreach ($reserva->items as $item)
                    <li>{{ $item->nombre_prueba }} × {{ $item->cantidad }} — ${{ number_format((float) $item->subtotal_usd, 2) }}</li>
                @endforeach
            </ul>
            @if ($reserva->observacion_laboratorio)
                <p class="mt-3 rounded bg-amber-50 p-3 text-sm text-amber-900">{{ $reserva->observacion_laboratorio }}</p>
            @endif

            @foreach ($reserva->pagos as $pago)
                <div class="mt-4 rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="font-medium">Pago {{ str_replace('_', ' ', $pago->metodo) }} · {{ ucfirst(str_replace('_', ' ', $pago->estado)) }}</p>
                        @if ($pago->comprobante_path)
                            <a href="{{ route('reservas.pagos.comprobante', $pago) }}" class="text-sm text-indigo-700 underline">
                                Ver comprobante
                            </a>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-slate-600">Referencia: {{ $pago->referencia ?: '—' }} · Monto: {{ number_format((float) $pago->monto_bs, 2, ',', '.') }} Bs</p>
                    @if ($pago->estado === \App\Models\ReservaPago::ESTADO_COMPROBANTE_RECIBIDO)
                        <button type="button" wire:click="verificarPago({{ $pago->id }})"
                            class="mt-3 rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white">
                            Confirmar pago recibido
                        </button>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <input wire:model="motivo" placeholder="Motivo de rechazo"
                                class="rounded-md border-slate-300 text-sm">
                            <button type="button" wire:click="rechazarComprobante({{ $pago->id }})"
                                class="rounded-lg border border-red-300 px-3 py-2 text-sm font-semibold text-red-700">
                                Rechazar comprobante
                            </button>
                        </div>
                    @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_RECHAZADO)
                        <p class="mt-2 text-sm text-red-700">
                            Rechazado: {{ $pago->observacion_rechazo }} · {{ $pago->rechazado_en?->format('d/m/Y H:i') }}
                        </p>
                    @endif
                    @if ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSO_PENDIENTE)
                        <div class="mt-3 flex flex-wrap gap-2">
                            <input wire:model="referenciaReembolso" placeholder="Referencia del reembolso"
                                class="rounded-md border-slate-300 text-sm">
                            <button type="button" wire:click="registrarReembolso({{ $pago->id }})"
                                class="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                                Registrar reembolso realizado
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">El reembolso se procesa fuera de la plataforma.</p>
                    @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSADO)
                        <p class="mt-2 text-sm text-emerald-700">Reembolso: {{ $pago->referencia_reembolso }} · {{ $pago->reembolsado_en?->format('d/m/Y H:i') }}</p>
                    @endif
                </div>
            @endforeach

            @if ($reserva->estado === \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" wire:click="aceptarReserva({{ $reserva->id }})"
                        class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">
                        Confirmar cita
                    </button>
                    <div class="flex flex-wrap gap-2">
                        <input wire:model="motivo" placeholder="Motivo de rechazo"
                            class="rounded-md border-slate-300 text-sm">
                        <button type="button" wire:click="rechazarReserva({{ $reserva->id }})"
                            class="rounded-lg bg-red-700 px-4 py-2 font-semibold text-white">
                            Rechazar y reembolsar
                        </button>
                    </div>
                </div>
            @endif

            @if ($reserva->estado === \App\Models\Reserva::ESTADO_ACEPTADA)
                <button type="button" wire:click="marcarRealizada({{ $reserva->id }})"
                    class="mt-4 rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">
                    Marcar prueba realizada
                </button>
            @endif

            @if (in_array($reserva->estado, [
                \App\Models\Reserva::ESTADO_PENDIENTE_PAGO,
                \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                \App\Models\Reserva::ESTADO_ACEPTADA,
            ], true) && $reserva->prueba_realizada_en === null)
                <div class="mt-4 flex flex-wrap gap-2">
                    <input wire:model="motivo" placeholder="Motivo de cancelación (opcional)"
                        class="rounded-md border-slate-300 text-sm">
                    <button type="button" wire:click="cancelarReserva({{ $reserva->id }})"
                        wire:confirm="¿Cancelar? Si hubo un pago, quedará pendiente el reembolso completo."
                        class="rounded-lg border border-red-300 px-4 py-2 text-sm text-red-700">
                        Cancelar reserva
                    </button>
                </div>
            @endif
        </article>
    @empty
        <div class="rounded-xl bg-white p-8 text-center text-slate-600">Aún no has recibido reservas.</div>
    @endforelse
    <div>{{ $reservas->links() }}</div>
</div>
