<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reembolso registrado - Qslab Sistemas</title>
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Qslab Sistemas</h1>
            <p>Sistema de Gestión de Laboratorios Clínicos</p>
        </div>

        <div class="content">
            <h2>Reembolso registrado</h2>
            <p>Estimado/a {{ $pago->reserva->comprador->name }},</p>
            <p>El laboratorio registró como realizado el reembolso asociado a tu reserva.</p>

            <div class="info-box">
                <p><strong>Reserva:</strong> #{{ $pago->reserva->id }}</p>
                <p><strong>Laboratorio:</strong> {{ $pago->reserva->laboratorio->nombre }}</p>
                <p><strong>Monto reembolsado:</strong> {{ number_format((float) $pago->monto_bs, 2, ',', '.') }} Bs</p>
                <p><strong>Referencia del reembolso:</strong> {{ $pago->referencia_reembolso }}</p>
                @if ($pago->referencia)
                    <p><strong>Referencia del pago original:</strong> {{ $pago->referencia }}</p>
                @endif
                <p><strong>Fecha de registro:</strong> {{ $pago->reembolsado_en?->format('d/m/Y H:i') }}</p>
            </div>

            <p>El reembolso se procesa fuera de la plataforma. Si tienes preguntas, comunícate con el laboratorio.</p>
            <p>Atentamente,<br><strong>El equipo de Qslab Sistemas</strong></p>
        </div>

        <div class="footer">
            <p>Este es un mensaje automático, por favor no respondas a este correo.</p>
            <p>© {{ date('Y') }} Qslab Sistemas. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
