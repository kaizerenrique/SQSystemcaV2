<?php

namespace App\Livewire\Catalogo;

use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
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

    public function vaciarCarrito(): void
    {
        session()->forget('catalogo_carrito');
    }

    public function render(): View
    {
        $pruebas = $this->laboratorio->pruebas()
            ->where('activa', true)
            ->orderBy('nombre')
            ->get();
        $carrito = session('catalogo_carrito', ['laboratorio_id' => null, 'items' => []]);
        $cantidadEnCarrito = array_sum($carrito['items'] ?? []);

        return view('livewire.catalogo.perfil-laboratorio', compact('pruebas', 'cantidadEnCarrito'));
    }
}
