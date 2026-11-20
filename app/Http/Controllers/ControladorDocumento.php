<?php

namespace App\Http\Controllers;

class ControladorDocumento extends Controller
{
    public function mostrar($codigo)
    {
        return app(ConsultaPublicaController::class)->descargar($codigo);
    }
}
