<?php

include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../config/acceso_bd.php");
//controlador
$barra = [
    [
        "TEXTO" => "Inicio",
        "ENLACE" => "/index.php",
        "ADICIONAL" => " >> "
    ],
    [
        "TEXTO" => "Index R9",
        "ADICIONAL" => " >> "
    ]
];

// guardo la direccion de la pagina visitada
$_SESSION["paginaActual"] = "/aplicacion/usuarios/index.php";

// si no hay un usuario conectado redirecciono a la pagina del login
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// si el usuario no tiene permisos para acceder se le manda a la pagina de error.
if (!$acceso->puedePermiso(2)) {
    paginaError("Acceso no permitido");
    exit;
}

$conexion = new mysqli($bdservidor, $bdusuario, $bdcontrasena, $bd);

if ($conexion->connect_errno !== 0) {
    paginaError("Problemas con la conexión a la base de datos");
    exit;
}

$conexion->set_charset("utf8mb4");

// datos del formulario de filtrado
$datos = [
    "nick" => "",
    "provincia" => "",
    "borrado" => "todos",
    "orden" => "nick"
];

$where = "";

// recojo si se ha pulsado el boton de filtrar
$filtrar = isset($_POST["filtrar"]);

if ($filtrar) {

    $datos["nick"] = isset($_POST["nick"])?trim($_POST["nick"]):"";
    $datos["provincia"] = isset($_POST["provincia"])?trim($_POST["provincia"]):"";
    $datos["borrado"] = isset($_POST["borrado"])?$_POST["borrado"]:"todos";
    $datos["orden"] = isset($_POST["orden"])?$_POST["orden"]:"nick";

    // si se ha escrito un nick busco los que lo contengan
    if ($datos["nick"] !== "") {
        $nick = $conexion->escape_string($datos["nick"]);
        $where = " WHERE nick LIKE '%$nick%'";
    }

    // si se ha escrito una provincia la añado al where
    if ($datos["provincia"] !== "") {
        $provincia = $conexion->escape_string($datos["provincia"]);

        if ($where === "") {
            $where = " WHERE provincia LIKE '%$provincia%'";
        }
        else {
            $where .= " AND provincia LIKE '%$provincia%'";
        }
    }

    // filtro de borrado
    if ($datos["borrado"] === "si" || $datos["borrado"] === "no") {

        $valor = ($datos["borrado"] === "si")?1:0;

        if ($where === "") {
            $where = " WHERE borrado = $valor";
        }
        else {
            $where .= " AND borrado = $valor";
        }
    }

    // si el orden no es uno de los del combo ordeno por nick
    if ($datos["orden"] !== "nick" && $datos["orden"] !== "nombre" && $datos["orden"] !== "fecha_nacimiento" && $datos["orden"] !== "provincia") {
        $datos["orden"] = "nick";
    }
}

$consulta = "SELECT * FROM usuarios" . $where . " ORDER BY " . $datos["orden"];

$resultado = $conexion->query($consulta);

if (!$resultado) {
    paginaError("Error en la consulta");
    exit;
}

$usuarios = [];

while ($fila = $resultado->fetch_assoc()) {

    $fila["enlace"] = "<a href='verUsuario.php?id={$fila['cod_usuario']}'>" .
                            "<img src='/imagenes/24x24/ver.png' alt='ver'>" .
                        "</a>";

    if ($acceso->puedePermiso(3)) {

        $fila["enlace"] .= "<a href='modificarUsuario.php?id={$fila['cod_usuario']}'>" .
                                "<img src='/imagenes/24x24/modificar.png' alt='modificar'>" .
                            "</a>".
                            "<a href='borrarUsuario.php?id={$fila['cod_usuario']}'>" .
                                "<img src='/imagenes/24x24/borrar.png' alt='borrar'>" .
                            "</a>";
    }

    $usuarios[$fila["cod_usuario"]] = $fila;
}

$nuevo = "";

if ($acceso->puedePermiso(3)) {

    $nuevo = "<a href='nuevoUsuario.php'>" .
                "<img src='/imagenes/24x24/nuevo.png' alt='nuevo'> Añadir Usuario" .
            "</a>";

}

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 BD");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 BD", $barra);
cuerpo($datos, $usuarios, $nuevo);  //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera()
{

?>
    <!-- Esto va en el head -->
<?php

}

function cuerpo(array $datos, array $usuarios, string $nuevo)
{
?>
    <form action="index.php" method="post">
        <fieldset>
            <legend>Filtrado de usuarios</legend>

            <label for="nick">Nick:</label>
            <input type="text" id="nick" name="nick" value="<?php echo htmlspecialchars($datos["nick"]) ?>">
            <br>
            <label for="provincia">Provincia:</label>
            <input type="text" id="provincia" name="provincia" value="<?php echo htmlspecialchars($datos["provincia"]) ?>">
            <br>
            <label for="borrado">Borrado:</label>
            <select id="borrado" name="borrado">
                <option value="todos" <?php echo ($datos["borrado"] === "todos")?"selected":"" ?>>Todos</option>
                <option value="no" <?php echo ($datos["borrado"] === "no")?"selected":"" ?>>No</option>
                <option value="si" <?php echo ($datos["borrado"] === "si")?"selected":"" ?>>Si</option>
            </select>
            <br>
            <label for="orden">Ordenar por:</label>
            <select id="orden" name="orden">
                <option value="nick" <?php echo ($datos["orden"] === "nick")?"selected":"" ?>>Nick</option>
                <option value="nombre" <?php echo ($datos["orden"] === "nombre")?"selected":"" ?>>Nombre</option>
                <option value="fecha_nacimiento" <?php echo ($datos["orden"] === "fecha_nacimiento")?"selected":"" ?>>Fecha nacimiento</option>
                <option value="provincia" <?php echo ($datos["orden"] === "provincia")?"selected":"" ?>>Provincia</option>
            </select>
            <br>
            <input type="submit" name="filtrar" value="Filtrar">
        </fieldset>
    </form>

    <table>
        <thead>
            <tr>
                <th>Nick</th>
                <th>Nombre</th>
                <th>Fecha Nac.</th>
                <th>Provincia</th>
                <th>Borrado</th>
                <th>Foto</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php

            foreach ($usuarios as $cod => $usuario) {

            ?>
                <tr>
                    <td><?php echo htmlspecialchars($usuario["nick"]) ?></td>
                    <td><?php echo htmlspecialchars($usuario["nombre"]) ?></td>
                    <td><?php echo formatearFechaBD($usuario["fecha_nacimiento"]) ?></td>
                    <td><?php echo htmlspecialchars($usuario["provincia"]) ?></td>
                    <td><?php echo $usuario["borrado"] ? "Si" : "No" ?></td>
                    <td> <img src="/imagenes/fotos/<?php echo $usuario["foto"]?$usuario["foto"]:"nofoto.png" ?>" alt="Foto <?php echo $usuario["foto"]?"de ".htmlspecialchars($usuario["nick"]):"por defecto" ?>" width="60"> </td>
                    <td> <?php echo $usuario["enlace"] ?> </td>
                </tr>
            <?php

            }

            ?>
        </tbody>
    </table>

    <?php echo $nuevo ?>

<?php
}
