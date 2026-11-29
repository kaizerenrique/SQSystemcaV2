<?php

namespace App\Livewire\Catalogo;

use App\Models\Estado;
use App\Models\Laboratorio;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ListaLaboratorios extends Component
{
    use WithPagination;

    public string $buscar = '';

    public string $estadoId = '';

    public string $orden = 'nombre';

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function updatingEstadoId(): void
    {
        $this->resetPage();
    }

    public function updatingOrden(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->buscar = '';
        $this->estadoId = '';
        $this->orden = 'nombre';
        $this->resetPage();
    }

    public function render(): View
    {
        $consulta = Laboratorio::query()
            ->whereHas('pruebas', fn ($query) => $query->where('activa', true))
            ->with(['estado:id,estado', 'municipio:id,municipio'])
            ->withCount(['pruebas as pruebas_activas_count' => fn ($query) => $query->where('activa', true)])
            ->withMin(['pruebas as precio_desde' => fn ($query) => $query->where('activa', true)], 'precio_usd')
            ->when($this->buscar !== '', fn ($query) => $query->where('nombre', 'like', '%'.$this->buscar.'%'))
            ->when($this->estadoId !== '', fn ($query) => $query->where('estado_id', (int) $this->estadoId));

        match ($this->orden) {
            'pruebas' => $consulta->orderByDesc('pruebas_activas_count'),
            'precio' => $consulta->orderBy('precio_desde'),
            default => $consulta->orderBy('nombre'),
        };

        $laboratorios = $consulta->paginate(12);

        return view('livewire.catalogo.lista-laboratorios', [
            'laboratorios' => $laboratorios,
            'estados' => Estado::query()->orderBy('estado')->get(['id', 'estado']),
            'hayFiltros' => $this->buscar !== '' || $this->estadoId !== '' || $this->orden !== 'nombre',
        ]);
    }

    /**
     * Indica si el laboratorio está abierto en este momento.
     *
     * @return array{estado: string, etiqueta: string}
     */
    public function apertura(Laboratorio $laboratorio): array
    {
        $horario = $laboratorio->horarioParaFecha(Carbon::now());

        if ($horario === null || empty($horario['desde']) || empty($horario['hasta'])) {
            return ['estado' => 'sin_horario', 'etiqueta' => 'Horario no publicado'];
        }

        if (! ($horario['activo'] ?? false)) {
            return ['estado' => 'cerrado', 'etiqueta' => 'Cerrado hoy'];
        }

        $ahora = Carbon::now()->format('H:i');
        $abierto = $ahora >= substr((string) $horario['desde'], 0, 5)
            && $ahora <= substr((string) $horario['hasta'], 0, 5);

        return [
            'estado' => $abierto ? 'abierto' : 'cerrado',
            'etiqueta' => $abierto ? 'Abierto ahora' : 'Cerrado ahora',
        ];
    }
}
