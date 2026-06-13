<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatbotController;

// Si el usuario entra a http://localhost:8000, le mostramos el chat
Route::get('/', [ChatbotController::class, 'index']);

// Si el usuario presiona "Preguntar" (envía un formulario), procesamos el mensaje
Route::post('/enviar-mensaje', [ChatbotController::class, 'consultarProlog'])->name('chat.enviar');