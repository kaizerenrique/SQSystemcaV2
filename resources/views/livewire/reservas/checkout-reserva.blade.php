<div class="space-y-6">
    @error('cotizacion')
        <div class="rounded-lg bg-danger-50 p-4 text-sm text-danger-800">{{ $message }}</div>
    @enderror
    @error('carrito')
        <div class="rounded-lg bg-danger-50 p-4 text-sm text-danger-800">{{ $message }}</div>
    @enderror

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h3 class="text-lg font-semibold text-slate-900">{{ $laboratorio->nombre }}</h3>
        <p class="mt-1 text-sm text-slate-600">{{ $laboratorio->direccion }}</p>
        <div class="mt-4 divide-y divide-slate-100">
            @foreach ($lineas as $linea)
                <div class="flex justify-between gap-4 py-3">
                    <span>{{ $linea['prueba']->nombre }} × {{ $linea['cantidad'] }}</span>
                    <span class="font-medium">${{ number_format((float) $linea['prueba']->precio_usd * $linea['cantidad'], 2) }} USD</span>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-sm text-slate-600">
            La cotización en Bs se calculará con la tasa BCV verificada cuando confirmes. Quedará fija durante seis horas.
        </p>
    </section>

    <form wire:submit.prevent="crearReserva" class="space-y-6">
        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-slate-900">Datos del paciente</h3>
            <p class="mt-1 text-sm text-slate-600">
                Reservar para otra persona no le concede acceso a sus resultados. Los perfiles no vinculados permanecen sin reclamar.
            </p>
            @if ($perfilPaciente)
                <fieldset class="mt-5 space-y-3">
                    <legend class="text-sm font-medium text-slate-700">¿Para quién es la reserva?</legend>
                    <label class="flex items-center gap-2">
                        <input type="radio" wire:model.live="tipoPaciente" value="perfil">
                        <span>Usar mi perfil registrado</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" wire:model.live="tipoPaciente" value="tercero">
                        <span>Reservar para otra persona</span>
                    </label>
                    @error('tipoPaciente') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                </fieldset>
            @endif

            @if ($tipoPaciente === 'perfil' && $perfilPaciente)
                @if ($perfilVerificado)
                    <div class="mt-5 rounded-lg bg-slate-50 p-4 text-sm">
                        <p class="font-medium text-slate-800">Se usarán los datos de tu perfil:</p>
                        <p class="mt-2">{{ $perfilPaciente->nombres }} {{ $perfilPaciente->apellidos }}</p>
                        <p>{{ $perfilPaciente->nacionalidad }}-{{ $perfilPaciente->cedula }}</p>
                        <p>Fecha de nacimiento: {{ $perfilPaciente->fnacimiento ?? 'No registrada' }}</p>
                    </div>
                @else
                    <div class="mt-5 space-y-3 rounded-lg bg-warning-50 p-4 text-sm text-warning-900">
                        <p>Para confirmar que este perfil te pertenece, verifica el correo de tu cuenta con un código de un solo uso.</p>
                        @if ($mensajeVerificacion)
                            <p role="status">{{ $mensajeVerificacion }}</p>
                        @endif
                        @if ($codigoEnviado)
                            <div>
                                <label class="block font-medium" for="codigoVerificacion">Código de verificación</label>
                                <input id="codigoVerificacion" type="text" inputmode="numeric" maxlength="6"
                                    wire:model="codigoVerificacion" class="mt-1 w-full rounded-md border-slate-300">
                                @error('codigoVerificacion') <p class="mt-1 text-danger-700">{{ $message }}</p> @enderror
                            </div>
                            <button type="button" wire:click="verificarCodigoPerfil" wire:loading.attr="disabled"
                                class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white disabled:opacity-50">
                                Verificar código
                            </button>
                        @else
                            @error('codigoVerificacion') <p class="text-danger-700">{{ $message }}</p> @enderror
                            <button type="button" wire:click="enviarCodigoPerfil" wire:loading.attr="disabled"
                                class="rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white disabled:opacity-50">
                                Enviar código a mi correo
                            </button>
                        @endif
                        @error('tipoPaciente') <p class="text-danger-700">{{ $message }}</p> @enderror
                    </div>
                @endif
            @elseif ($tipoPaciente === 'tercero')
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium" for="nacionalidad">Nacionalidad</label>
                    <select id="nacionalidad" wire:model="nacionalidad" class="mt-1 w-full rounded-md border-slate-300">
                        <option value="V">Venezolana (V)</option>
                        <option value="E">Extranjera (E)</option>
                    </select>
                    @error('nacionalidad') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium" for="cedula">Cédula o identificación</label>
                    <input id="cedula" wire:model="cedula" class="mt-1 w-full rounded-md border-slate-300" autocomplete="off">
                    @error('cedula') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium" for="nombres">Nombres</label>
                    <input id="nombres" wire:model="nombres" class="mt-1 w-full rounded-md border-slate-300" autocomplete="off">
                    @error('nombres') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium" for="apellidos">Apellidos</label>
                    <input id="apellidos" wire:model="apellidos" class="mt-1 w-full rounded-md border-slate-300" autocomplete="off">
                    @error('apellidos') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium" for="fechaNacimiento">Fecha de nacimiento</label>
                    <input id="fechaNacimiento" type="date" max="{{ today()->toDateString() }}" wire:model="fechaNacimiento"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('fechaNacimiento') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                </div>
            @elseif ($perfilPaciente)
                <p class="mt-5 text-sm text-slate-600">Selecciona tu perfil o indica que la reserva es para otra persona.</p>
            @endif
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-slate-900">Día y hora solicitados</h3>
            <p class="mt-1 text-sm text-slate-600">El laboratorio confirmará o rechazará la cita después de verificar el pago.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium" for="fechaPreferida">Fecha</label>
                    <input id="fechaPreferida" type="date" min="{{ today()->toDateString() }}" wire:model="fechaPreferida"
                        class="mt-1 w-full rounded-md border-slate-300">
                    @error('fechaPreferida') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                    @if ($diasNoLaborables->isNotEmpty())
                        <p class="mt-2 text-xs text-slate-500">
                            Fechas sin atención:
                            {{ $diasNoLaborables->map(fn ($dia) => $dia->fecha->format('d/m/Y'))->join(', ') }}
                        </p>
                    @endif
                </div>
                <div>
                    <label class="block text-sm font-medium" for="horaPreferida">Hora</label>
                    <input id="horaPreferida" type="time" wire:model="horaPreferida" class="mt-1 w-full rounded-md border-slate-300">
                    @error('horaPreferida') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>
            @error('hora_preferida') <p class="mt-3 text-sm text-danger-600">{{ $message }}</p> @enderror
        </section>

        <button type="submit" wire:loading.attr="disabled"
            class="rounded-lg bg-brand-600 px-5 py-3 font-semibold text-white hover:bg-brand-700 disabled:opacity-50">
            <span wire:loading.remove>Crear cotización y reserva</span>
            <span wire:loading>Procesando…</span>
        </button>
    </form>
</div>
