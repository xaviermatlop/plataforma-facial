<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verificación Facial</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 2rem auto; padding: 1rem; }
        .resultado { border: 2px solid #ccc; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
        .ok { border-color: green; background: #f0fff0; }
        .fail { border-color: red; background: #fff0f0; }
        button { padding: 0.5rem 1rem; cursor: pointer; margin: 0.3rem 0; }
        #estado { font-weight: bold; margin-top: 0.5rem; }
        #preview { display:none; margin-top: 0.5rem; border: 2px solid green; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>🔍 Verificación Facial</h1>

    @if ($errors->any())
        <div class="resultado fail">⚠️ {{ $errors->first() }}</div>
    @endif

    @if (isset($resultado))
        <div class="resultado {{ isset($resultado['error']) ? 'fail' : ($resultado['verified'] ? 'ok' : 'fail') }}">
            <h3>Resultado:</h3>
            @if (isset($resultado['error']))
                <p>❌ Error: {{ $resultado['error'] }}</p>
                @if (isset($resultado['detalle']))
                    <pre style="font-size:0.75rem; background:#f5f5f5; padding:0.5rem; overflow:auto;">{{ $resultado['detalle'] }}</pre>
                @endif
            @else
                <p>{{ $resultado['verified'] ? '✅ VERIFICADO — Es la misma persona' : '❌ NO VERIFICADO — Personas distintas' }}</p>
                <p>📏 Distancia: {{ number_format($resultado['distance'], 4) }}</p>
                <p>🤖 Modelo: {{ $resultado['model'] }}</p>
            @endif
        </div>
    @endif

    <form action="/test-facial" method="POST" enctype="multipart/form-data" id="form-facial">
        @csrf

        <h3>📁 Foto de registro (sube una foto tuya guardada):</h3>
        <input type="file" name="foto_registro" accept="image/*" required>

        <h3>📷 Foto en vivo (webcam):</h3>
        <div>
            <video id="video" width="320" height="240" autoplay playsinline style="border:1px solid #ccc; display:block;"></video>
            <button type="button" id="btn-capturar" onclick="capturar()" disabled>📸 Capturar foto</button>
        </div>

        <canvas id="canvas" width="320" height="240" style="display:none;"></canvas>
        <img id="preview" width="320">
        <input type="file" name="foto_webcam" id="foto_webcam" style="display:none;" required>

        <p id="estado" style="color:gray;">⏳ Iniciando cámara...</p>

        <br>
        <button type="submit" id="btn-verificar" disabled
            style="background:#007bff; color:white; font-size:1rem; padding:0.7rem 1.5rem; border:none; border-radius:6px;">
            🔍 Verificar identidad
        </button>
        <p style="color:gray; font-size:0.85rem;">⚠️ Debes capturar la foto antes de verificar</p>
    </form>

    <script>
        let stream;
        const video    = document.getElementById('video');
        const canvas   = document.getElementById('canvas');
        const input    = document.getElementById('foto_webcam');
        const estado   = document.getElementById('estado');
        const btnCapt  = document.getElementById('btn-capturar');
        const btnVerif = document.getElementById('btn-verificar');
        const preview  = document.getElementById('preview');

        navigator.mediaDevices.getUserMedia({ video: true })
            .then(s => {
                stream = s;
                video.srcObject = s;
                estado.textContent = '🟢 Cámara activa — pulsa "Capturar foto"';
                estado.style.color = 'green';
                btnCapt.disabled = false;
            })
            .catch(err => {
                estado.textContent = '🔴 Sin acceso a cámara. Necesitas localhost o HTTPS.';
                estado.style.color = 'red';
            });

        function capturar() {
            canvas.getContext('2d').drawImage(video, 0, 0, 320, 240);
            preview.src = canvas.toDataURL('image/jpeg');
            preview.style.display = 'block';

            canvas.toBlob(blob => {
                if (!blob) {
                    estado.textContent = '❌ Error al capturar. Inténtalo de nuevo.';
                    return;
                }
                const file = new File([blob], 'webcam.jpg', { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                estado.textContent = '✅ Foto capturada — ya puedes verificar';
                estado.style.color = 'green';
                btnVerif.disabled = false;
            }, 'image/jpeg', 0.9);
        }

        document.getElementById('form-facial').addEventListener('submit', function(e) {
            if (!input.files || input.files.length === 0) {
                e.preventDefault();
                estado.textContent = '⚠️ Primero debes capturar una foto con la cámara';
                estado.style.color = 'orange';
            }
        });
    </script>
</body>
</html>