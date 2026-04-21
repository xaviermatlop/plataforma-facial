<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

Route::get('/test-facial', function () {
    return view('test-facial');
});

Route::post('/test-facial', function (Request $request) {
    if (!$request->hasFile('foto_registro') || !$request->hasFile('foto_webcam')) {
        return back()->withErrors(['Faltan imágenes o superan el límite de PHP.']);
    }

    $url = env('FACIAL_SERVICE_URL', 'http://127.0.0.1:8181/verify');

    try {
        $response = Http::timeout(60)
            ->attach('img1', file_get_contents($request->file('foto_registro')), 'reg.jpg')
            ->attach('img2', file_get_contents($request->file('foto_webcam')), 'web.jpg')
            ->post($url);

        // ✅ RETO RESUELTO: capturar JSON y pasarlo a la vista
        $datos = $response->json();
        return view('test-facial', ['resultado' => $datos]);

    } catch (\Exception $e) {
        return back()->withErrors(['Error de conexión con Docker: ' . $e->getMessage()]);
    }
});
