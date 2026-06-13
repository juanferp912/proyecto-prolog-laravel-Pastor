
:- dynamic personaje/3.
:- dynamic inventario/2.
:- dynamic enemigo/2.

personaje('Elare',5,100).
personaje('Kael',3,80).
personaje('Cornelius',7,120).
% personajes nuevos
personaje('Enzo', 5, 130).
personaje('Trunks', 4, 120).
personaje('Ceboson', 2, 90).

mision(m1,'Bosque de Sombras',2,50).
mision(m2,'Cueva del Dragon',5,120).
mision(m3,'Torre Arcana',7,200).

inventario('Elare',[espada,escudo,pocion]).
inventario('Kael',[arco,flechas]).
inventario('Cornelius',[varita,grimorio,pocion,amuleto]).
inventario('Enzo',[martillo, bola]).
inventario('Trunks', [espada, lanza]).
inventario('Ceboson', [Piter, pocion]).

requiere(m2,escudo).
requiere(m2,pocion).
requiere(m3,escudo).
requiere(m3,pocion).

% REGLAS LÓGICAS ORIGINALES
puede_aceptar(Personaje,ID_Mision):-
    personaje(Personaje,Nivel,_),
    mision(ID_Mision,_,Dificultad,_),
    Nivel>=Dificultad.

xp_acumulada(0,0).
xp_acumulada(N,Total):-
    N > 0,
    N1 is N - 1,
    xp_acumulada(N1,Prev),
    Total is Prev + (30 * N).

tiene_requerido(Personaje, Objeto):-
    inventario(Personaje,Lista),
    member(Objeto,Lista).

mismo_nivel(P1,P2):-
    personaje(P1,N,_),
    personaje(P2,N,_),
    P1 \== P2.

es_balanceado(Personaje):-
    personaje(Personaje,_,Vida),
    Vida =:= 100.

fusionar_equipo(P1,P2,EquipoFusionado):-
    inventario(P1,L1),
    inventario(P2,L2),
    append(L1,L2,EquipoFusionado).

tiempo(presente). tiempo(pasado). tiempo(futuro).
persona(primera). persona(segunda). persona(tercera).
numero(singular). numero(plural).

ser(presente,tercera,singular,'es').
ser(pasado,tercera,singular,'fue').
ser(futuro,tercera,singular,'será').
ser(presente,primera,singular,'soy').
ser(presente,primera,plural,'somos').
ser(presente,tercera,plural,'son').

conjugar_accion(Verbo,Tiempo,Persona,Numero,Conjugacion):-
    tiempo(Tiempo),persona(Persona),numero(Numero),
    (Verbo = 'ser' ->
        ser(Tiempo,Persona,Numero,R),
        Conjugacion=R
    ;Conjugacion = Verbo ).
    
generar_reporte(Personaje,MisionID,Mensaje):-
    puede_aceptar(Personaje,MisionID),
    mision(MisionID,Nombre,_,XP),
    conjugar_accion('ser',presente,tercera,singular,FormaVerbal),
    atomic_list_concat([Personaje, ' ', FormaVerbal, ' capaz de completar ', Nombre, ' por ', XP, ' XP'], Mensaje).

reporteGrupal(ListaPersonajes,MisionID):-
    mision(MisionID,NombreMision,_,XP),
    forall(member(P,ListaPersonajes), puede_aceptar(P,MisionID)),
    atomic_list_concat(ListaPersonajes, ', ', NombresTexto),
    conjugar_accion('ser',presente,tercera,plural,FormaVerbal),
    atomic_list_concat([NombresTexto, ' ', FormaVerbal, ' capaces de completar ', NombreMision, ' por ', XP, ' XP'], Mensaje),
    write(Mensaje).

puede_completar_mision(PersonajeID, ID_Mision):-
    puede_aceptar(PersonajeID, ID_Mision),
    forall(requiere(ID_Mision, Objeto),tiene_requerido(PersonajeID, Objeto)).

es_veterano(Personaje):-
    personaje(Personaje, Nivel, _),
    Nivel > 5.

% enemigos
enemigo('Santinok', 200).
enemigo('Duende', 50).
enemigo('Mingol', 130).

% fuerza ataque de las armas
fuerza_arma(espada,25).
fuerza_arma(martillo, 40).
fuerza_arma(Piter, 90).
fuerza_arma(lanza, 30).
fuerza_arma(puno, 10).
fuerza_arma(pocion, 20).
fuerza_arma(bola, 30).
fuerza_arma(varita,15).

% ejecucion de ataque de consola
atacar(Atacante, Enemigo):-
    inventario(Atacante, [Arma|_]),
    fuerza_arma(Arma, Dano),
    enemigo(Enemigo, VidaEnemigo),
    (Dano >= VidaEnemigo ->
        (write('Murio'), nl, true)
    ;   (write('No murio'), nl, true)
    ).

atacar_grupo(Atacante, ListaEnemigos):-
    forall(member(Enemigo, ListaEnemigos), 
           (format('~w ataca a ~w: ', [Atacante, Enemigo]), atacar(Atacante, Enemigo))).


% CONFIGURACIÓN DEL SERVIDOR WEB (PROLOG API)
:- use_module(library(http/thread_httpd)).
:- use_module(library(http/http_dispatch)).
:- use_module(library(http/http_json)).
:- use_module(library(http/http_parameters)).

% Definición de Endpoints
:- http_handler(root(api/consultar_mision), handler_mision, []).
:- http_handler(root(api/es_veterano), handler_veterano, []).
:- http_handler(root(api/atacar_enemigo), handler_ataque, []).
% Nuevas rutas para la inyección dinámica de datos
:- http_handler(root(api/crear_personaje), handler_crear_personaje, []).
:- http_handler(root(api/crear_enemigo), handler_crear_enemigo, []).

:- initialization(init_server).

init_server :-
    http_server(http_dispatch, [port(5001)]),
    repeat,
    sleep(60),
    fail.

% CONTROLADORES API JSON

handler_mision(Request) :-
    http_parameters(Request, [
        personaje(PersonajeAtom, [atom]),
        mision(MisionAtom, [atom])
    ]),
    (   puede_completar_mision(PersonajeAtom, MisionAtom)
    ->  Resultado = "true", Mensaje = "El personaje cumple con el nivel y los objetos requeridos."
    ;   Resultado = "false", Mensaje = "El personaje no tiene el nivel suficiente o le faltan objetos."
    ),
    reply_json_dict(_{resultado: Resultado, mensaje: Mensaje}).

handler_veterano(Request) :-
    http_parameters(Request, [
        personaje(PersonajeAtom, [atom])
    ]),
    (   es_veterano(PersonajeAtom)
    ->  Resultado = "true", Mensaje = "Es un guerrero experimentado (Nivel > 5)."
    ;   Resultado = "false", Mensaje = "Aun es un recluta novato."
    ),
    reply_json_dict(_{resultado: Resultado, mensaje: Mensaje}).

% Procesa el combate restando la vida real
handler_ataque(Request) :-
    http_parameters(Request, [
        atacante(Atacante, [atom]),
        enemigo(Enemigo, [atom])
    ]),
    %primera arma de su inventario y su fuerza
    inventario(Atacante, [Arma|_]),
    fuerza_arma(Arma, Dano),
    
    % Buscamos la vida base del enemigo
    enemigo(Enemigo, VidaEnemigo),
    
    % Calculamos cuánta vida le queda después del golpe
    VidaRestante is VidaEnemigo - Dano,
        (   Dano >= VidaEnemigo
    ->  Resultado = "true", 
        atomic_list_concat([Atacante, ' atacó a ', Enemigo, ' con ', Arma, ' (Daño: ', Dano, '). ¡El enemigo MORIÓ!'], Mensaje)
    ;   Resultado = "false", 
        % Mostramos el cálculo real de la resta
        atomic_list_concat([Atacante, ' atacó a ', Enemigo, ' con ', Arma, ' (Daño: ', Dano, '). El enemigo NO murió (Vida restante: ', VidaRestante, ').'], Mensaje)
    ),
    % Respondemos con la estructura JSON que espera Laravel
    reply_json_dict(_{resultado: Resultado, mensaje: Mensaje}).

% Insertar Personaje dinámicamente
handler_crear_personaje(Request) :-
    http_parameters(Request, [
        nombre(Nombre, [atom]),
        nivel(Nivel, [integer]),
        vida(Vida, [integer])
    ]),
    % Clausura assertz inyecta el hecho estructurado personaje/3 en memoria
    assertz(personaje(Nombre, Nivel, Vida)),
    % Le otorgamos un inventario inicial con un 'puno' por defecto para el sistema de combate
    assertz(inventario(Nombre, [puno])),
    atomic_list_concat(['¡Héroe registrado! ', Nombre, ' (Nivel: ', Nivel, ', Vida: ', Vida, ') ha sido creado con éxito.'], Mensaje),
    reply_json_dict(_{resultado: "true", mensaje: Mensaje}).

% Insertar Enemigo dinámicamente
handler_crear_enemigo(Request) :-
    http_parameters(Request, [
        nombre(Nombre, [atom]),
        vida(Vida, [integer])
    ]),
    % Clausura assertz inyecta el hecho estructurado enemigo/2 en memoria
    assertz(enemigo(Nombre, Vida)),
    atomic_list_concat(['¡Cuidado! Un nuevo peligro acecha: El enemigo ', Nombre, ' con ', Vida, ' HP ha aparecido.'], Mensaje),
    reply_json_dict(_{resultado: "true", mensaje: Mensaje}).