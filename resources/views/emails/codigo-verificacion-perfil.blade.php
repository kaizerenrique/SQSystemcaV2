<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Verificación de perfil - Qslab Sistemas</title>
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
        .credential-box {
            background-color: #F8FAFC;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #0284C7;
        }
        .info-box {
            background-color: #F0F9FF;
            border-left: 4px solid #0284C7;
            padding: 15px;
            margin: 15px 0;
        }
        .warning-box {
            background-color: #FFFBEB;
            border-left: 4px solid #F59E0B;
            padding: 15px;
            margin: 15px 0;
            color: #92400E;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #E2E8F0;
            padding-top: 20px;
        }
        .credential-item {
            margin: 10px 0;
            padding: 10px;
            background-color: white;
            border-radius: 3px;
            text-align: center;
        }
        .label {
            font-weight: bold;
            color: #0284C7;
        }
        .verification-code {
            display: block;
            font-size: 30px;
            letter-spacing: 8px;
            margin-top: 8px;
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
            <h2>Verificación de perfil</h2>

            <p>Estimado cliente,</p>

            <p>Usa el siguiente código para confirmar que tienes acceso al correo electrónico asociado a tu cuenta:</p>

            <div class="credential-box">
                <h3>Código de confirmación:</h3>
                <div class="credential-item">
                    <span class="label">Código:</span>
                    <strong class="verification-code">{{ $codigo }}</strong>
                </div>
            </div>

            <div class="warning-box">
                <h4>Importante de Seguridad</h4>
                <p>El código vence en 10 minutos y solo se puede usar una vez. No lo compartas con otras personas.</p>
                <p>Este código confirma el acceso al correo de tu cuenta; no valida otros datos de identidad.</p>
            </div>

            <div class="info-box">
                <p>Si no solicitaste esta verificación, puedes ignorar y eliminar este correo.</p>
            </div>

            <p>Atentamente,<br>
            <strong>El equipo de Qslab Sistemas</strong></p>
        </div>

        <div class="footer">
            <p>Este es un mensaje automático, por favor no respondas a este correo.</p>
            <p>© {{ date('Y') }} Qslab Sistemas. Todos los derechos reservados.</p>
            <p><small>Si recibiste este correo por error, por favor ignóralo y elimínalo de tu bandeja.</small></p>
        </div>
    </div>
</body>
</html>
