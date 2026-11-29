<div class="space-y-5">
    <div>
        <h3 class="text-lg font-semibold text-slate-900">Reservas activas</h3>
        <p class="text-sm text-slate-600">Se muestran las reservas pendientes o aceptadas de todos tus laboratorios.</p>
    </div>
    @if (session()->has('message'))
        <div class="rounded-lg bg-success-50 p-4 text-sm text-success-800">{{ session('message') }}</div>
    @endif
    @if (session()->has('reserva_creada'))
        <div class="rounded-lg bg-brand-50 p-4 text-sm text-brand-700">
            Reserva creada. Revisa la cotización, elige el medio de pago y envía el comprobante dentro de las seis horas.
        </div>
    @endif
    @error('cotizacion') <p class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $message }}</p> @enderror
    @error('reserva') <p class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $message }}</p> @enderror
    @error('comprobante') <p class="rounded-lg bg-danger-50 p-4 text-sm text-danger-700">{{ $message }}</p> @enderror

    @forelse ($reservas as $reserva)
        <article class="rounded-xl bg-white p-6 shadow-sm">
            <div class="flex flex-col justify-between gap-3 sm:flex-row">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">{{ $reserva->laboratorio->nombre }}</h3>
                    <p class="text-sm text-slate-600">
                        {{ $reserva->fecha_preferida->format('d/m/Y') }} · {{ substr($reserva->hora_preferida, 0, 5) }}
                    </p>
                </div>
                <span class="h-fit rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-700">
                    {{ ucfirst(str_replace('_', ' ', $reserva->estado)) }}
                </span>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <h4 class="text-sm font-semibold text-slate-700">Paciente</h4>
                    <p>{{ $reserva->paciente_nombres }} {{ $reserva->paciente_apellidos }}</p>
                    <p class="text-sm text-slate-600">{{ $reserva->paciente_nacionalidad }}-{{ $reserva->paciente_cedula }}</p>
                    <p class="text-sm text-slate-600">Nacimiento: {{ $reserva->fecha_nacimiento_paciente->format('d/m/Y') }}</p>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-slate-700">Cotización fija</h4>
                    <p>${{ number_format((float) $reserva->total_usd, 2) }} USD</p>
                    <p>{{ number_format((float) $reserva->total_bs, 2, ',', '.') }} Bs · tasa {{ number_format((float) $reserva->tasa_bcv, 3, ',', '.') }}</p>
                    <p class="text-sm text-slate-600">Vence: {{ $reserva->cotizacion_expira_en->format('d/m/Y H:i') }}</p>
                </div>
            </div>

            <ul class="mt-4 list-inside list-disc text-sm text-slate-700">
                @foreach ($reserva->items as $item)
                    <li>{{ $item->nombre_prueba }} × {{ $item->cantidad }} — ${{ number_format((float) $item->subtotal_usd, 2) }}</li>
                @endforeach
            </ul>

            @if ($reserva->observacion_laboratorio)
                <p class="mt-3 rounded-lg bg-warning-50 p-3 text-sm text-warning-900">
                    Nota del laboratorio: {{ $reserva->observacion_laboratorio }}
                </p>
            @endif

            @foreach ($reserva->pagos as $pago)
                <div class="mt-4 rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium">Pago por {{ str_replace('_', ' ', $pago->metodo) }} · {{ ucfirst(str_replace('_', ' ', $pago->estado)) }}</p>
                        @if ($pago->comprobante_path)
                            <a class="text-sm text-brand-600 underline" href="{{ route('reservas.pagos.comprobante', $pago) }}">Descargar comprobante</a>
                        @endif
                    </div>
                    @if ($pago->estado === \App\Models\ReservaPago::ESTADO_RECHAZADO)
                        <p class="mt-2 text-sm text-danger-700">
                            Comprobante rechazado: {{ $pago->observacion_rechazo }} · {{ $pago->rechazado_en?->format('d/m/Y H:i') }}
                        </p>
                    @endif
                    @if (in_array($pago->estado, [\App\Models\ReservaPago::ESTADO_REEMBOLSO_PENDIENTE, \App\Models\ReservaPago::ESTADO_REEMBOLSADO], true))
                        <p class="mt-2 text-sm text-slate-600">
                            @if ($pago->estado === \App\Models\ReservaPago::ESTADO_REEMBOLSADO)
                                Reembolso registrado: {{ $pago->referencia_reembolso }} · {{ $pago->reembolsado_en?->format('d/m/Y H:i') }}
                            @else
                                El laboratorio debe procesar el reembolso manualmente.
                            @endif
                        </p>
                    @endif
                </div>
            @endforeach

            @if ($reserva->estado === \App\Models\Reserva::ESTADO_PENDIENTE_PAGO && now()->lt($reserva->cotizacion_expira_en))
                @php($metodos = $metodosPorLaboratorio->get($reserva->laboratorio_id, collect()))
                @if ($metodos->isNotEmpty())
                    <form wire:submit.prevent="enviarComprobante({{ $reserva->id }})" class="mt-5 rounded-lg bg-slate-50 p-4">
                        <h4 class="font-semibold text-slate-900">Enviar comprobante antes del vencimiento</h4>
                        <div class="mt-3 grid gap-3 md:grid-cols-2">
                            @foreach ($metodos as $metodo)
                                <div class="rounded-lg border border-slate-200 bg-white p-3 text-sm">
                                    <p class="font-semibold">{{ ucfirst(str_replace('_', ' ', $metodo->metodo)) }} · {{ $metodo->titular }}</p>
                                    <p>Banco: {{ $metodo->banco?->nombre ?? 'No disponible' }} ({{ $metodo->codigo_banco }})</p>
                                    <p>{{ $metodo->tipo_identificacion }}-{{ $metodo->identificacion }}</p>
                                    @if ($metodo->metodo === \App\Models\MetodoPagoLaboratorio::METODO_TRANSFERENCIA)
                                        <p>Cuenta: {{ $metodo->numero_cuenta }}</p>
                                    @else
                                        <p>Teléfono: {{ $metodo->telefono }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-sm font-medium" for="metodoPagoId">Método de pago</label>
                                <select id="metodoPagoId" wire:model="metodoPagoId" class="mt-1 w-full rounded-md border-slate-300">
                                    <option value="">Selecciona un método</option>
                                    @foreach ($metodos as $metodo)
                                        <option value="{{ $metodo->id }}">
                                            {{ ucfirst(str_replace('_', ' ', $metodo->metodo)) }}
                                            · {{ $metodo->banco?->nombre ?? $metodo->codigo_banco }}
                                            · {{ $metodo->titular }}
                                            · {{ $metodo->numero_cuenta ?? $metodo->telefono }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('metodoPagoId') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium" for="referencia">Referencia</label>
                                <input id="referencia" wire:model="referencia" class="mt-1 w-full rounded-md border-slate-300">
                                @error('referencia') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-medium" for="comprobante">Comprobante (PDF, JPG o PNG; máximo 5 MB)</label>
                                <input id="comprobante" type="file" wire:model="comprobante" accept=".pdf,.jpg,.jpeg,.png"
                                    class="mt-1 block w-full text-sm">
                                @error('comprobante') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <button type="submit" wire:loading.attr="disabled"
                            class="mt-4 rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white disabled:opacity-50">
                            Enviar comprobante
                        </button>
                    </form>
                @else
                    <p class="mt-4 rounded-lg bg-warning-50 p-3 text-sm text-warning-800">El laboratorio aún no configuró métodos de pago.</p>
                @endif
            @endif

            @if (in_array($reserva->estado, [
                \App\Models\Reserva::ESTADO_PENDIENTE_PAGO,
                \App\Models\Reserva::ESTADO_PENDIENTE_REVISION_LABORATORIO,
                \App\Models\Reserva::ESTADO_ACEPTADA,
            ], true) && $reserva->prueba_realizada_en === null)
                <button type="button" wire:click="cancelar({{ $reserva->id }})"
                    wire:confirm="¿Cancelar la reserva? Si ya pagaste, el laboratorio registrará un reembolso completo."
                    class="mt-4 rounded-lg border border-danger-300 px-4 py-2 text-sm font-medium text-danger-700">
                    Cancelar reserva
                </button>
            @endif
        </article>
    @empty
        <div class="rounded-xl bg-white p-8 text-center text-slate-600">
            No tienes reservas activas. <a href="{{ route('catalogo.index') }}" class="text-brand-600 underline">Explora el catálogo.</a>
        </div>
    @endforelse
    <div>{{ $reservas->links() }}</div>
</div>
