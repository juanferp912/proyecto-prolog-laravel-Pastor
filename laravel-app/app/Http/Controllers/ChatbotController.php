<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ChatbotController extends Controller
{
    public function index()
    {
        return view('chatbot');
    }

    public function consultarProlog(Request $request)
    {
        // Limpiamos la entrada: minúsculas y removemos signos de interrogación comunes
        $mensajeUsuario = strtolower($request->input('mensaje'));
        $mensajeUsuario = str_replace(['?', '¿', '!', '¡'], '', $mensajeUsuario);
        
        $urlProlog = "";
        $parametros = [];

        // 1. INTENCIÓN: Crear Jugador/Personaje dinámico
        // Ejemplo: "crea al jugador Goku nivel 8 vida 120"
        if (str_contains($mensajeUsuario, 'crea al jugador') || str_contains($mensajeUsuario, 'crear personaje')) {
            if (preg_match('/jugador\s+([a-z0-9áéíóúñ]+)\s+nivel\s+(\d+)\s+vida\s+(\d+)/i', $mensajeUsuario, $coincidencias)) {
                $urlProlog = "http://prolog-service:5001/api/crear_personaje";
                $parametros = [
                    'nombre' => ucfirst($coincidencias[1]),
                    'nivel'  => (int)$coincidencias[2],
                    'vida'   => (int)$coincidencias[3]
                ];
            } else {
                return response()->json(['respuesta' => "⚠️ Formato incorrecto. Intenta con: 'crea al jugador Davo nivel 5 vida 100'"]);
            }

        // 2. INTENCIÓN: Crear Enemigo dinámico
        // Ejemplo: "crea al enemigo Cell vida 150"
        } elseif (str_contains($mensajeUsuario, 'crea al enemigo') || str_contains($mensajeUsuario, 'crear enemigo')) {
            if (preg_match('/enemigo\s+([a-z0-9áéíóúñ]+)\s+vida\s+(\d+)/i', $mensajeUsuario, $coincidencias)) {
                $urlProlog = "http://prolog-service:5001/api/crear_enemigo";
                $parametros = [
                    'nombre' => ucfirst($coincidencias[1]),
                    'vida'   => (int)$coincidencias[2]
                ];
            } else {
                return response()->json(['respuesta' => "⚠️ Formato incorrecto. Intenta con: 'crea al enemigo Agusneta vida 200'"]);
            }

        // 3. INTENCIÓN: Simulación de Combate Dinámico
        // Ejemplo: "que pasa si Goku ataca a Cell" o "Ceboson ataca a Mingol"
        } elseif (str_contains($mensajeUsuario, 'ataca') || str_contains($mensajeUsuario, 'atacar')) {
            if (preg_match('/(?:si\s+)?([a-z0-9áéíóúñ]+)\s+ataca\s+(?:a\s+)?([a-z0-9áéíóúñ]+)/i', $mensajeUsuario, $coincidencias)) {
                $urlProlog = "http://prolog-service:5001/api/atacar_enemigo";
                $parametros = [
                    'atacante' => ucfirst($coincidencias[1]),
                    'enemigo'  => ucfirst($coincidencias[2])
                ];
            } else {
                return response()->json(['respuesta' => "⚠️ No logré identificar quién ataca a quién. Intenta con: 'Ceboson ataca a Mingol'"]);
            }

        // 4. INTENCIÓN: Completar Misiones (Genérico)
        // Ejemplo: "puede goku completar la m3"
        } elseif (str_contains($mensajeUsuario, 'puede') && str_contains($mensajeUsuario, 'completar')) {
            $misiones = ['m1', 'm2', 'm3'];
            $misionEncontrada = 'm1';
            foreach ($misiones as $m) {
                if (str_contains($mensajeUsuario, $m)) { 
                    $misionEncontrada = $m; 
                }
            }

            if (preg_match('/puede\s+([a-z0-9áéíóúñ]+)/i', $mensajeUsuario, $coincidencias)) {
                $urlProlog = "http://prolog-service:5001/api/consultar_mision";
                $parametros = [
                    'personaje' => ucfirst($coincidencias[1]),
                    'mision'    => $misionEncontrada
                ];
            }

        // 5. INTENCIÓN: Verificar si es Veterano (Genérico)
        } elseif (str_contains($mensajeUsuario, 'veterano')) {
            if (preg_match('/([a-z0-9áéíóúñ]+)\s+(?:es\s+)?veterano/i', $mensajeUsuario, $coincidencias)) {
                $urlProlog = "http://prolog-service:5001/api/es_veterano";
                $parametros = ['personaje' => ucfirst($coincidencias[1])];
            }
        }

        // Envío de la consulta armada hacia el contenedor de Prolog
        if ($urlProlog != "") {
            try {
                $respuesta = Http::get($urlProlog, $parametros);
                if ($respuesta->successful()) {
                    $datos = $respuesta->json();
                    return response()->json(['respuesta' => "🤖 ProBot dice: " . $datos['mensaje']]);
                }
            } catch (\Exception $e) {
                return response()->json(['respuesta' => "❌ Error: No pude hablar con el contenedor de Prolog."]);
            }
        }

        // Mensaje de auxilio si no calza ninguna intención estructurada
        return response()->json([
            'respuesta' => "🤔 No logré procesar esa pregunta exacta. Recuerda que puedes intentar con:\n- Crea al jugador Davo nivel 8 vida 120\n- Crea al enemigo Agusneta vida 100\n- ¿Qué pasa si Davo ataca a Agusneta?\n- ¿Puede Davo completar la m3?"
        ]);
    }
}