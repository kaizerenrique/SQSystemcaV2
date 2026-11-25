<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reserva cancelada - Qslab Sistemas</title>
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
            background-color: #1E40AF;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 0 0 5px 5px;
            border: 1px solid #e1e1e1;
        }
        .info-box {
            background-color: #e8f4fd;
            border-left: 4px solid #1E40AF;
            padding: 15px;
            margin: 15px 0;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #e1e1e1;
            padding-top: 20px;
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
            <h2>Reserva cancelada</h2>
            <p>Estimado/a {{ $reserva->comprador->name }},</p>
            <p>Te informamos que tu reserva ha sido cancelada.</p>

            <div class="info-box">
                <p><strong>Reserva:</strong> #{{ $reserva->id }}</p>
                <p><strong>Laboratorio:</strong> {{ $reserva->laboratorio->nombre }}</p>
                <p><strong>Fecha solicitada:</strong> {{ $reserva->fecha_preferida->format('d/m/Y') }}</p>
                <p><strong>Hora solicitada:</strong> {{ substr($reserva->hora_preferida, 0, 5) }}</p>
                @if ($reserva->observacion_laboratorio)
                    <p><strong>Motivo:</strong> {{ $reserva->observacion_laboratorio }}</p>
                @endif
            </div>

            <p>Si tienes preguntas sobre esta cancelación, comunícate con el laboratorio.</p>
            <p>Atentamente,<br><strong>El equipo de Qslab Sistemas</strong></p>
        </div>

        <div class="footer">
            <p>Este es un mensaje automático, por favor no respondas a este correo.</p>
            <p>© {{ date('Y') }} Qslab Sistemas. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
