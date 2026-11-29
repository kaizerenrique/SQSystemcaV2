<?php

namespace App\Livewire\Catalogo;

use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Component;

class PerfilLaboratorio extends Component
{
    public Laboratorio $laboratorio;

    public function mount(Laboratorio $laboratorio): void
    {
        $this->laboratorio = $laboratorio;
    }

    public function agregarPrueba(int $pruebaId): void
    {
        $prueba = LaboratorioPrueba::query()
            ->where('laboratorio_id', $this->laboratorio->id)
            ->where('activa', true)
            ->findOrFail($pruebaId);

        $carrito = session('catalogo_carrito', [
            'laboratorio_id' => null,
            'items' => [],
        ]);

        if ($carrito['laboratorio_id'] !== null && (int) $carrito['laboratorio_id'] !== $this->laboratorio->id) {
            $this->addError('carrito', 'El carrito solo admite pruebas de un laboratorio. Vacíalo antes de cambiar de laboratorio.');

            return;
        }

        $carrito['laboratorio_id'] = $this->laboratorio->id;
        $cantidad = (int) ($carrito['items'][$prueba->id] ?? 0);

        if ($cantidad >= 50) {
            $this->addError('carrito', 'La cantidad máxima por prueba es 50.');

            return;
        }

        $carrito['items'][$prueba->id] = $cantidad + 1;
        session()->put('catalogo_carrito', $carrito);
        session()->flash('catalogo_mensaje', 'Prueba agregada al carrito.');
    }

    public function quitarPrueba(int $pruebaId): void
    {
        $carrito = session('catalogo_carrito', ['laboratorio_id' => null, 'items' => []]);
        $items = $carrito['items'] ?? [];

        if (! isset($items[$pruebaId])) {
            return;
        }

        $items[$pruebaId]--;

        if ($items[$pruebaId] <= 0) {
            unset($items[$pruebaId]);
        }

        if ($items === []) {
            session()->forget('catalogo_carrito');

            return;
        }

        $carrito['items'] = $items;
        session()->put('catalogo_carrito', $carrito);
    }

    public function vaciarCarrito(): void
    {
        session()->forget('catalogo_carrito');
    }

    /**
     * @return array{estado: string, etiqueta: string}
     */
    public function apertura(): array
    {
        $horario = $this->laboratorio->horarioParaFecha(Carbon::now());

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

    public function render(): View
    {
        $pruebas = $this->laboratorio->pruebas()
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();
        $carrito = session('catalogo_carrito', ['laboratorio_id' => null, 'items' => []]);
        $items = $carrito['items'] ?? [];
        $cantidadEnCarrito = array_sum($items);

        $pruebasEnCarrito = $items === []
            ? collect()
            : $this->laboratorio->pruebas()->whereIn('id', array_keys($items))->get();

        $totalCarrito = $pruebasEnCarrito->sum(
            fn (LaboratorioPrueba $prueba): float => (float) $prueba->precio_usd * (int) ($items[$prueba->id] ?? 0)
        );

        return view('livewire.catalogo.perfil-laboratorio', [
            'pruebas' => $pruebas,
            'cantidadEnCarrito' => $cantidadEnCarrito,
            'items' => $items,
            'pruebasEnCarrito' => $pruebasEnCarrito,
            'totalCarrito' => $totalCarrito,
            'apertura' => $this->apertura(),
        ]);
    }
}
