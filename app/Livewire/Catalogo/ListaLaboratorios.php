<?php

namespace App\Livewire\Catalogo;

use App\Models\Laboratorio;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ListaLaboratorios extends Component
{
    use WithPagination;

    public string $buscar = '';

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $laboratorios = Laboratorio::query()
            ->whereHas('pruebas', fn ($query) => $query->where('activa', true))
            ->withCount(['pruebas as pruebas_activas_count' => fn ($query) => $query->where('activa', true)])
            ->when($this->buscar !== '', fn ($query) => $query->where('nombre', 'like', '%'.$this->buscar.'%'))
            ->orderBy('nombre')
            ->paginate(12);

        return view('livewire.catalogo.lista-laboratorios', compact('laboratorios'));
    }
}
