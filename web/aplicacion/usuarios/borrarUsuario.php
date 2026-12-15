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
        "TEXTO"=> "Borrar usuario",
        "ADICIONAL" => " >> "
    ],
];

// si no hay un usuario conectado redirecciono a la pagina del login
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// para borrar hace falta el permiso 2 y el 3
if (!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3)) {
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

// guardo la direccion de la pagina visitada
$_SESSION["paginaActual"] = "/aplicacion/usuarios/borrarUsuario.php?id=$id";

// verifico que existe la persona
$sentencia = "select * from usuarios where cod_usuario = $id";

$consulta = $conexion->query($sentencia);

if (!$consulta) {
    paginaError("Se ha producido un error en base de datos");
    exit;
}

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

$error = "";

// recojo si se ha pulsado el boton de confirmar
$confirmar = isset($_POST["confirmar"]);

if ($confirmar) {

    $sentencia = "UPDATE usuarios SET borrado = 1 WHERE cod_usuario = $id";

    if (!$conexion->query($sentencia)) {
        $error = "* Error al borrar el usuario";
    }
    else {

        // lo borro tambien en la acl
        $acl->setBorrado($codAcl, true);

        header("Location: verUsuario.php?id=$id");
        exit;
    }
}

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 borrarUsuario");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 borrarUsuario", $barra);
cuerpo($fila, $error); //llamo a la vista
finCuerpo();
// **********************************************************
//vista
function cabecera() {}
//vista
function cuerpo(array $fila, string $error)
{
?>

    <h2>BORRAR USUARIO</h2>

    <?php
    if ($error !== "") {
        echo '<span class="error">'.$error.'</span><br>';
    }
    ?>

    <form action="borrarUsuario.php?id=<?php echo $fila["cod_usuario"] ?>" method="post">
        <label for="nick">Nick:</label>
        <input id="nick" type="text" value="<?php echo htmlspecialchars($fila["nick"]) ?>" readonly>
        <br>
        <label for="nombre">Nombre:</label>
        <input id="nombre" type="text" value="<?php echo htmlspecialchars($fila["nombre"]) ?>" readonly>
        <br>
        <label for="nif">NIF:</label>
        <input id="nif" type="text" value="<?php echo htmlspecialchars($fila["nif"]) ?>" readonly>
        <br>
        <label for="direccion">Direccion:</label>
        <input id="direccion" type="text" value="<?php echo htmlspecialchars($fila["direccion"]) ?>" readonly>
        <br>
        <label for="poblacion">Poblacion:</label>
        <input id="poblacion" type="text" value="<?php echo htmlspecialchars($fila["poblacion"]) ?>" readonly>
        <br>
        <label for="provincia">Provincia:</label>
        <input id="provincia" type="text" value="<?php echo htmlspecialchars($fila["provincia"]) ?>" readonly>
        <br>
        <label for="cp">Codigo postal:</label>
        <input id="cp" type="text" value="<?php echo htmlspecialchars($fila["cp"]) ?>" readonly>
        <br>
        <label for="fecha">Fecha nacimiento:</label>
        <input id="fecha" type="text" value="<?php echo formatearFechaBD($fila["fecha_nacimiento"]) ?>" readonly>
        <br>
        <label for="rol">Rol:</label>
        <input id="rol" type="text" value="<?php echo htmlspecialchars($fila["rol"]) ?>" readonly>
        <br>
        <label>Foto:</label>
        <br>
        <img src="/imagenes/fotos/<?php echo $fila["foto"]?$fila["foto"]:"nofoto.png" ?>" alt="Foto" width="100">
        <br><br>
        <?php
        if ($fila["borrado"]) {
            echo "<p>Este usuario ya esta borrado</p>";
        }
        else {
            echo "<p>¿Seguro que quieres borrar este usuario?</p>";
            echo '<input type="submit" name="confirmar" value="Confirmar borrado">';
        }
        ?>
    </form>

    <br>
    <a href="verUsuario.php?id=<?php echo $fila["cod_usuario"] ?>"><img src="/imagenes/24x24/ver.png" alt="ver"> Ver Usuario</a>
    <a href="index.php">Volver a usuarios</a>

<?php
}
