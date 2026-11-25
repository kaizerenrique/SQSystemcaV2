<?php

namespace App\Livewire\Laboratorio;

use Illuminate\View\View;
use Livewire\Component;

class GestionPruebas extends Component
{
    public ?int $pruebaEditandoId = null;

    public string $nombrePrueba = '';

    public string $descripcionPrueba = '';

    public string $precioUsd = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasRole('Laboratorio') && auth()->user()->laboratorio, 403);
    }

    public function guardarPrueba(): void
    {
        $this->validate([
            'nombrePrueba' => ['required', 'string', 'min:2', 'max:160'],
            'descripcionPrueba' => ['nullable', 'string', 'max:5000'],
            'precioUsd' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ]);

        $laboratorio = $this->laboratorio();
        $datos = [
            'nombre' => trim($this->nombrePrueba),
            'descripcion' => trim($this->descripcionPrueba) ?: null,
            'precio_usd' => number_format((float) $this->precioUsd, 2, '.', ''),
        ];

        if ($this->pruebaEditandoId !== null) {
            $laboratorio->pruebas()->findOrFail($this->pruebaEditandoId)->update($datos);
        } else {
            $laboratorio->pruebas()->create($datos + ['activa' => true]);
        }

        $this->limpiarPrueba();
        session()->flash('message', 'Prueba guardada.');
    }

    public function editarPrueba(int $pruebaId): void
    {
        $prueba = $this->laboratorio()->pruebas()->findOrFail($pruebaId);
        $this->pruebaEditandoId = $prueba->id;
        $this->nombrePrueba = $prueba->nombre;
        $this->descripcionPrueba = $prueba->descripcion ?? '';
        $this->precioUsd = $prueba->precio_usd;
    }

    public function limpiarPrueba(): void
    {
        $this->reset(['pruebaEditandoId', 'nombrePrueba', 'descripcionPrueba', 'precioUsd']);
        $this->resetValidation();
    }

    public function alternarPrueba(int $pruebaId): void
    {
        $prueba = $this->laboratorio()->pruebas()->findOrFail($pruebaId);
        $prueba->update(['activa' => ! $prueba->activa]);
    }

    public function render(): View
    {
        $pruebas = $this->laboratorio()->pruebas()->orderBy('nombre')->get();

        return view('livewire.laboratorio.gestion-pruebas', compact('pruebas'));
    }

    private function laboratorio()
    {
        return auth()->user()->laboratorio()->firstOrFail();
    }
}
