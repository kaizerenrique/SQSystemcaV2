<div class="space-y-5">
    @if (session()->has('message'))
        <div class="flex items-start gap-3 rounded-lg border border-success-200 bg-success-50 p-4 text-sm text-success-800" role="status">
            <span class="font-medium">{{ session('message') }}</span>
        </div>
    @endif

    @if ($errors->hasAny(['pago', 'reserva', 'resultado', 'motivo']))
        <div class="rounded-lg border border-danger-200 bg-danger-50 p-4 text-sm text-danger-700" role="alert">
            {{ $errors->first('pago') ?: ($errors->first('reserva') ?: ($errors->first('resultado') ?: $errors->first('motivo'))) }}
        </div>
    @endif

    {{-- Cola de trabajo --}}
    <nav class="flex flex-wrap gap-2" aria-label="Filtrar reservas">
        @php
            $filtros = [
                'todas' => ['label' => 'Todas', 'total' => $totalReservas],
                'por_revisar' => ['label' => 'Por revisar pago', 'total' => $porRevisar],
                'por_asistencia' => ['label' => 'Por confirmar asistencia', 'total' => $conteos['programada'] ?? 0],
                'esperando_resultado' => ['label' => 'Esperando resultado', 'total' => $conteos['en_proceso'] ?? 0],
                'por_notificar' => ['label' => 'Por notificar', 'total' => $conteos['resultado_listo'] ?? 0],
                'completadas' => ['label' => 'Completadas', 'total' => $conteos['completada'] ?? 0],
            ];
        @endphp

        @foreach ($filtros as $clave => $opcion)
            <button type="button" wire:click="$set('filtro', '{{ $clave }}')"
                @class([
                    'inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                    'bg-brand-600 text-white' => $filtro === $clave,
                    'border border-slate-300 bg-white text-slate-600 hover:bg-slate-50' => $filtro !== $clave,
                ])
                @if ($filtro === $clave) aria-current="true" @endif>
                {{ $opcion['label'] }}
                <span @class([
                    'rounded-full px-1.5 text-xs',
                    'bg-white/20' => $filtro === $clave,
                    'bg-slate-100 text-slate-600' => $filtro !== $clave,
                ])>{{ $opcion['total'] }}</span>
            </button>
        @endforeach
    </nav>

    @forelse ($reservas as $reserva)
        @php
            $estado = $this->badgeReserva($reserva->estado);
            $cumplimiento = $this->badgeCumplimiento($reserva->estado_cumplimiento);
        @endphp

        <article wire:key="reserva-{{ $reserva->id }}" class="rounded-xl border border-slate-200 bg-white shadow-card">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <p class="text-base font-semibold text-slate-900">Reserva #{{ $reserva->id }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">Recibida el {{ $reserva->created_at->format('d/m/Y H:i') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $estado['class'] }}">
                        {{ $estado['label'] }}
                    </span>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $cumplimiento['class'] }}">
                        {{ $cumplimiento['label'] }}
                    </span>
                </div>
            </div>

            <div class="grid gap-4 px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Paciente</p>
                    <p class="mt-1 font-medium text-slate-900">{{ $reserva->paciente_nombres }} {{ $reserva->paciente_apellidos }}</p>
                    <p class="text-slate-600">{{ $reserva->paciente_nacionalidad }}-{{ $reserva->paciente_cedula }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Cita</p>
                    <p class="mt-1 font-medium text-slate-900">{{ $reserva->fecha_preferida->format('d/m/Y') }}</p>
                    <p class="text-slate-600">{{ substr($reserva->hora_preferida, 0, 5) }}</p>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Pruebas</p>
                    <ul class="mt-1 space-y-0.5 text-slate-700">
                        @foreach ($reserva->items as $item)
                            <li>{{ $item->nombre_prueba }} <span class="text-slate-500">× {{ $item->cantidad }}</span></li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total</p>
                    <p class="mt-1 font-semibold text-slate-900">${{ number_format((float) $reserva->total_usd, 2) }} USD</p>
                    <p class="text-slate-600">{{ number_format((float) $reserva->total_bs, 2, ',', '.') }} Bs</p>
                </div>
            </div>

            @if ($reserva->observacion_laboratorio)
                <p class="mx-5 mb-4 rounded-lg bg-warning-50 p-3 text-sm text-warning-900">
                    {{ $reserva->observacion_laboratorio }}
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($reserva->pagos->contains(fn ($pago) => $pago->estado === \App\Models\ReservaPago::ESTADO_COMPROBANTE_RECIBIDO))
                        <button type="button" wire:click="abrirDetalle({{ $reserva->id }})"
                            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                            Revisar comprobante
                        </button>
                    @elseif ($reserva->estado === \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                        <button type="button" wire:click="abrirDetalle({{ $reserva->id }})"
                            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                            Revisar pago
                        </button>
                    @elseif (
                        $reserva->estado === \App\Models\Reserva::ESTADO_ACEPTADA
                        && $reserva->asistencia_confirmada_en === null
                        && $reserva->estado_cumplimiento !== \App\Models\Reserva::CUMPLIMIENTO_NO_ASISTIO
                    )
                        <button type="button" wire:click="confirmarAsistencia({{ $reserva->id }})"
                            wire:confirm="¿Confirmar que el paciente asistió y la muestra fue tomada?"
                            class="rounded-lg bg-success-700 px-4 py-2 text-sm font-semibold text-white hover:bg-success-800">
                            Confirmar asistencia
                        </button>
                    @elseif ($reserva->estado_cumplimiento === \App\Models\Reserva::CUMPLIMIENTO_RESULTADO_LISTO)
                        <button type="button" wire:click="notificarResultado({{ $reserva->id }})"
                            wire:confirm="Se notificará al paciente y la reserva quedará completada. ¿Continuar?"
                            class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                            Notificar resultado
                        </button>
                    @elseif ($reserva->estado_cumplimiento === \App\Models\Reserva::CUMPLIMIENTO_EN_PROCESO)
                        <span class="inline-flex items-center gap-2 rounded-lg bg-warning-50 px-3 py-2 text-sm text-warning-900">
                            Esperando el resultado de la aplicación del laboratorio
                        </span>
                    @endif

                    <button type="button" wire:click="abrirDetalle({{ $reserva->id }})"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Ver detalle
                    </button>
                </div>

                @if ($reserva->resultado_entregado_en)
                    <p class="text-xs text-slate-500">Resultado entregado el {{ $reserva->resultado_entregado_en->format('d/m/Y H:i') }}</p>
                @endif
            </div>
        </article>
    @empty
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-sm font-semibold text-slate-900">Sin reservas en esta bandeja</p>
            <p class="mt-1 text-sm text-slate-500">Prueba con otro filtro o espera nuevas solicitudes.</p>
        </div>
    @endforelse

    <div>{{ $reservas->links() }}</div>

    {{-- Detalle y gestión --}}
    <x-dialog-modal wire:model="mostrarDetalle" maxWidth="2xl">
        <x-slot name="title">
            @if ($detalle)
                Reserva #{{ $detalle->id }} · {{ $detalle->comprador->name }}
            @else
                Reserva
            @endif
        </x-slot>

        <x-slot name="content">
            @if ($detalle)
                @php
                    $estado = $this->badgeReserva($detalle->estado);
                    $cumplimiento = $this->badgeCumplimiento($detalle->estado_cumplimiento);
                @endphp

                @if ($errors->hasAny(['pago', 'reserva', 'resultado', 'motivo']))
                    <div class="mb-4 rounded-lg border border-danger-200 bg-danger-50 p-3 text-sm text-danger-700">
                        {{ $errors->first('pago') ?: ($errors->first('reserva') ?: ($errors->first('resultado') ?: $errors->first('motivo'))) }}
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $estado['class'] }}">{{ $estado['label'] }}</span>
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $cumplimiento['class'] }}">{{ $cumplimiento['label'] }}</span>
                </div>

                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <p><span class="text-slate-500">Paciente:</span>
                            <span class="font-medium text-slate-900">{{ $detalle->paciente_nombres }} {{ $detalle->paciente_apellidos }}</span>
                        </p>
                        <p><span class="text-slate-500">Cédula:</span>
                            <span class="font-medium text-slate-900">{{ $detalle->paciente_nacionalidad }}-{{ $detalle->paciente_cedula }}</span>
                        </p>
                        <p><span class="text-slate-500">Cita:</span>
                            <span class="font-medium text-slate-900">{{ $detalle->fecha_preferida->format('d/m/Y') }} · {{ substr($detalle->hora_preferida, 0, 5) }}</span>
                        </p>
                        <p><span class="text-slate-500">Total:</span>
                            <span class="font-medium text-slate-900">${{ number_format((float) $detalle->total_usd, 2) }} USD</span>
                        </p>
                    </div>

                    <ul class="mt-3 space-y-1 text-slate-700">
                        @foreach ($detalle->items as $item)
                            <li>{{ $item->nombre_prueba }} × {{ $item->cantidad }}</li>
                        @endforeach
                    </ul>
                </div>

                {{-- Pagos --}}
                <section class="mt-5">
                    <h4 class="text-sm font-semibold text-slate-900">Pagos</h4>

                    @forelse ($detalle->pagos as $pago)
                        <div wire:key="pago-{{ $pago->id }}" class="mt-3 rounded-lg border border-slate-200 p-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-medium text-slate-900">
                                    {{ ucfirst(str_replace('_', ' ', $pago->metodo)) }} ·
                                    {{ ucfirst(str_replace('_', ' ', $pago->estado)) }}
                                </p>
                                <p class="text-slate-700">{{ number_format((float) $pago->monto_bs, 2, ',', '.') }} Bs</p>
                            </div>

                            <p class="mt-1 text-xs text-slate-600">Referencia: {{ $pago->referencia ?: '—' }}</p>

                            @if ($pago->comprobante_path)
                                <a href="{{ route('reservas.pagos.comprobante', $pago) }}" target="_blank" rel="noopener"
                                    class="mt-1 inline-block text-xs font-medium text-brand-700 underline">
                                    Ver comprobante
                                </a>
                            @endif

                            @if ($pago->estado === \App\Models\ReservaPago::ESTADO_COMPROBANTE_RECIBIDO)
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <button type="button" wire:click="verificarPago({{ $pago->id }})"
                                        class="rounded-lg bg-success-700 px-3 py-2 text-xs font-semibold text-white hover:bg-success-800">
                                        Confirmar pago recibido
                                    </button>
                                </div>

                                <div class="mt-2 flex flex-wrap gap-2">
                                    <input wire:key="motivo-comprobante-{{ $pago->id }}"
                                        wire:model="motivosComprobante.{{ $pago->id }}"
                                        placeholder="Motivo del rechazo"
                                        class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs">
                                    <button type="button" wire:click="rechazarComprobante({{ $pago->id }})"
                                        class="rounded-lg border border-danger-300 px-3 py-2 text-xs font-semibold text-danger-700">
                                        Rechazar pago
                                    </button>
                                </div>
                                @error('motivosComprobante.'.$pago->id)
                                    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                                @enderror
                            @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_RECHAZADO)
                                <p class="mt-2 text-xs text-danger-700">
                                    Rechazado: {{ $pago->observacion_rechazo }} · {{ $pago->rechazado_en?->format('d/m/Y H:i') }}
                                </p>
                            @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSO_PENDIENTE)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <input wire:key="referencia-reembolso-{{ $pago->id }}"
                                        wire:model="referenciasReembolso.{{ $pago->id }}"
                                        placeholder="Referencia del reembolso"
                                        class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs">
                                    <button type="button" wire:click="registrarReembolso({{ $pago->id }})"
                                        class="rounded-lg bg-success-700 px-3 py-2 text-xs font-semibold text-white">
                                        Registrar reembolso
                                    </button>
                                </div>
                                @error('referenciasReembolso.'.$pago->id)
                                    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-slate-500">El reembolso se procesa fuera de la plataforma.</p>
                            @elseif ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSADO)
                                <p class="mt-2 text-xs text-success-700">
                                    Reembolsado: {{ $pago->referencia_reembolso }} · {{ $pago->reembolsado_en?->format('d/m/Y H:i') }}
                                </p>
                            @endif
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-slate-500">Sin pagos registrados.</p>
                    @endforelse
                </section>

                {{-- Decisión de la cita --}}
                @if ($detalle->estado === \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO)
                    <section class="mt-5 rounded-lg border border-slate-200 p-4">
                        <h4 class="text-sm font-semibold text-slate-900">Decisión de la cita</h4>
                        <p class="mt-1 text-sm text-slate-600">El pago está verificado. Confirma la cita o recházala con reembolso.</p>

                        <button type="button" wire:click="aceptarReserva({{ $detalle->id }})"
                            wire:confirm="¿Confirmar la cita para el paciente?"
                            class="mt-3 rounded-lg bg-success-700 px-4 py-2 text-sm font-semibold text-white hover:bg-success-800">
                            Confirmar cita
                        </button>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <input wire:key="motivo-rechazo-reserva-{{ $detalle->id }}"
                                wire:model="motivosRechazoReserva.{{ $detalle->id }}"
                                placeholder="Motivo del rechazo"
                                class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                            <button type="button" wire:click="rechazarReserva({{ $detalle->id }})"
                                class="rounded-lg border border-danger-300 px-4 py-2 text-sm font-medium text-danger-700 hover:bg-danger-50">
                                Rechazar y reembolsar
                            </button>
                        </div>
                        @error('motivosRechazoReserva.'.$detalle->id)
                            <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                        @enderror
                    </section>
                @endif

                {{-- Cumplimiento --}}
                <section class="mt-5">
                    <h4 class="text-sm font-semibold text-slate-900">Cumplimiento de la cita</h4>

                    <ol class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-3 text-xs">
                        @php
                            $pasos = [
                                ['label' => 'Cita confirmada', 'hecho' => $detalle->estado_cumplimiento !== \App\Models\Reserva::CUMPLIMIENTO_PENDIENTE],
                                ['label' => 'Asistencia', 'hecho' => $detalle->asistencia_confirmada_en !== null],
                                ['label' => 'Resultado recibido', 'hecho' => $detalle->resultado_subido_en !== null],
                                ['label' => 'Entregado', 'hecho' => $detalle->resultado_entregado_en !== null],
                            ];
                        @endphp

                        @foreach ($pasos as $paso)
                            <li class="flex items-center gap-2">
                                <span @class([
                                    'flex size-6 items-center justify-center rounded-full text-[11px] font-semibold',
                                    'bg-success-100 text-success-800' => $paso['hecho'],
                                    'bg-slate-100 text-slate-400' => ! $paso['hecho'],
                                ])>{{ $loop->iteration }}</span>
                                <span @class([
                                    'font-medium',
                                    'text-slate-900' => $paso['hecho'],
                                    'text-slate-400' => ! $paso['hecho'],
                                ])>{{ $paso['label'] }}</span>
                            </li>
                            @if (! $loop->last)
                                <li class="hidden text-slate-300 sm:block" aria-hidden="true">—</li>
                            @endif
                        @endforeach
                    </ol>

                    @if ($detalle->asistencia_confirmada_en === null && $detalle->estado_cumplimiento !== \App\Models\Reserva::CUMPLIMIENTO_NO_ASISTIO && $detalle->estado === \App\Models\Reserva::ESTADO_ACEPTADA)
                        <div class="mt-4 rounded-lg border border-slate-200 p-4">
                            <p class="text-sm text-slate-600">Confirma cuando el paciente se haya presentado y la muestra haya sido tomada.</p>

                            <button type="button" wire:click="confirmarAsistencia({{ $detalle->id }})"
                                class="mt-3 rounded-lg bg-success-700 px-4 py-2 text-sm font-semibold text-white hover:bg-success-800">
                                Confirmar asistencia
                            </button>

                            <div class="mt-4 border-t border-slate-100 pt-4">
                                <label for="motivoInasistencia" class="block text-sm font-medium text-slate-700">¿No asistió?</label>
                                <div class="mt-1 flex flex-wrap gap-2">
                                    <input id="motivoInasistencia" wire:model="motivoInasistencia" placeholder="Motivo de la inasistencia"
                                        class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                                    <button type="button" wire:click="marcarInasistencia"
                                        class="rounded-lg border border-danger-300 px-4 py-2 text-sm font-medium text-danger-700 hover:bg-danger-50">
                                        Registrar inasistencia
                                    </button>
                                </div>
                                @error('motivoInasistencia')
                                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    @if ($detalle->estado_cumplimiento === \App\Models\Reserva::CUMPLIMIENTO_NO_ASISTIO)
                        <div class="mt-4 rounded-lg border border-danger-200 bg-danger-50 p-4 text-sm text-danger-800">
                            <p class="font-semibold">Marcada como no asistida</p>
                            <p class="mt-1">{{ $detalle->motivo_no_asistio }}</p>
                        </div>
                    @endif

                    {{-- Resultado: llega automáticamente desde la aplicación del laboratorio --}}
                    <div class="mt-4 rounded-lg border border-slate-200 p-4">
                        <p class="text-sm font-semibold text-slate-900">Resultado</p>

                        @if ($detalle->resultadoHistorial)
                            <p class="mt-1 text-sm text-slate-600">
                                Recibido desde la aplicación del laboratorio el
                                {{ $detalle->resultado_subido_en?->format('d/m/Y H:i') }}.
                            </p>
                            <a href="{{ $detalle->resultadoHistorial->url_documento }}" target="_blank" rel="noopener"
                                class="mt-2 inline-block text-sm font-medium text-brand-700 underline">
                                Ver PDF del resultado
                            </a>
                        @else
                            <p class="mt-1 text-sm text-slate-600">
                                El resultado se vinculará automáticamente cuando la aplicación del laboratorio lo suba.
                                Si no aparece, revisa que el paciente y la fecha de la cita coincidan.
                            </p>
                        @endif
                    </div>

                    @if ($detalle->resultado_subido_en !== null && $detalle->resultado_entregado_en === null)
                        <div class="mt-3 rounded-lg border border-info-200 bg-info-50 p-4">
                            <p class="text-sm font-semibold text-info-700">Resultado listo para entregar</p>
                            <p class="mt-1 text-sm text-info-700">Al notificar al paciente se marcará la reserva como completada.</p>

                            <button type="button" wire:click="notificarResultado({{ $detalle->id }})"
                                wire:confirm="Se notificará al paciente y la reserva quedará completada. ¿Continuar?"
                                class="mt-3 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                                Notificar al paciente
                            </button>
                        </div>
                    @endif

                    @if ($detalle->estado_cumplimiento === \App\Models\Reserva::CUMPLIMIENTO_COMPLETADA)
                        <div class="mt-3 rounded-lg border border-success-200 bg-success-50 p-4 text-sm text-success-800">
                            <p class="font-semibold">Proceso completado</p>
                            <p class="mt-1">Resultado entregado el {{ $detalle->resultado_entregado_en?->format('d/m/Y H:i') }}.</p>
                        </div>
                    @endif
                </section>

                {{-- Cancelación --}}
                @if (
                    in_array($detalle->estado, [
                        \App\Models\Reserva::ESTADO_PENDIENTE_PAGO,
                        \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                        \App\Models\Reserva::ESTADO_ACEPTADA,
                    ], true) && $detalle->prueba_realizada_en === null
                )
                    <section class="mt-5 rounded-lg border border-slate-200 p-4">
                        <label for="motivoCancelacion" class="block text-sm font-medium text-slate-700">Cancelar reserva</label>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <input id="motivoCancelacion" wire:key="motivo-cancelacion-{{ $detalle->id }}"
                                wire:model="motivosCancelacion.{{ $detalle->id }}"
                                placeholder="Motivo de la cancelación (opcional)"
                                class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm">
                            <button type="button" wire:click="cancelarReserva({{ $detalle->id }})"
                                wire:confirm="¿Cancelar? Si hubo un pago, quedará pendiente el reembolso completo."
                                class="rounded-lg border border-danger-300 px-4 py-2 text-sm font-medium text-danger-700 hover:bg-danger-50">
                                Cancelar reserva
                            </button>
                        </div>
                        @error('motivosCancelacion.'.$detalle->id)
                            <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                        @enderror
                    </section>
                @endif
            @endif
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="cerrarDetalle">Cerrar</x-secondary-button>
        </x-slot>
    </x-dialog-modal>
</div>
