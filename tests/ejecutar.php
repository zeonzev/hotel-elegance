<?php

declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
require RAIZ . '/app/bootstrap.php';

use App\Core\Autenticacion;
use App\Core\BaseDatos;
use App\Core\ExcepcionValidacion;
use App\Core\Validador;
use App\Repositorios\ComodidadRepositorio;
use App\Repositorios\HuespedRepositorio;
use App\Servicios\CadenaMarkov;
use App\Servicios\CuentaServicio;
use App\Servicios\DemandaServicio;
use App\Servicios\DisponibilidadServicio;
use App\Servicios\FacturaServicio;
use App\Servicios\HabitacionServicio;
use App\Servicios\MarkovServicio;
use App\Servicios\ModeloDecision;
use App\Servicios\PronosticoServicio;
use App\Servicios\ReservaServicio;
use App\Servicios\RespaldoServicio;
use App\Servicios\SobreventaServicio;
use App\Servicios\TarifaServicio;

$_SESSION = [];
$aprobadas = 0;
$fallidas = [];

function prueba(string $nombre, callable $fn): void
{
    global $aprobadas, $fallidas;
    try {
        $fn();
        $aprobadas++;
        echo "  \u{2714} $nombre\n";
    } catch (Throwable $e) {
        $fallidas[] = $nombre;
        echo "  \u{2718} $nombre\n      → " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}

function afirmar(bool $condicion, string $mensaje = 'La afirmación no se cumplió'): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function cerca(float $a, float $b, float $tolerancia = 0.0001): void
{
    afirmar(abs($a - $b) <= $tolerancia, "Se esperaba $b y se obtuvo $a");
}

function lanza(callable $fn, string $clase = ExcepcionValidacion::class): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        afirmar($e instanceof $clase, 'Se esperaba ' . $clase . ' y se lanzó ' . get_class($e) . ': ' . $e->getMessage());
        return $e;
    }
    throw new RuntimeException("Se esperaba la excepción $clase y no se lanzó ninguna.");
}

echo "\nModelo de decisión (Sprint 5 · CU-09)\n";
prueba('La distribución binomial suma 1', function () {
    foreach ([[1, .5], [23, .945], [40, .8], [5, 0.0], [5, 1.0]] as [$n, $q]) {
        cerca(array_sum(ModeloDecision::binomial($n, $q)), 1.0, 1e-9);
    }
});
prueba('P(todos se presentan) = q^n', function () {
    $d = ModeloDecision::binomial(23, 0.945);
    cerca($d[23], 0.945 ** 23, 1e-12);
});
prueba('Fórmula del informe VE = p·I − (1 − p)·C', function () {
    cerca(ModeloDecision::veSimple(0.728, 520, 650), 0.728 * 520 - 0.272 * 650);
});
prueba('Ejemplo del README: hotel lleno 23/23, p = 5,5 % → VE ≈ Bs 190,7 y ACEPTAR', function () {
    $r = ModeloDecision::evaluarAdicional(23, 23, 0.945, 520, 650);
    cerca($r['p_cupo'], 1 - 0.945 ** 23, 1e-9);
    cerca($r['ve_aceptar'], 190.7, 0.5);
    afirmar($r['ve_aceptar'] > 0);
});
prueba('Con habitaciones libres el VE es q·I (no hay riesgo de reubicación)', function () {
    $r = ModeloDecision::evaluarAdicional(10, 23, 0.9, 500, 650);
    cerca($r['ve_aceptar'], 0.9 * 500, 1e-6);
});
prueba('Si nadie falla nunca (q = 1) con hotel lleno, aceptar cuesta C', function () {
    $r = ModeloDecision::evaluarAdicional(23, 23, 1.0, 500, 650);
    cerca($r['ve_aceptar'], -650);
});
prueba('Las probabilidades de la matriz de decisión suman 1', function () {
    $r = ModeloDecision::evaluarAdicional(25, 23, 0.93, 500, 650);
    cerca(array_sum(array_column($r['matriz'], 'probabilidad')), 1.0, 1e-9);
});
prueba('Nivel óptimo: con no-show 0 no conviene sobrevender; con no-show alto sí', function () {
    afirmar(ModeloDecision::niveles(23, 1.0, 500, 650, 6)['optimo'] === 0);
    afirmar(ModeloDecision::niveles(23, 0.8, 500, 650, 8)['optimo'] >= 2);
});

prueba('Matriz de pagos del Hito 3 (I = 250, C = 400)', function () {
    $m = ModeloDecision::matrizPagos(3, 250, 400);
    afirmar($m[1] === [-400.0, 250.0, 250.0, 250.0], 'Fila A1 incorrecta');
    afirmar($m[3] === [-1200.0, -550.0, 100.0, 750.0], 'Fila A3 incorrecta');
});
prueba('Criterios del Hito 3: VE elige A1 (Bs 87,5), VEIP = Bs 237,5', function () {
    $c = ModeloDecision::criterios(ModeloDecision::matrizPagos(3, 250, 400), [0.25, 0.35, 0.25, 0.15], 0.6);
    cerca($c['filas'][1]['ve'], 87.5);
    cerca($c['filas'][2]['ve'], -52.5);
    cerca($c['filas'][3]['ve'], -355);
    afirmar($c['elegida']['ve'] === 1);
    cerca($c['ve_ci'], 325);
    cerca($c['veip'], 237.5);
});
prueba('Criterios bajo incertidumbre del Hito 3: Maximax A3, Maximin A0, Laplace A1, Hurwicz A0, Savage A1', function () {
    $c = ModeloDecision::criterios(ModeloDecision::matrizPagos(3, 250, 400), [0.25, 0.35, 0.25, 0.15], 0.6);
    afirmar($c['elegida']['maximax'] === 3 && $c['elegida']['maximin'] === 0);
    afirmar($c['elegida']['laplace'] === 1 && $c['elegida']['hurwicz'] === 0 && $c['elegida']['savage'] === 1);
    cerca($c['filas'][2]['laplace'], 12.5);
    cerca($c['filas'][1]['hurwicz'], -10);
    afirmar(array_column($c['filas'], 'savage') === [750.0, 500.0, 800.0, 1200.0], 'Arrepentimientos máximos incorrectos');
});
prueba('Las probabilidades de los estados de no-show suman 1', function () {
    $p = ModeloDecision::probabilidadesNoShow(24, 0.08, 3);
    afirmar(count($p) === 4);
    cerca(array_sum($p), 1.0, 1e-9);
    cerca($p[0], 0.92 ** 24, 1e-12);
});
prueba('Regla del Hito 3: aceptar si p ≥ C / (I + C) = 400 / 650', function () {
    cerca(ModeloDecision::umbralAceptar(250, 400), 400 / 650);
});

echo "\nCadenas de Markov (IO II · ciclo de una reserva)\n";
prueba('Matriz desde conteos: p_ij = n_ij / Σ n_ik y filas que suman 1', function () {
    $n = CadenaMarkov::conteosVacios();
    $n['C'] = ['C' => 10, 'H' => 75, 'X' => 10, 'N' => 5, 'F' => 0];
    $n['H'] = ['C' => 0, 'H' => 20, 'X' => 0, 'N' => 0, 'F' => 80];
    $p = CadenaMarkov::matrizDesdeConteos($n);
    cerca($p['C']['H'], 0.75);
    cerca($p['H']['F'], 0.80);
    afirmar($p['X']['X'] === 1.0 && $p['F']['F'] === 1.0, 'Los absorbentes deben tener p_ii = 1');
    afirmar(CadenaMarkov::filasSumanUno($p));
});
prueba('Segundo Aporte: V2 y V3 partiendo de Confirmada', function () {
    $v = CadenaMarkov::evolucion(CadenaMarkov::vectorInicial('C'), MarkovServicio::MATRIZ_DEMOSTRATIVA, 3);
    cerca($v[2]['F'], 0.60);
    cerca($v[2]['H'], 0.225);
    cerca($v[2]['X'], 0.11);
    cerca($v[3]['F'], 0.78);
    cerca($v[3]['N'], 0.0555);
});
prueba('V_n = V_0 · P^n coincide con la evolución paso a paso', function () {
    $p = MarkovServicio::MATRIZ_DEMOSTRATIVA;
    $p3 = CadenaMarkov::potencia($p, 3);
    $v = CadenaMarkov::evolucion(CadenaMarkov::vectorInicial('C'), $p, 3);
    foreach ($p3['C'] as $j => $valor) {
        cerca($valor, $v[3][$j], 1e-12);
    }
});
prueba('Segundo Aporte: absorción desde C → F 83,33 %, X 11,11 %, N 5,56 %', function () {
    $b = CadenaMarkov::absorcion(MarkovServicio::MATRIZ_DEMOSTRATIVA)['B'];
    cerca($b['C']['F'], 0.8333, 0.0001);
    cerca($b['C']['X'], 0.1111, 0.0001);
    cerca($b['C']['N'], 0.0556, 0.0001);
    cerca($b['H']['F'], 1.0, 1e-9);
});
prueba('Matriz fundamental N = (I − Q)^-1 y tiempo esperado t = N·1', function () {
    $a = CadenaMarkov::absorcion(MarkovServicio::MATRIZ_DEMOSTRATIVA);
    cerca($a['N']['C']['C'], 1 / 0.9);
    cerca($a['N']['H']['H'], 1 / 0.8);
    cerca($a['N']['C']['H'], (0.75 / 0.9) / 0.8);
    cerca($a['t']['C'], 1 / 0.9 + (0.75 / 0.9) / 0.8);
});
prueba('Inversa por Gauss-Jordan: A · A^-1 = I', function () {
    $m = [[4.0, 7.0], [2.0, 6.0]];
    $i = CadenaMarkov::multiplicar($m, CadenaMarkov::inversa($m));
    cerca($i[0][0], 1); cerca($i[0][1], 0); cerca($i[1][0], 0); cerca($i[1][1], 1);
    afirmar(CadenaMarkov::inversa([[1.0, 2.0], [2.0, 4.0]]) === null, 'Una matriz singular no tiene inversa');
});
prueba('Estado por día de una reserva: C → H → F', function () {
    $r = ['registro' => '2026-03-01', 'estado' => 'FINALIZADA', 'fecha_ingreso' => '2026-03-05', 'fecha_salida' => '2026-03-07',
          'checkin' => '2026-03-05', 'checkout' => '2026-03-07', 'cancelacion' => null];
    afirmar(MarkovServicio::estadoEnDia($r, '2026-02-28') === null);
    afirmar(MarkovServicio::estadoEnDia($r, '2026-03-04') === 'C');
    afirmar(MarkovServicio::estadoEnDia($r, '2026-03-06') === 'H');
    afirmar(MarkovServicio::estadoEnDia($r, '2026-03-07') === 'F');
    $n = MarkovServicio::contarTransiciones([$r], '2026-01-01', '2026-12-31');
    afirmar($n['C']['C'] === 3 && $n['C']['H'] === 1 && $n['H']['H'] === 1 && $n['H']['F'] === 1, 'Conteos incorrectos: ' . json_encode($n));
});
prueba('Cancelación y no-show son absorbentes; una reserva abierta no se cuenta más allá de lo conocido', function () {
    $cancelada = ['registro' => '2026-03-01', 'estado' => 'CANCELADA', 'fecha_ingreso' => '2026-03-10', 'fecha_salida' => '2026-03-12', 'checkin' => null, 'checkout' => null, 'cancelacion' => '2026-03-03'];
    $noShow = ['registro' => '2026-03-01', 'estado' => 'NO_SHOW', 'fecha_ingreso' => '2026-03-02', 'fecha_salida' => '2026-03-04', 'checkin' => null, 'checkout' => null, 'cancelacion' => null];
    $futura = ['registro' => '2026-03-01', 'estado' => 'CONFIRMADA', 'fecha_ingreso' => '2026-03-20', 'fecha_salida' => '2026-03-22', 'checkin' => null, 'checkout' => null, 'cancelacion' => null];
    $n = MarkovServicio::contarTransiciones([$cancelada, $noShow, $futura], '2026-01-01', '2026-03-10');
    afirmar($n['C']['X'] === 1 && $n['C']['N'] === 1, 'Faltan transiciones a absorbentes');
    afirmar($n['C']['C'] === 10, 'Se esperaban 10 transiciones C→C y hubo ' . $n['C']['C']);
    afirmar(array_sum($n['X']) === 0 && array_sum($n['N']) === 0, 'No se cuenta nada desde un absorbente');
});
prueba('Con el historial de la base de datos: matriz válida y cada fila de B suma 1', function () {
    $a = MarkovServicio::analizar(date('Y-m-d', strtotime('-12 months')), date('Y-m-d'), null, 7);
    afirmar($a['valida'], 'Alguna fila de P no suma 1');
    foreach ($a['absorcion']['B'] as $fila) {
        cerca(array_sum($fila), 1.0, 1e-9);
    }
    cerca(array_sum($a['evolucion'][7]), 1.0, 1e-9);
});
prueba('La sobreventa puede usar las probabilidades de Markov', function () {
    $e = SobreventaServicio::evaluar(date('Y-m-d', strtotime('+3 days')), 500, null, 0, 'MARKOV', 0.6);
    afirmar($e['fuente'] === 'MARKOV');
    afirmar($e['p_ausencia'] > 0 && $e['p_ausencia'] < 1);
    cerca(array_sum($e['prob_estados']), 1.0, 1e-9);
    afirmar(isset($e['criterios']['elegida']['savage']));
});

echo "\nEstimación de demanda y tarifas (Sprint 6 · CU-09)\n";
prueba('Factor de ajuste f = 1 + α(Ō − meta)', function () {
    cerca(DemandaServicio::factor(0.88, 0.70, 0.8, 0.85, 1.40), 1.144);
});
prueba('El factor se acota entre el mínimo y el máximo', function () {
    cerca(DemandaServicio::factor(1.0, 0.70, 5, 0.85, 1.40), 1.40);
    cerca(DemandaServicio::factor(0.0, 0.70, 5, 0.85, 1.40), 0.85);
});
prueba('La tarifa sugerida se redondea a Bs 10 (ejemplo: 520 × 1,144 → 590)', function () {
    cerca(DemandaServicio::redondear(520 * 1.144), 590);
});

echo "\nValidación\n";
prueba('Reglas «fecha» y «numero» validan (no se confunden con funciones globales)', function () {
    $d = Validador::validar(['f' => '2026-02-30', 'n' => '12.5'], ['f' => 'opcional', 'n' => 'requerido|numero']);
    afirmar($d['n'] === '12.5');
    lanza(fn () => Validador::validar(['f' => '2026-02-30'], ['f' => 'requerido|fecha']));
    lanza(fn () => Validador::validar(['n' => 'abc'], ['n' => 'requerido|numero']));
});
prueba('Política de contraseñas', function () {
    afirmar(Validador::contrasenaSegura('Admin123*') === null);
    afirmar(Validador::contrasenaSegura('admin123') !== null);
    afirmar(Validador::contrasenaSegura('Corta1*') !== null);
});
prueba('La salida debe ser posterior al ingreso (CU-05)', function () {
    lanza(fn () => DisponibilidadServicio::validarRango('2030-01-10', '2030-01-10'));
    lanza(fn () => DisponibilidadServicio::validarRango('2030-01-10', '2030-01-09'));
});

echo "\nBase de datos (se revierte al final)\n";
try {
    $pdo = BaseDatos::conexion();
    $pdo->beginTransaction();
} catch (Throwable $e) {
    echo "  ! No se pudo conectar a MySQL: {$e->getMessage()}\n  Importe database/hotel_elegance.sql e inicie MySQL.\n";
    exit(1);
}

$ingreso = date('Y-m-d', strtotime('+400 days'));
$salida = date('Y-m-d', strtotime('+403 days'));
$idHab = (int) BaseDatos::valor("SELECT id_habitacion FROM habitacion WHERE estado <> 'MANTENIMIENTO' AND id_categoria = 3 ORDER BY numero LIMIT 1");
$idHuesped = (int) BaseDatos::valor('SELECT id_huesped FROM huesped ORDER BY id_huesped LIMIT 1');
$datos = ['fecha_ingreso' => $ingreso, 'fecha_salida' => $salida, 'cantidad_personas' => 2, 'id_canal' => 1, 'id_huesped' => $idHuesped, 'habitaciones' => [$idHab]];
$idReserva = 0;

prueba('Registrar una reserva calcula el monto noche por noche', function () use ($datos, $idHab, &$idReserva) {
    $idReserva = ReservaServicio::registrar($datos);
    $r = ReservaServicio::obtener($idReserva);
    $cot = TarifaServicio::cotizar(3, $datos['fecha_ingreso'], $datos['fecha_salida']);
    afirmar($r['estado'] === 'CONFIRMADA');
    afirmar(str_starts_with($r['codigo'], 'HE-'));
    cerca((float) $r['monto_total'], $cot['total'], 0.01);
    afirmar(!DisponibilidadServicio::estaDisponible($idHab, $datos['fecha_ingreso'], $datos['fecha_salida']));
});
prueba('NO permite reservar dos veces la misma habitación en fechas que se cruzan', function () use ($datos, $ingreso) {
    lanza(fn () => ReservaServicio::registrar($datos));
    lanza(fn () => ReservaServicio::registrar(['fecha_ingreso' => date('Y-m-d', strtotime($ingreso . ' +2 days')), 'fecha_salida' => date('Y-m-d', strtotime($ingreso . ' +6 days'))] + $datos));
    lanza(fn () => ReservaServicio::registrar(['fecha_ingreso' => date('Y-m-d', strtotime($ingreso . ' -2 days')), 'fecha_salida' => date('Y-m-d', strtotime($ingreso . ' +1 days'))] + $datos));
});
prueba('Sí permite una reserva que ingresa el mismo día de la salida anterior', function () use ($datos, $salida) {
    $id = ReservaServicio::registrar(['fecha_ingreso' => $salida, 'fecha_salida' => date('Y-m-d', strtotime($salida . ' +2 days'))] + $datos);
    afirmar($id > 0);
});
prueba('El disparador de MySQL rechaza un traslape insertado por fuera del sistema', function () use ($datos, $idHab, $idHuesped) {
    BaseDatos::consulta(
        "INSERT INTO reserva (codigo, id_huesped, id_canal, fecha_ingreso, fecha_salida, estado) VALUES ('TEST-1', ?, 1, ?, ?, 'CONFIRMADA')",
        [$idHuesped, $datos['fecha_ingreso'], $datos['fecha_salida']]
    );
    $idOtra = (int) BaseDatos::conexion()->lastInsertId();
    $e = lanza(fn () => BaseDatos::consulta('INSERT INTO detalle_reserva (id_reserva, id_categoria, id_habitacion, subtotal) VALUES (?, 3, ?, 1500)', [$idOtra, $idHab]), PDOException::class);
    afirmar(str_contains($e->getMessage(), 'HABITACION_NO_DISPONIBLE'));
});
prueba('Cancelar exige motivo y, por disparador, deja la reserva CANCELADA y la habitación libre', function () use (&$idReserva, $datos, $idHab) {
    lanza(fn () => ReservaServicio::cancelar($idReserva, 'CAMBIO_DE_PLANES', ''));
    ReservaServicio::cancelar($idReserva, 'CAMBIO_DE_PLANES', 'Prueba automatizada');
    afirmar(ReservaServicio::obtener($idReserva)['estado'] === 'CANCELADA');
    afirmar(DisponibilidadServicio::estaDisponible($idHab, $datos['fecha_ingreso'], $datos['fecha_salida']));
});
prueba('Una reserva cancelada no se puede modificar (CU-05)', function () use (&$idReserva, $datos) {
    lanza(fn () => ReservaServicio::modificar($idReserva, $datos));
});
prueba('Las habitaciones en mantenimiento no aparecen como disponibles', function () use ($ingreso, $salida) {
    $id = (int) BaseDatos::valor("SELECT id_habitacion FROM habitacion WHERE estado = 'MANTENIMIENTO' LIMIT 1");
    $libres = array_column(DisponibilidadServicio::habitacionesDisponibles($ingreso, $salida), 'id_habitacion');
    afirmar($id === 0 || !in_array($id, array_map('intval', $libres), true));
});
prueba('Prioridad de tarifas: especial > alta > baja > base', function () use ($ingreso) {
    TarifaServicio::reiniciarCache();
    $base = TarifaServicio::precioNoche(3, $ingreso);
    foreach ([['BAJA', 400], ['ALTA', 600], ['ESPECIAL', 900]] as [$tipo, $precio]) {
        $id = BaseDatos::insertar('temporada', ['nombre' => "Prueba $tipo", 'tipo' => $tipo, 'fecha_inicio' => $ingreso, 'fecha_fin' => $ingreso]);
        BaseDatos::insertar('tarifa_temporada', ['id_temporada' => $id, 'id_categoria' => 3, 'precio_noche' => $precio]);
    }
    TarifaServicio::reiniciarCache();
    $n = TarifaServicio::precioNoche(3, $ingreso);
    afirmar($n['precio'] === 900.0 && $n['tipo'] === 'ESPECIAL', 'Debía aplicarse la tarifa especial');
    afirmar($base['tipo'] !== 'ESPECIAL' || $base['precio'] !== 900.0);
    TarifaServicio::reiniciarCache();
});
prueba('CU-09: la tasa histórica de no-show está entre 0 y 1', function () {
    $mes = new DateTimeImmutable('first day of last month');
    $t = SobreventaServicio::calcularTasa((int) $mes->format('Y'), (int) $mes->format('n'));
    afirmar($t !== null && $t['tasa_no_show'] >= 0 && $t['tasa_no_show'] <= 1 && $t['total_reservas'] > 0);
});
prueba('CU-09: la evaluación entrega una decisión coherente con el VE', function () {
    $e = SobreventaServicio::evaluar(date('Y-m-d', strtotime('+4 days')));
    afirmar(in_array($e['decision'], ['ACEPTAR', 'RECHAZAR'], true));
    if ($e['ve_aceptar'] <= 0) {
        afirmar($e['decision'] === 'RECHAZAR');
    }
});

// --- Normalización de la base de datos ---
prueba('3FN: el huésped guarda claves de país y ciudad; «Lima, Perú» se separa en ciudad y país', function () {
    $d = HuespedRepositorio::validar([
        'id_tipo_documento' => 2, 'nro_documento' => 'PE7788123', 'nombres' => 'Rosa', 'apellidos' => 'Huamán Ríos',
        'nacionalidad' => 'Peruana', 'ciudad_procedencia' => 'Lima, Perú',
    ]);
    afirmar(!isset($d['nacionalidad']) && !isset($d['ciudad_procedencia']), 'No deben quedar textos repetidos');
    $id = HuespedRepositorio::crear($d);
    $h = HuespedRepositorio::buscar($id);
    afirmar($h['nacionalidad'] === 'Peruana' && $h['pais'] === 'Perú' && $h['ciudad_procedencia'] === 'Lima, Perú');
    afirmar((int) BaseDatos::valor("SELECT COUNT(*) FROM ciudad WHERE nombre = 'Lima'") === 1, 'La ciudad no debe duplicarse');
});
prueba('3FN: una ciudad nueva se registra una sola vez en el catálogo', function () {
    $base = ['id_tipo_documento' => 1, 'nombres' => 'Juan', 'apellidos' => 'Prueba Mamani', 'nacionalidad' => 'Boliviana', 'ciudad_procedencia' => 'Achacachi'];
    $a = HuespedRepositorio::validar(['nro_documento' => '99100001'] + $base);
    $b = HuespedRepositorio::validar(['nro_documento' => '99100002'] + $base);
    afirmar($a['id_ciudad'] === $b['id_ciudad'] && $a['id_pais'] === 1);
    lanza(fn () => HuespedRepositorio::validar(['nro_documento' => '99100003', 'nacionalidad' => 'Marciana'] + $base));
});
prueba('1FN: las comodidades se guardan una por fila y no se duplican', function () {
    ComodidadRepositorio::guardar(1, ['Wi-Fi de alta velocidad', 'Vista a la ciudad', 'Vista a la ciudad', '']);
    afirmar(ComodidadRepositorio::deCategoria(1) === ['Wi-Fi de alta velocidad', 'Vista a la ciudad']);
    afirmar((int) BaseDatos::valor("SELECT COUNT(*) FROM comodidad WHERE nombre = 'Wi-Fi de alta velocidad'") === 1);
});
$idFinalizada = 0;
prueba('Montos derivados: la vista vw_reserva suma el detalle y los consumos con las funciones', function () use ($idHuesped, &$idFinalizada) {
    $hoy = date('Y-m-d');
    $manana = date('Y-m-d', strtotime('+1 day'));
    // sin huésped alojado: si la base se importó hace días puede haber salidas vencidas sin check-out
    $libres = array_filter(DisponibilidadServicio::habitacionesDisponibles($hoy, $manana), fn ($h) => $h['estado'] !== 'OCUPADA');
    $libre = array_values($libres)[0] ?? null;
    afirmar($libre !== null, 'Se necesita una habitación libre hoy');
    $id = ReservaServicio::registrar(['fecha_ingreso' => $hoy, 'fecha_salida' => $manana, 'cantidad_personas' => 1, 'id_canal' => 1, 'id_huesped' => $idHuesped, 'habitaciones' => [(int) $libre['id_habitacion']]]);
    ReservaServicio::checkin($id);
    ReservaServicio::checkout($id, ['cargos_extra' => 45, 'concepto_extra' => 'Minibar', 'id_metodo_pago' => 1]);
    $r = ReservaServicio::obtener($id);
    $subtotal = (float) BaseDatos::valor('SELECT SUM(subtotal) FROM detalle_reserva WHERE id_reserva = ?', [$id]);
    afirmar($r['estado'] === 'FINALIZADA');
    cerca((float) $r['monto_total'], $subtotal, 0.01);
    cerca((float) $r['cargos_extra'], 45.0, 0.01);
    afirmar(BaseDatos::valor('SELECT concepto FROM consumo WHERE id_reserva = ?', [$id]) === 'Minibar');
    cerca(ReservaServicio::pagado($id), $subtotal + 45, 0.01);
    $idFinalizada = $id;
});

// --- Pagos y facturas ---
prueba('CU-07: el check-out emite la factura con el hospedaje y los consumos', function () use (&$idFinalizada) {
    $facturas = FacturaServicio::deReserva($idFinalizada);
    afirmar(count($facturas) === 1 && $facturas[0]['estado'] === 'VIGENTE');
    $f = FacturaServicio::obtener((int) $facturas[0]['id_factura']);
    $r = ReservaServicio::obtener($idFinalizada);
    cerca((float) $f['total'], (float) $r['monto_total'] + (float) $r['cargos_extra'], 0.01);
    afirmar(in_array('Minibar', array_column($f['detalle'], 'concepto'), true));
    afirmar($f['nit_ci'] === $r['nro_documento']);
});
prueba('sp_emitir_factura no permite dos facturas vigentes; se anula y se emite otra', function () use (&$idFinalizada) {
    $e = lanza(fn () => FacturaServicio::emitir($idFinalizada, '1023456028', 'Empresa de Prueba S.R.L.'));
    afirmar(str_contains($e->getMessage(), 'ya tiene una factura vigente'));
    $vigente = FacturaServicio::deReserva($idFinalizada)[0];
    lanza(fn () => FacturaServicio::anular((int) $vigente['id_factura'], 'x'));
    FacturaServicio::anular((int) $vigente['id_factura'], 'NIT incorrecto (prueba)');
    lanza(fn () => FacturaServicio::anular((int) $vigente['id_factura'], 'Otra vez'));
    $nueva = FacturaServicio::emitir($idFinalizada, '1023456028', 'Empresa de Prueba S.R.L.');
    afirmar(str_starts_with($nueva['numero'], 'FAC-'));
    afirmar((int) BaseDatos::valor("SELECT COUNT(*) FROM factura WHERE id_reserva = ? AND estado = 'VIGENTE'", [$idFinalizada]) === 1);
    lanza(fn () => FacturaServicio::emitir((int) BaseDatos::valor("SELECT id_reserva FROM reserva WHERE estado = 'CONFIRMADA' LIMIT 1"), '123', 'Cliente'));
});
prueba('Disparadores: una factura no se puede borrar ni modificar después de emitida', function () use (&$idFinalizada) {
    $id = (int) BaseDatos::valor("SELECT id_factura FROM factura WHERE id_reserva = ? AND estado = 'VIGENTE'", [$idFinalizada]);
    $e = lanza(fn () => BaseDatos::consulta('DELETE FROM factura WHERE id_factura = ?', [$id]), PDOException::class);
    afirmar(str_contains($e->getMessage(), 'no se eliminan'));
    lanza(fn () => BaseDatos::consulta("UPDATE factura SET nit_ci = '999' WHERE id_factura = ?", [$id]), PDOException::class);
    $anulada = (int) BaseDatos::valor("SELECT id_factura FROM factura WHERE estado = 'ANULADA' LIMIT 1");
    lanza(fn () => BaseDatos::consulta("UPDATE factura SET estado = 'VIGENTE' WHERE id_factura = ?", [$anulada]), PDOException::class);
});
prueba('sp_registrar_pago rechaza pagos mayores al saldo o en reservas canceladas', function () {
    $r = BaseDatos::fila("SELECT * FROM vw_reserva WHERE estado = 'CONFIRMADA' AND fecha_ingreso > CURDATE() LIMIT 1");
    $saldo = (float) $r['monto_total'] + (float) $r['cargos_extra'] - ReservaServicio::pagado((int) $r['id_reserva']);
    $e = lanza(fn () => ReservaServicio::registrarPago((int) $r['id_reserva'], $saldo + 100, 1, 'ANTICIPO', null));
    afirmar(str_contains($e->getMessage(), 'supera el saldo'));
    lanza(fn () => ReservaServicio::registrarPago((int) $r['id_reserva'], 50, 2, 'ANTICIPO', null)); // QR sin referencia
    afirmar(ReservaServicio::registrarPago((int) $r['id_reserva'], 50, 2, 'ANTICIPO', 'QR-PRUEBA') > 0);
    $cancelada = (int) BaseDatos::valor("SELECT id_reserva FROM reserva WHERE estado = 'CANCELADA' LIMIT 1");
    lanza(fn () => ReservaServicio::registrarPago($cancelada, 10, 1, 'ANTICIPO', null));
});

// --- Procedimientos almacenados y disparadores ---
prueba('sp_cambiar_estado_habitacion cambia el estado y el disparador escribe el historial', function () {
    $id = (int) BaseDatos::valor("SELECT id_habitacion FROM habitacion WHERE estado = 'DISPONIBLE' LIMIT 1");
    $antes = (int) BaseDatos::valor('SELECT COUNT(*) FROM historial_estado_habitacion WHERE id_habitacion = ?', [$id]);
    afirmar(HabitacionServicio::cambiarEstado($id, 'MANTENIMIENTO', 'Prueba del procedimiento') === true);
    afirmar(HabitacionServicio::cambiarEstado($id, 'MANTENIMIENTO') === false, 'Mismo estado: no hay cambio (flujo 2a)');
    $h = BaseDatos::fila('SELECT * FROM historial_estado_habitacion WHERE id_habitacion = ? ORDER BY id_historial DESC LIMIT 1', [$id]);
    afirmar((int) BaseDatos::valor('SELECT COUNT(*) FROM historial_estado_habitacion WHERE id_habitacion = ?', [$id]) === $antes + 1);
    afirmar($h['estado_anterior'] === 'DISPONIBLE' && $h['estado_nuevo'] === 'MANTENIMIENTO' && $h['motivo'] === 'Prueba del procedimiento');
    lanza(fn () => HabitacionServicio::cambiarEstado($id, 'DEMOLIDA'));
});
prueba('sp_cambiar_estado_habitacion no libera una habitación con huésped alojado', function () {
    $id = (int) BaseDatos::valor("SELECT d.id_habitacion FROM detalle_reserva d JOIN reserva r ON r.id_reserva = d.id_reserva WHERE r.estado = 'EN_CURSO' AND d.id_habitacion IS NOT NULL LIMIT 1");
    $e = lanza(fn () => HabitacionServicio::cambiarEstado($id, 'DISPONIBLE'));
    afirmar(str_contains($e->getMessage(), 'huésped alojado'));
});
prueba('trg_pago_bitacora: un pago insertado por fuera del sistema queda en la bitácora', function () {
    $idReserva = (int) BaseDatos::valor("SELECT id_reserva FROM reserva WHERE estado = 'CONFIRMADA' LIMIT 1");
    $antes = (int) BaseDatos::valor("SELECT COUNT(*) FROM bitacora WHERE modulo = 'Pagos' AND ip = 'BD'");
    BaseDatos::consulta("INSERT INTO pago (id_reserva, id_metodo_pago, concepto, monto) VALUES (?, 1, 'ANTICIPO', 10)", [$idReserva]);
    afirmar((int) BaseDatos::valor("SELECT COUNT(*) FROM bitacora WHERE modulo = 'Pagos' AND ip = 'BD'") === $antes + 1);
});

// --- Eliminaciones ---
prueba('sp_eliminar_huesped borra un huésped sin reservas y el disparador lo deja en la bitácora', function () {
    $id = HuespedRepositorio::crear(HuespedRepositorio::validar([
        'id_tipo_documento' => 1, 'nro_documento' => '99200001', 'nombres' => 'Registro', 'apellidos' => 'Por Error',
        'nacionalidad' => 'Boliviana', 'ciudad_procedencia' => 'La Paz',
    ]));
    BaseDatos::llamar('sp_eliminar_huesped', [$id, null]);
    afirmar(HuespedRepositorio::buscar($id) === null);
    afirmar((int) BaseDatos::valor('SELECT eliminado FROM huesped WHERE id_huesped = ?', [$id]) === 1, 'La fila debe seguir en la tabla (borrado lógico)');
    afirmar((bool) BaseDatos::valor("SELECT 1 FROM bitacora WHERE accion = 'Eliminar huésped' AND descripcion LIKE '%99200001%'"));
    $otraVez = HuespedRepositorio::crear(HuespedRepositorio::validar([
        'id_tipo_documento' => 1, 'nro_documento' => '99200001', 'nombres' => 'Registro', 'apellidos' => 'Restaurado',
        'nacionalidad' => 'Boliviana', 'ciudad_procedencia' => 'La Paz',
    ]));
    afirmar($otraVez === $id && HuespedRepositorio::buscar($id)['apellidos'] === 'Restaurado', 'Registrar el mismo documento restaura al huésped eliminado');
});
prueba('sp_eliminar_huesped no borra un huésped que tiene reservas', function () use ($idHuesped) {
    $e = lanza(fn () => BaseDatos::llamar('sp_eliminar_huesped', [$idHuesped, null]));
    afirmar(str_contains($e->getMessage(), 'reserva(s)'));
    afirmar(HuespedRepositorio::buscar($idHuesped) !== null);
});
prueba('Eliminar pago: se permite en una reserva activa y el disparador lo bloquea si está finalizada', function () {
    $idActiva = (int) BaseDatos::valor("SELECT p.id_pago FROM pago p JOIN reserva r ON r.id_reserva = p.id_reserva WHERE r.estado = 'CONFIRMADA' LIMIT 1");
    $reserva = (int) BaseDatos::valor('SELECT id_reserva FROM pago WHERE id_pago = ?', [$idActiva]);
    $antes = (float) BaseDatos::valor('SELECT fn_pagado_reserva(?)', [$reserva]);
    $monto = (float) BaseDatos::valor('SELECT monto FROM pago WHERE id_pago = ?', [$idActiva]);
    FacturaServicio::eliminarPago($idActiva);
    afirmar((int) BaseDatos::valor('SELECT eliminado FROM pago WHERE id_pago = ?', [$idActiva]) === 1, 'El pago sigue en la tabla marcado como eliminado');
    cerca((float) BaseDatos::valor('SELECT fn_pagado_reserva(?)', [$reserva]), $antes - $monto, 0.001);
    afirmar((bool) BaseDatos::valor("SELECT 1 FROM bitacora WHERE accion = 'Eliminar pago' AND ip = 'BD'"));
    $idFinalizada = (int) BaseDatos::valor("SELECT p.id_pago FROM pago p JOIN reserva r ON r.id_reserva = p.id_reserva WHERE r.estado = 'FINALIZADA' LIMIT 1");
    $e = lanza(fn () => FacturaServicio::eliminarPago($idFinalizada));
    afirmar(str_contains($e->getMessage(), 'finalizada'));
    lanza(fn () => BaseDatos::consulta('DELETE FROM pago WHERE id_pago = ?', [$idFinalizada]), PDOException::class);
});

// --- Validaciones de los campos (teléfono, documento, nacionalidad, ciudad) ---
prueba('Teléfono: se valida la cantidad de dígitos según el país y se guarda normalizado', function () {
    $t = fn (string $n, ?int $pais = null) => \App\Core\Telefono::validar($n, $pais);
    afirmar($t('123')[0] === false, 'Un teléfono de 3 dígitos no debe pasar');
    afirmar($t('7152348', 1)[0] === false && $t('715234801', 1)[0] === false);
    afirmar($t('91523480', 1)[0] === false, 'En Bolivia no empieza con 9');
    afirmar($t('77777777', 1)[0] === false, 'Un solo dígito repetido no es válido');
    afirmar($t('715-234-80', 1) === [true, '+591 71523480']);
    afirmar($t('+591 2 222 1845') === [true, '+591 22221845']);
    afirmar($t('987654321', 2) === [true, '+51 987654321']);
    afirmar($t('+1 305 555 0199', 1) === [true, '+1 3055550199'], 'El código escrito manda sobre el desplegable');
    afirmar($t('71a23480', 1)[0] === false);
    afirmar(\App\Core\Telefono::separar('+51 987654321') === [2, '987654321']);
    $e = lanza(fn () => Validador::validar(['telefono' => '123', 'telefono_pais' => '1'], ['telefono' => 'opcional|telefono']));
    afirmar(str_contains($e->errores()['telefono'], '8 dígitos'));
});
prueba('Todos los teléfonos y documentos de los datos de prueba cumplen las reglas nuevas', function () {
    foreach (BaseDatos::filas('SELECT telefono, id_pais FROM huesped WHERE telefono IS NOT NULL UNION ALL SELECT telefono, 1 FROM empleado WHERE telefono IS NOT NULL') as $f) {
        [$ok, $r] = \App\Core\Telefono::validar($f['telefono'], $f['id_pais']);
        afirmar($ok && $r === $f['telefono'], "Teléfono no válido en los datos: {$f['telefono']}");
    }
    foreach (BaseDatos::filas('SELECT id_tipo_documento, nro_documento FROM huesped') as $f) {
        afirmar(Validador::documentoPorTipo((int) $f['id_tipo_documento'], $f['nro_documento']) === null, "Documento no válido: {$f['nro_documento']}");
    }
});
prueba('Documento según su tipo: CI con complemento, pasaporte y DNI', function () {
    afirmar(Validador::documentoPorTipo(1, '4785123') === null && Validador::documentoPorTipo(1, '4785123-1a') === null);
    afirmar(Validador::documentoPorTipo(1, '123') !== null && Validador::documentoPorTipo(1, 'ABC1234') !== null);
    afirmar(Validador::documentoPorTipo(2, 'PE1234567') === null && Validador::documentoPorTipo(2, 'ABCDEFG') !== null);
    afirmar(Validador::documentoPorTipo(3, '12') !== null);
});
prueba('Nacionalidad y ciudad: se eligen de la lista; «Otra ciudad» se normaliza y no se duplica', function () {
    $d = \App\Repositorios\UbicacionRepositorio::resolver(['id_pais' => 2, 'id_ciudad' => 'otra', 'ciudad_otra' => '  tacna  ']);
    afirmar($d['id_pais'] === 2 && BaseDatos::valor('SELECT nombre FROM ciudad WHERE id_ciudad = ?', [$d['id_ciudad']]) === 'Tacna');
    $otra = \App\Repositorios\UbicacionRepositorio::resolver(['id_pais' => 2, 'id_ciudad' => 'otra', 'ciudad_otra' => 'TACNA']);
    afirmar($otra['id_ciudad'] === $d['id_ciudad'], 'La misma ciudad escrita distinto no se duplica');
    lanza(fn () => \App\Repositorios\UbicacionRepositorio::resolver(['id_pais' => 999, 'id_ciudad' => '1']));
    lanza(fn () => \App\Repositorios\UbicacionRepositorio::resolver(['id_pais' => 1, 'id_ciudad' => 'otra', 'ciudad_otra' => 'L4 P4z']));
    lanza(fn () => \App\Repositorios\UbicacionRepositorio::resolver(['id_pais' => 1, 'id_ciudad' => '']));
    afirmar(\App\Repositorios\UbicacionRepositorio::normalizarCiudad('santa cruz de la sierra') === 'Santa Cruz de la Sierra');
});
prueba('Huésped: rechaza CI con letras, nombres sin letras y fechas de nacimiento imposibles', function () {
    $base = ['id_tipo_documento' => 1, 'nro_documento' => '99300001', 'nombres' => 'Ana', 'apellidos' => 'Rojas', 'id_pais' => 1, 'id_ciudad' => (string) BaseDatos::valor('SELECT id_ciudad FROM ciudad WHERE id_pais = 1 LIMIT 1')];
    afirmar(HuespedRepositorio::validar($base)['id_pais'] === 1);
    lanza(fn () => HuespedRepositorio::validar(['nro_documento' => 'ABC123X'] + $base));
    lanza(fn () => HuespedRepositorio::validar(['nombres' => '.-'] + $base));
    lanza(fn () => HuespedRepositorio::validar(['fecha_nacimiento' => '1890-01-01'] + $base));
    lanza(fn () => HuespedRepositorio::validar(['telefono' => '555', 'telefono_pais' => '1'] + $base));
});

// --- Tipo de cambio Bs/USD ---
\App\Servicios\TipoCambioServicio::guardar(11.90, 'Prueba');
prueba('Tipo de cambio: lee la «Última cotización» de la página del BCB y el JSON de respaldo', function () {
    $html = '<style>.x{color:red}</style><div class="vrd">Última cotización</div><strong>Bs 11,90/$us</strong><p>Compra (Bs/$us) 11,86</p>';
    afirmar(\App\Servicios\TipoCambioServicio::leerPaginaBcb($html) === 11.9);
    afirmar(\App\Servicios\TipoCambioServicio::leerPaginaBcb('<p>Página en mantenimiento</p>') === null);
    $json = '{"bank":"bcbol","rates":[{"base":"EUR","quote":"BOB","value":13.7},{"base":"USD","quote":"BOB","type":"reference","value":11.9}]}';
    afirmar(\App\Servicios\TipoCambioServicio::leerJson($json) === 11.9);
    afirmar(\App\Servicios\TipoCambioServicio::leerJson('{"rates":[{"base":"USD","quote":"BOB","value":0.5}]}') === null, 'Un valor absurdo se descarta');
});
prueba('Tipo de cambio: se usa el del día y convierte bolivianos a dólares', function () {
    $tc = \App\Servicios\TipoCambioServicio::actual();
    afirmar($tc['valor'] === 11.9 && $tc['origen'] === 'hoy');
    cerca(\App\Servicios\TipoCambioServicio::aDolares(1190), 100.0);
    afirmar(usd(1190) === "\$us\u{00A0}100,00");
});
prueba('Pago en dólares: se guarda en USD con su tipo de cambio y se suma en Bs al saldo', function () {
    $id = (int) BaseDatos::valor("SELECT r.id_reserva FROM vw_reserva r WHERE r.estado = 'CONFIRMADA' AND r.monto_total - fn_pagado_reserva(r.id_reserva) > 500 LIMIT 1");
    $antes = (float) BaseDatos::valor('SELECT fn_pagado_reserva(?)', [$id]);
    $idPago = ReservaServicio::registrarPago($id, 20, 1, 'ANTICIPO', null, 'USD');
    $p = BaseDatos::fila('SELECT * FROM pago WHERE id_pago = ?', [$idPago]);
    afirmar($p['moneda'] === 'USD' && (float) $p['monto_moneda'] === 20.0 && (float) $p['tipo_cambio'] === 11.9);
    cerca((float) $p['monto'], 238.0, 0.001);
    cerca((float) BaseDatos::valor('SELECT fn_pagado_reserva(?)', [$id]), $antes + 238, 0.001);
    $e = lanza(fn () => BaseDatos::llamar('sp_registrar_pago', [$id, 1, 'ANTICIPO', 100, null, null, 'USD', 20, 11.9]));
    afirmar(str_contains($e->getMessage(), 'no coincide'));
    lanza(fn () => BaseDatos::llamar('sp_registrar_pago', [$id, 1, 'ANTICIPO', 10, null, null, 'EUR', null, null]));
});

// --- Portal del cliente («Mi cuenta») ---
$ciudadLaPaz = (string) BaseDatos::valor("SELECT id_ciudad FROM ciudad WHERE nombre = 'La Paz' AND id_pais = 1");
$registroCliente = fn (array $cambios = []) => $cambios + [
    'id_tipo_documento' => '1', 'nro_documento' => '99600001', 'nombres' => 'Lucía', 'apellidos' => 'Prueba Portal',
    'id_pais' => '1', 'id_ciudad' => $ciudadLaPaz, 'telefono' => '71234567', 'telefono_pais' => '1',
    'correo' => 'lucia.portal@correo.com', 'contrasena' => 'Clave123*', 'contrasena_confirmacion' => 'Clave123*', 'acepto' => '1',
];
prueba('Portal: registrarse crea el huésped y la cuenta, e inicia la sesión del cliente', function () use ($registroCliente) {
    $id = \App\Servicios\ClienteServicio::registrar($registroCliente());
    $c = \App\Servicios\ClienteServicio::actual();
    afirmar($c !== null && (int) $c['id_cuenta'] === $id && $c['nro_documento'] === '99600001' && $c['telefono'] === '+591 71234567');
    \App\Servicios\ClienteServicio::cerrar();
    afirmar(\App\Servicios\ClienteServicio::actual() === null);
    lanza(fn () => \App\Servicios\ClienteServicio::registrar($registroCliente(['nro_documento' => '99600002'])));
    \App\Servicios\ClienteServicio::ingresar('LUCIA.PORTAL@correo.com', 'Clave123*');
    afirmar(\App\Servicios\ClienteServicio::actual()['nombres'] === 'Lucía');
    \App\Servicios\ClienteServicio::cerrar();
});
prueba('Portal: si ya se hospedó, la cuenta se vincula a su historial solo si el correo coincide', function () use ($registroCliente) {
    $h = BaseDatos::fila("SELECT h.* FROM huesped h WHERE h.correo IS NOT NULL AND h.id_tipo_documento = 1 AND NOT EXISTS (SELECT 1 FROM cuenta_cliente c WHERE c.id_huesped = h.id_huesped) AND EXISTS (SELECT 1 FROM reserva r WHERE r.id_huesped = h.id_huesped) LIMIT 1");
    $datos = ['nro_documento' => $h['nro_documento'], 'nombres' => $h['nombres'], 'apellidos' => $h['apellidos']];
    $e = lanza(fn () => \App\Servicios\ClienteServicio::registrar($registroCliente($datos + ['correo' => 'otra.persona@correo.com'])));
    afirmar(str_contains($e->getMessage(), 'otro correo'));
    $antes = (int) BaseDatos::valor('SELECT COUNT(*) FROM huesped');
    \App\Servicios\ClienteServicio::registrar($registroCliente($datos + ['correo' => $h['correo']]));
    afirmar((int) BaseDatos::valor('SELECT COUNT(*) FROM huesped') === $antes, 'No se duplica el huésped');
    $c = \App\Servicios\ClienteServicio::actual();
    afirmar((int) $c['id_huesped'] === (int) $h['id_huesped'] && count(\App\Servicios\ClienteServicio::reservas((int) $h['id_huesped'])) > 0);
    \App\Servicios\ClienteServicio::cerrar();
});
prueba('Portal: 5 intentos fallidos bloquean la cuenta 15 minutos', function () {
    $correo = 'lucia.portal@correo.com';
    for ($i = 1; $i <= 5; $i++) {
        $e = lanza(fn () => \App\Servicios\ClienteServicio::ingresar($correo, 'incorrecta'));
    }
    afirmar(str_contains($e->getMessage(), 'bloqueada'));
    $e = lanza(fn () => \App\Servicios\ClienteServicio::ingresar($correo, 'Clave123*'));
    afirmar(str_contains($e->getMessage(), 'bloqueada hasta'));
});
prueba('Portal: un cliente no ve reservas ni facturas de otro huésped', function () {
    $c = BaseDatos::fila('SELECT * FROM cuenta_cliente WHERE eliminado = 0 ORDER BY id_cuenta LIMIT 1');
    $ajena = BaseDatos::fila('SELECT r.codigo, f.id_factura FROM reserva r JOIN factura f ON f.id_reserva = r.id_reserva WHERE r.id_huesped <> ? LIMIT 1', [$c['id_huesped']]);
    afirmar(\App\Servicios\ClienteServicio::reserva((int) $c['id_huesped'], $ajena['codigo']) === null);
    afirmar(\App\Servicios\ClienteServicio::factura((int) $c['id_huesped'], (int) $ajena['id_factura']) === null);
    $propia = BaseDatos::fila('SELECT r.codigo, f.id_factura FROM reserva r JOIN factura f ON f.id_reserva = r.id_reserva WHERE r.id_huesped = ? LIMIT 1', [$c['id_huesped']]);
    afirmar(\App\Servicios\ClienteServicio::reserva((int) $c['id_huesped'], $propia['codigo'])['pagos'] !== null);
    afirmar(\App\Servicios\ClienteServicio::factura((int) $c['id_huesped'], (int) $propia['id_factura']) !== null);
});

// --- Borrado lógico y protección de cuentas ---
prueba('Borrado lógico: ningún DELETE pasa en las 10 tablas protegidas, ni desde phpMyAdmin', function () {
    foreach (\App\Servicios\PapeleraServicio::TIPOS as $tabla => [$clave]) {
        $id = BaseDatos::valor("SELECT $clave FROM $tabla LIMIT 1");
        if ($id === null) {
            continue;
        }
        $e = lanza(fn () => BaseDatos::consulta("DELETE FROM $tabla WHERE $clave = ?", [$id]), PDOException::class);
        afirmar(str_contains($e->getMessage(), 'Borrado lógico'), "La tabla $tabla no está protegida");
    }
});
prueba('Papelera: una habitación eliminada desaparece del inventario y se restaura igual', function () {
    $total = DisponibilidadServicio::totalHabitaciones();
    $id = (int) BaseDatos::valor("SELECT id_habitacion FROM habitacion WHERE estado = 'DISPONIBLE' AND eliminado = 0 LIMIT 1");
    \App\Servicios\PapeleraServicio::eliminar('habitacion', $id, 'prueba');
    afirmar(DisponibilidadServicio::totalHabitaciones() === $total - 1);
    afirmar(count(array_filter(\App\Servicios\PapeleraServicio::listar('habitacion'), fn ($r) => (int) $r['id'] === $id)) === 1);
    \App\Servicios\PapeleraServicio::restaurar('habitacion', $id);
    afirmar(DisponibilidadServicio::totalHabitaciones() === $total);
    lanza(fn () => \App\Servicios\PapeleraServicio::restaurar('habitacion', $id));
});
prueba('El disparador no deja al sistema sin administrador activo', function () {
    $admins = BaseDatos::consulta("SELECT id_usuario FROM usuario WHERE id_rol = 1 AND estado = 'ACTIVO' AND eliminado = 0")->fetchAll(\PDO::FETCH_COLUMN);
    $ultimo = (int) array_pop($admins);
    foreach ($admins as $id) {
        BaseDatos::consulta("UPDATE usuario SET estado = 'INACTIVO' WHERE id_usuario = ?", [$id]);
    }
    afirmar(\App\Servicios\CuentaServicio::esUltimoAdmin($ultimo));
    foreach (["estado = 'BLOQUEADO'", "estado = 'INACTIVO'", 'id_rol = 2', 'eliminado = 1'] as $cambio) {
        $e = lanza(fn () => BaseDatos::consulta("UPDATE usuario SET $cambio WHERE id_usuario = ?", [$ultimo]), PDOException::class);
        afirmar(str_contains($e->getMessage(), 'único administrador'));
    }
    lanza(fn () => \App\Servicios\CuentaServicio::eliminar($ultimo));
    foreach ($admins as $id) {
        BaseDatos::consulta("UPDATE usuario SET estado = 'ACTIVO' WHERE id_usuario = ?", [$id]);
    }
});
prueba('Nadie puede eliminar, deshabilitar ni cambiar el rol de su propia cuenta', function () {
    $yo = BaseDatos::fila("SELECT u.*, r.nombre AS rol FROM usuario u JOIN rol r ON r.id_rol = u.id_rol WHERE u.nombre_usuario = 'recepcion'");
    Autenticacion::simular($yo);
    foreach ([
        fn () => \App\Servicios\CuentaServicio::eliminar((int) $yo['id_usuario']),
        fn () => \App\Servicios\CuentaServicio::cambiarEstado((int) $yo['id_usuario'], 'INACTIVO'),
        fn () => \App\Servicios\CuentaServicio::asignarRol((int) $yo['id_usuario'], 1),
    ] as $accion) {
        $e = lanza($accion);
        afirmar(str_contains($e->getMessage(), 'su propia cuenta'));
    }
    Autenticacion::simular(null);
    afirmar((int) BaseDatos::valor('SELECT eliminado FROM usuario WHERE id_usuario = ?', [$yo['id_usuario']]) === 0);
});
prueba('Eliminar una cuenta es lógico: no puede ingresar y crearla de nuevo la restaura', function () {
    $u = BaseDatos::fila("SELECT * FROM usuario WHERE nombre_usuario = 'rcondori'");
    \App\Servicios\CuentaServicio::eliminar((int) $u['id_usuario']);
    afirmar((int) BaseDatos::valor('SELECT eliminado FROM usuario WHERE id_usuario = ?', [$u['id_usuario']]) === 1);
    lanza(fn () => \App\Servicios\CuentaServicio::iniciarSesion('rcondori', 'cualquiera', '127.0.0.1'));
    $cuenta = \App\Servicios\CuentaServicio::crearCuenta((int) $u['id_empleado'], 2);
    afirmar($cuenta['id_usuario'] === (int) $u['id_usuario'] && $cuenta['nombre_usuario'] === 'rcondori');
});

prueba('El respaldo incluye tablas, datos, funciones, vistas, procedimientos y disparadores', function () {
    $sql = RespaldoServicio::generar();
    foreach (['CREATE TABLE `reserva`', 'INSERT INTO `factura`', 'FUNCTION `fn_monto_reserva`', 'VIEW `vw_reserva`', 'PROCEDURE `sp_emitir_factura`', 'TRIGGER trg_factura_proteger'] as $parte) {
        afirmar(str_contains($sql, $parte), "Falta $parte");
    }
    afirmar(!str_contains($sql, 'DEFINER='));
});

prueba('Lista de espera: una cancelación avisa a quien espera esa categoría y la reserva la marca atendida', function () use ($idHuesped) {
    $r = BaseDatos::fila("SELECT r.id_reserva, r.fecha_ingreso, r.fecha_salida, d.id_categoria FROM reserva r JOIN detalle_reserva d ON d.id_reserva = r.id_reserva WHERE r.estado = 'CONFIRMADA' AND r.fecha_ingreso > CURDATE() AND d.id_habitacion IS NOT NULL LIMIT 1");
    $id = BaseDatos::insertar('lista_espera', ['id_huesped' => $idHuesped, 'id_categoria' => (int) $r['id_categoria'], 'fecha_ingreso' => $r['fecha_ingreso'], 'fecha_salida' => $r['fecha_salida']]);
    ReservaServicio::cancelar((int) $r['id_reserva'], 'CAMBIO_DE_PLANES', 'Prueba de lista de espera');
    afirmar(BaseDatos::valor('SELECT estado FROM lista_espera WHERE id_espera = ?', [$id]) === 'AVISAR');
    $libre = DisponibilidadServicio::habitacionesDisponibles($r['fecha_ingreso'], $r['fecha_salida'], (int) $r['id_categoria'])[0];
    $nueva = ReservaServicio::registrar(['fecha_ingreso' => $r['fecha_ingreso'], 'fecha_salida' => $r['fecha_salida'], 'cantidad_personas' => 1, 'id_canal' => 1, 'id_huesped' => $idHuesped, 'habitaciones' => [(int) $libre['id_habitacion']], 'id_espera' => $id]);
    $e = BaseDatos::fila('SELECT estado, id_reserva FROM lista_espera WHERE id_espera = ?', [$id]);
    afirmar($e['estado'] === 'ATENDIDA' && (int) $e['id_reserva'] === $nueva);
});

prueba('Pronóstico: en libros + pickup, siempre entre 0 y la capacidad', function () {
    $p = PronosticoServicio::calcular(14);
    afirmar(count($p['filas']) === 14 && $p['capacidad'] > 0);
    foreach ($p['filas'] as $f) {
        afirmar($f['pronostico'] === max(0, min($p['capacidad'], $f['en_libros'] + $f['pickup'])));
        afirmar($f['en_libros'] <= $p['capacidad'] + 2);
    }
});

// --- Sesiones (CU-01) ---
prueba('Inicio de sesión correcto con usuario y contraseña', function () {
    $u = CuentaServicio::iniciarSesion('admin', 'Admin123*', '127.0.0.1');
    afirmar($u['rol'] === 'Administrador');
});
prueba('Contraseña incorrecta: mensaje genérico; a los 5 intentos la cuenta se BLOQUEA', function () {
    BaseDatos::consulta("UPDATE usuario SET intentos_fallidos = 0, estado = 'ACTIVO' WHERE nombre_usuario = 'gerente'");
    for ($i = 1; $i <= 5; $i++) {
        $e = lanza(fn () => CuentaServicio::iniciarSesion('gerente', 'Incorrecta' . $i, '127.0.0.1'));
    }
    afirmar(BaseDatos::valor("SELECT estado FROM usuario WHERE nombre_usuario = 'gerente'") === 'BLOQUEADO');
    lanza(fn () => CuentaServicio::iniciarSesion('gerente', 'Gerente123*', '127.0.0.1'));
});
prueba('CU-02: el nombre de usuario propuesto no se repite (agrega un número)', function () {
    $n = CuentaServicio::proponerNombreUsuario('Carla', 'Mendoza Rojas');
    afirmar($n !== 'admin' && preg_match('/^cmendoza\d*$/', $n) === 1);
});

// --- Permisos por rol ---
prueba('Permisos: recepción opera reservas pero no ve reportes ni usuarios', function () {
    afirmar(Autenticacion::puede('reservas.gestionar', 'Recepcionista'));
    afirmar(Autenticacion::puede('recepcion.operar', 'Recepcionista'));
    afirmar(!Autenticacion::puede('reportes.ver', 'Recepcionista'));
    afirmar(!Autenticacion::puede('usuarios.gestionar', 'Recepcionista'));
});
prueba('Permisos: el gerente ve reportes, sobreventa y tarifas, pero no gestiona reservas', function () {
    foreach (['reportes.ver', 'sobreventa.ver', 'tarifas.ver', 'dashboard.ver'] as $p) {
        afirmar(Autenticacion::puede($p, 'Gerente'), $p);
    }
    afirmar(!Autenticacion::puede('reservas.gestionar', 'Gerente'));
    afirmar(!Autenticacion::puede('tarifas.gestionar', 'Gerente'));
});
prueba('Permisos: el administrador puede todo', function () {
    foreach (array_keys(Autenticacion::permisos()) as $p) {
        afirmar(Autenticacion::puede($p, 'Administrador'), $p);
    }
});

$pdo->rollBack();

echo "\n" . str_repeat('─', 60) . "\n";
echo $fallidas ? "  $aprobadas aprobadas, " . count($fallidas) . " fallidas\n" : "  Todas las pruebas aprobadas ($aprobadas)\n";
exit($fallidas ? 1 : 0);
