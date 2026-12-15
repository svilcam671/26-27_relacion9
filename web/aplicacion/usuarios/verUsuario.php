<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../config/acceso_bd.php");
//controlador

$barra=[
    [
        "TEXTO"=> "Inicio",
        "ENLACE"=> "/index.php",
        "ADICIONAL" => " >> "
        ],
        [
        "TEXTO" => "Index R9",
        "ENLACE" => "/aplicacion/usuarios/index.php",
        "ADICIONAL" => " >> "
        ],
        [
        "TEXTO"=> "Ver persona",
        "ADICIONAL" => " >> "
    ],
];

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

$id = intval($_GET["id"] ?? 0);

if ($id <= 0) {
    paginaError("No se ha indicado el usuario");
    exit;
}

// verifico que existe la persona
$sentencia="select * from usuarios where cod_usuario = $id";

$consulta = $conexion->query($sentencia);

if (!$consulta) {
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// guardo la direccion de la pagina visitada
$_SESSION["paginaActual"] = "/aplicacion/usuarios/verUsuario.php?id=$id";

// obtener la fila
$fila = $consulta->fetch_assoc();
if (!$fila) {
    paginaError("No existe el usuario");
    exit;
}

// saco el rol de la acl con el nick
$codAcl = $acl->getCodUsuario($fila["nick"]);
$codRole = $acl->getUsuarioRole($codAcl);
$roles = $acl->dameRoles();

$fila["rol"] = $roles[$codRole];

$permiso3 = $acceso->puedePermiso(3);

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 verUsuario");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 verUsuario", $barra);
cuerpo($fila, $permiso3); //llamo a la vista
finCuerpo();
// **********************************************************
//vista
function cabecera() {}
//vista
function cuerpo(array $fila, bool $permiso3)
{
?>

    <h2>DATOS DE USUARIO</h2>

    <form>
        <label for="nick">Nick:</label>
        <input id="nick" name="nick" type="text" value="<?= htmlspecialchars($fila["nick"]) ?>" readonly>
        <br>
        <label for="nombre">Nombre:</label>
        <input id="nombre" name="nombre" type="text" value="<?= htmlspecialchars($fila["nombre"]) ?>" readonly>
        <br>
        <label for="nif">NIF:</label>
        <input id="nif" name="nif" type="text" value="<?= htmlspecialchars($fila["nif"]) ?>" readonly>
        <br>
        <label for="direccion">Direccion:</label>
        <input id="direccion" name="direccion" type="text" value="<?= htmlspecialchars($fila["direccion"]) ?>" readonly>
        <br>
        <label for="poblacion">Poblacion:</label>
        <input id="poblacion" name="poblacion" type="text" value="<?= htmlspecialchars($fila["poblacion"]) ?>" readonly>
        <br>
        <label for="provincia">Provincia:</label>
        <input id="provincia" name="provincia" type="text" value="<?= htmlspecialchars($fila["provincia"]) ?>" readonly>
        <br>
        <label for="cp">Código postal:</label>
        <input id="cp" name="cp" type="text" value="<?= htmlspecialchars($fila["cp"]) ?>" readonly>
        <br>
        <label for="fecha">Fecha nacimiento:</label>
        <input id="fecha" name="fecha" type="text" value="<?= formatearFechaBD($fila["fecha_nacimiento"]) ?>" readonly>
        <br>
        <label for="rol">Rol:</label>
        <input id="rol" name="rol" type="text" value="<?= htmlspecialchars($fila["rol"]) ?>" readonly>
        <br>
        <label for="borrado">Borrado:</label>
        <input id="borrado" name="borrado" type="text" value="<?= $fila["borrado"] ? "Si" : "No" ?>" readonly>
        <br>
        <label>Foto:</label>
        <br>
        <img src="/imagenes/fotos/<?php echo $fila["foto"]?$fila["foto"]:"nofoto.png" ?>" alt="Foto <?php echo $fila["foto"]?"de ".htmlspecialchars($fila["nick"]):"por defecto" ?>" width="100">
    </form>

    <br>

    <?php
    // si tiene permiso 3 muestro modificar y borrar
    if ($permiso3) {
    ?>
        <a href="modificarUsuario.php?id=<?= $fila["cod_usuario"] ?>"><img src="/imagenes/24x24/modificar.png" alt="modificar"> Modificar Usuario</a>
        <a href="borrarUsuario.php?id=<?= $fila["cod_usuario"] ?>"><img src="/imagenes/24x24/borrar.png" alt="borrar"> Borrar Usuario</a>
    <?php
    }
    ?>
    <a href="index.php">Volver a usuarios</a>

<?php
}
