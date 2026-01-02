<?php
session_start();

require_once 'modelo/Partida.php';

// Inicializar o recuperar la partida
if (!isset($_SESSION['partida']) || isset($_POST['reiniciar'])) {
  $_SESSION['partida'] = serialize(new Partida("Jugador 1", "Jugador 2"));
  $_SESSION['casilla_seleccionada'] = null;
}

$partida = unserialize($_SESSION['partida']);

// Procesar jugada
if (isset($_POST['seleccionar_casilla'])) {
  $casilla = $_POST['seleccionar_casilla'];

  // Si no hay casilla seleccionada, seleccionar esta
  if ($_SESSION['casilla_seleccionada'] === null) {
    $_SESSION['casilla_seleccionada'] = $casilla;
  } else {
    // Ya hay una casilla seleccionada, intentar mover
    $origen = $_SESSION['casilla_seleccionada'];
    $destino = $casilla;

    $partida->jugada($origen, $destino);
    $_SESSION['casilla_seleccionada'] = null;

    // Guardar la partida actualizada
    $_SESSION['partida'] = serialize($partida);
  }
}

// Cancelar selección
if (isset($_POST['cancelar'])) {
  $_SESSION['casilla_seleccionada'] = null;
}

$casillaSeleccionada = $_SESSION['casilla_seleccionada'];
$marcador = $partida->marcador();
$mensaje = $partida->getMensaje();
$turno = $partida->getTurno();

/**
 * Obtiene la ruta de la imagen de una pieza
 */
function obtenerImagenPieza($pieza)
{
  if ($pieza === null) return '';

  $color = $pieza->getColor();
  $carpeta = ($color === 'blancas') ? 'imagenes/fichas_blancas' : 'imagenes/fichas_negras';
  $colorNombre = ($color === 'blancas') ? 'blanca' : 'negro';

  if ($pieza instanceof Torre) {
    $nombre = 'torre_' . $colorNombre;
  } elseif ($pieza instanceof Caballo) {
    $nombre = 'caballo_' . $colorNombre;
  } elseif ($pieza instanceof Alfil) {
    $nombre = 'alfil_' . $colorNombre;
  } elseif ($pieza instanceof Dama) {
    $nombre = 'dama_' . $colorNombre;
  } elseif ($pieza instanceof Rey) {
    $nombre = 'rey_' . $colorNombre;
  } elseif ($pieza instanceof Peon) {
    $nombre = 'peon_' . $colorNombre;
  } else {
    return '';
  }

  return $carpeta . '/' . $nombre . '.png';
}

/**
 * Obtiene la pieza en una posición del tablero
 */
function obtenerPiezaEnCasilla($posicion, $partida)
{
  $jugadores = $partida->getJugadores();

  $pieza = $jugadores['blancas']->getPiezaEnPosicion($posicion);
  if ($pieza) return $pieza;

  $pieza = $jugadores['negras']->getPiezaEnPosicion($posicion);
  if ($pieza) return $pieza;

  return null;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Partida de Ajedrez - DWES05</title>
  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <div class="container">
    <h1>Partida de Ajedrez</h1>

    <!-- Mensaje de estado -->
    <div class="mensaje <?php echo $partida->estaTerminada() ? 'terminada' : ''; ?>">
      <?php echo htmlspecialchars($mensaje); ?>
    </div>

    <!-- Marcador -->
    <div class="marcador">
      <div class="marcador-item blancas">
        <strong>Blancas:</strong> <?php echo $marcador[0]; ?> puntos
      </div>
      <div class="marcador-item negras">
        <strong>Negras:</strong> <?php echo $marcador[1]; ?> puntos
      </div>
    </div>

    <!-- Tablero -->
    <div class="tablero-contenedor">
      <!-- Esquina superior izquierda -->
      <div class="coordenada-esquina-superior-izquierda"></div>

      <!-- Letras superiores (A-H) -->
      <?php
      $letras = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
      foreach ($letras as $letra):
      ?>
        <div class="coordenada-superior"><?php echo $letra; ?></div>
      <?php endforeach; ?>

      <!-- Esquina superior derecha -->
      <div class="coordenada-esquina-superior-derecha"></div>

      <?php
      // Recorrer el tablero (fila 8 a fila 1)
      for ($fila = 0; $fila < 8; $fila++):
        $numeroFila = 8 - $fila;
      ?>
        <!-- Número izquierdo -->
        <div class="coordenada-izquierda"><?php echo $numeroFila; ?></div>

        <?php
        for ($col = 0; $col < 8; $col++):
          $columna = $letras[$col];
          $posicion = $columna . $numeroFila;

          // Color de la casilla
          $colorCasilla = ($fila + $col) % 2 == 0 ? 'blanca' : 'negra';

          // Obtener pieza en esta casilla
          $pieza = obtenerPiezaEnCasilla($posicion, $partida);

          // Verificar si es la casilla seleccionada
          $esSeleccionada = ($casillaSeleccionada === $posicion);

          // Si hay una casilla seleccionada, calcular movimientos posibles
          $esMovimientoPosible = false;
          if ($casillaSeleccionada !== null && !$esSeleccionada) {
            $piezaSeleccionada = obtenerPiezaEnCasilla($casillaSeleccionada, $partida);
            if ($piezaSeleccionada && $piezaSeleccionada->getColor() === $turno) {
              // Verificar si hay una pieza en el destino
              $piezaEnDestino = obtenerPiezaEnCasilla($posicion, $partida);
              $esCaptura = ($piezaEnDestino !== null);

              // Para peones, verificar con el parámetro de captura
              if ($piezaSeleccionada instanceof Peon) {
                $movimientos = $piezaSeleccionada->simulaMovimiento($posicion, $esCaptura);
              } else {
                $movimientos = $piezaSeleccionada->simulaMovimiento($posicion);
              }

              if (!empty($movimientos)) {
                // Verificar que no hay piezas bloqueando (excepto caballo)
                $bloqueado = false;

                if (!($piezaSeleccionada instanceof Caballo)) {
                  // Revisar todas las casillas intermedias (no la final)
                  for ($i = 0; $i < count($movimientos) - 1; $i++) {
                    if (obtenerPiezaEnCasilla($movimientos[$i], $partida) !== null) {
                      $bloqueado = true;
                      break;
                    }
                  }
                }

                // Si no está bloqueado y el destino es válido
                if (!$bloqueado) {
                  // Si hay pieza en destino, debe ser enemiga
                  if ($piezaEnDestino !== null) {
                    if ($piezaEnDestino->getColor() !== $turno) {
                      $esMovimientoPosible = true;
                    }
                  } else {
                    // Casilla vacía, movimiento válido
                    $esMovimientoPosible = true;
                  }
                }
              }
            }
          }
        ?>
          <div class="casilla <?php echo $colorCasilla; ?> <?php echo $esSeleccionada ? 'seleccionada' : ''; ?>">
            <?php if ($pieza !== null): ?>
              <!-- Hay una pieza en esta casilla -->
              <form method="post" class="formulario">
                <button type="submit"
                  name="seleccionar_casilla"
                  value="<?php echo $posicion; ?>"
                  class="btn-pieza-casilla">
                  <img src="<?php echo obtenerImagenPieza($pieza); ?>"
                    alt="<?php echo get_class($pieza); ?>"
                    class="imagen-pieza">
                </button>
              </form>
            <?php elseif ($esMovimientoPosible): ?>
              <!-- Casilla vacía pero es un movimiento posible -->
              <form method="post" class="formulario">
                <button type="submit"
                  name="seleccionar_casilla"
                  value="<?php echo $posicion; ?>"
                  class="btn-movimiento">
                  <span class="indicador-movimiento"></span>
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endfor; ?>

        <!-- Número derecho -->
        <div class="coordenada-derecha"><?php echo $numeroFila; ?></div>
      <?php endfor; ?>

      <!-- Esquina inferior izquierda -->
      <div class="coordenada-esquina-inferior-izquierda"></div>

      <!-- Letras inferiores -->
      <?php foreach ($letras as $letra): ?>
        <div class="coordenada-inferior"><?php echo $letra; ?></div>
      <?php endforeach; ?>

      <!-- Esquina inferior derecha -->
      <div class="coordenada-esquina-inferior-derecha"></div>
    </div>

    <!-- Botones de control -->
    <div class="botones-control">
      <?php if ($casillaSeleccionada !== null): ?>
        <form method="post" style="display: inline;">
          <button type="submit" name="cancelar" class="btn-cancelar">
            Cancelar selección (<?php echo $casillaSeleccionada; ?>)
          </button>
        </form>
      <?php endif; ?>

      <form method="post" style="display: inline;">
        <button type="submit" name="reiniciar" class="btn-reiniciar">
          Reiniciar Partida
        </button>
      </form>
    </div>

    <!-- Instrucciones -->
    <div class="instrucciones">
      <p><strong>Cómo jugar:</strong></p>
      <ol>
        <li>Haz clic en una pieza del color del turno actual para seleccionarla</li>
        <li>Haz clic en una casilla destacada para mover la pieza</li>
        <li>Captura el rey enemigo para ganar</li>
      </ol>
    </div>
  </div>
</body>

</html>