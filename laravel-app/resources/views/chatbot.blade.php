<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RPG Chatbot</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-white h-screen flex flex-col justify-between">

    <header class="bg-slate-800 p-4 border-b border-slate-700 text-center shadow-md">
        <h1 class="text-xl font-bold text-emerald-400 tracking-wider">🤖 PRO-BOT</h1>
        <p class="text-xs text-slate-400 font-medium">Proyecto Lenguajes de Juanferp</p>
    </header>

    <main id="chat-box" class="flex-1 p-4 overflow-y-auto space-y-4 max-w-2xl w-full mx-auto">
        <div class="flex items-start gap-2.5">
            <div class="bg-slate-800 p-4 rounded-lg rounded-tl-none border border-slate-700 max-w-xl shadow-md space-y-3">
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-emerald-400 flex items-center gap-1.5">⚔️ ¡Bienvenido a ProBot!</h3>
                    <p class="text-sm text-slate-200">Pregúntame sobre misiones, estados de personajes, simula combates complejos o añade nuevas entidades directamente a la memoria dinámica de Prolog.</p>
                </div>
                
                <div class="border-t border-slate-700/60 pt-2.5 space-y-1.5">
                    <span class="text-xs font-semibold text-slate-400 block">💡 Ejemplos de comandos válidos:</span>
                    <ul class="text-xs space-y-1 text-slate-300 pl-1">
                        <li class="flex items-center gap-1.5">
                            <span class="text-emerald-500">🔹</span> <span>¿Puede Cornelius completar la m3?</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="text-emerald-500">🔹</span> <span>¿Enzo es veterano?</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="text-emerald-500">🔹</span> <span>¿Qué pasa si Ceboson ataca a Mingol?</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="text-emerald-500">🔹</span> <span>Crea al jugador Davo nivel 8 vida 120</span>
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="text-emerald-500">🔹</span> <span>Crea al enemigo Agusneta vida 100</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-slate-800 p-4 border-t border-slate-700">
        <form id="chat-form" class="max-w-2xl mx-auto flex gap-2">
            @csrf
            <input type="text" id="mensaje-input" autocomplete="off" placeholder="Escribe tu comando o pregunta aquí..." 
                   class="flex-1 bg-slate-700 text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-500 border border-slate-600 text-sm">
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 px-6 py-2 rounded-lg font-semibold text-sm transition-all">
                Preguntar
            </button>
        </form>
    </footer>

    <script>
        document.getElementById('chat-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const input = document.getElementById('mensaje-input');
            const mensaje = input.value.trim();
            if(!mensaje) return;

            const chatBox = document.getElementById('chat-box');

            // 1. Mostrar tu mensaje en pantalla
            chatBox.innerHTML += `
                <div class="flex items-start justify-end">
                    <div class="bg-emerald-600 p-3 rounded-lg rounded-tr-none max-w-md shadow-md">
                        <p class="text-sm">${mensaje}</p>
                    </div>
                </div>`;
            
            input.value = '';
            chatBox.scrollTop = chatBox.scrollHeight;

            // 2. Pedirle la respuesta a Laravel
            try {
                const response = await fetch('/enviar-mensaje', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                    },
                    body: JSON.stringify({ mensaje: mensaje })
                });
                const data = await response.json();

                // 3. Mostrar la respuesta de Prolog
                chatBox.innerHTML += `
                    <div class="flex items-start">
                        <div class="bg-slate-800 p-3 rounded-lg rounded-tl-none border border-slate-700 max-w-md shadow-md">
                            <p class="text-sm whitespace-pre-line">${data.respuesta}</p>
                        </div>
                    </div>`;
            } catch (error) {
                chatBox.innerHTML += `<p class="text-red-400 text-xs">Error de conexión.</p>`;
            }
            chatBox.scrollTop = chatBox.scrollHeight;
        });
    </script>
</body>
</html>