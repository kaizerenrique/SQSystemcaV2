<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Resultado disponible - Qslab Sistemas</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #0284C7;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #F8FAFC;
            padding: 20px;
            border-radius: 0 0 5px 5px;
            border: 1px solid #E2E8F0;
        }
        .info-box {
            background-color: #F0F9FF;
            border-left: 4px solid #0284C7;
            padding: 15px;
            margin: 15px 0;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #E2E8F0;
            padding-top: 20px;
        }
    
        .button {
            display: inline-block;
            background-color: #0284C7;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 8px;
            font-weight: 600;
            margin: 18px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Qslab Sistemas</h1>
            <p>Sistema de Gestión de Laboratorios Clínicos</p>
        </div>

        <div class="content">
            <h2>Tu resultado está disponible</h2>
            <p>Estimado/a {{ $reserva->comprador->name }},</p>
            <p>El laboratorio ya cargó el resultado de la prueba realizada. Puedes consultarlo y descargarlo desde el siguiente enlace seguro:</p>

            <div class="info-box">
                <p><strong>Reserva:</strong> #{{ $reserva->id }}</p>
                <p><strong>Laboratorio:</strong> {{ $reserva->laboratorio->nombre }}</p>
                <p><strong>Paciente:</strong> {{ $reserva->paciente_nombres }} {{ $reserva->paciente_apellidos }}</p>
                <p><strong>Fecha de la cita:</strong> {{ $reserva->fecha_preferida->format('d/m/Y') }}</p>
            </div>

            @if ($reserva->resultadoHistorial)
                <p style="text-align: center;">
                    <a class="button" href="{{ $reserva->resultadoHistorial->url_documento }}">Descargar resultado</a>
                </p>
            @endif

            <p>Por seguridad, conserva este enlace: es personal y da acceso al documento.</p>
            <p>Atentamente,<br><strong>El equipo de Qslab Sistemas</strong></p>
        </div>

        <div class="footer">
            <p>Este es un mensaje automático, por favor no respondas a este correo.</p>
            <p>© {{ date('Y') }} Qslab Sistemas. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
