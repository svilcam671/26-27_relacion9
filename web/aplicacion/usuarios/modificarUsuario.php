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
        "TEXTO"=> "Modificar usuario",
        "ADICIONAL" => " >> "
    ],
];

// si no hay un usuario conectado redirecciono a la pagina del login
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// para modificar hace falta el permiso 2 y el 3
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
$_SESSION["paginaActual"] = "/aplicacion/usuarios/modificarUsuario.php?id=$id";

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

// codigo del usuario en la acl y roles para el combo
$codAcl = $acl->getCodUsuario($fila["nick"]);
$roles = $acl->dameRoles();

// arrays para errores y datos del formulario
$errores = [];
$datos = [
    "nick" => $fila["nick"],
    "nombre" => $fila["nombre"],
    "nif" => $fila["nif"],
    "direccion" => $fila["direccion"],
    "poblacion" => $fila["poblacion"],
    "provincia" => $fila["provincia"],
    "cp" => $fila["cp"],
    "fecha" => formatearFechaBD($fila["fecha_nacimiento"]),
    "rol" => $acl->getUsuarioRole($codAcl),
    "foto" => $fila["foto"]
];

// recojo si se ha pulsado el boton de modificar
$modificar = isset($_POST["modificar"]);

if ($modificar) {

    $datos["nombre"] = isset($_POST["nombre"])?trim($_POST["nombre"]):"";
    $datos["nif"] = isset($_POST["nif"])?trim($_POST["nif"]):"";
    $datos["direccion"] = isset($_POST["direccion"])?trim($_POST["direccion"]):"";
    $datos["poblacion"] = isset($_POST["poblacion"])?trim($_POST["poblacion"]):"";
    $datos["provincia"] = isset($_POST["provincia"])?trim($_POST["provincia"]):"";
    $datos["cp"] = isset($_POST["cp"])?trim($_POST["cp"]):"";
    $datos["fecha"] = isset($_POST["fecha"])?trim($_POST["fecha"]):"";
    $datos["rol"] = isset($_POST["rol"])?intval($_POST["rol"]):0;
    $contrasena = isset($_POST["contrasena"])?$_POST["contrasena"]:"";
    $contrasena2 = isset($_POST["contrasena2"])?$_POST["contrasena2"]:"";

    if (!validaCadena($datos["nombre"], 50, $datos["nombre"])) {
        $errores["nombre"] = "* El nombre tiene 50 caracteres como maximo";
    }

    if (!validaCadena($datos["nif"], 10, $datos["nif"])) {
        $errores["nif"] = "* El nif tiene 10 caracteres como maximo";
    }

    if (!validaCadena($datos["direccion"], 50, $datos["direccion"])) {
        $errores["direccion"] = "* La direccion tiene 50 caracteres como maximo";
    }

    if (!validaCadena($datos["poblacion"], 30, $datos["poblacion"])) {
        $errores["poblacion"] = "* La poblacion tiene 30 caracteres como maximo";
    }

    if (!validaCadena($datos["provincia"], 30, $datos["provincia"])) {
        $errores["provincia"] = "* La provincia tiene 30 caracteres como maximo";
    }

    // si no se pone codigo postal se queda el de por defecto
    if ($datos["cp"] === "") {
        $datos["cp"] = "00000";
    }

    if (!validaExpresion($datos["cp"], "/^[0-9]{5}$/", $datos["cp"])) {
        $errores["cp"] = "* El codigo postal tiene que tener 5 numeros";
    }

    if (!validaFecha($datos["fecha"], $datos["fecha"])) {
        $errores["fecha"] = "* La fecha tiene que ser dd/mm/aaaa";
    }

    if (!validaRango($datos["rol"], $roles, 2)) {
        $errores["rol"] = "* Rol no valido";
    }

    // la contraseña solo se cambia si se escribe algo
    if ($contrasena !== "" && $contrasena !== $contrasena2) {
        $errores["contrasena"] = "* Las contraseñas tienen que ser iguales";
    }

    // si no se sube foto se queda la que tenia
    $foto = $fila["foto"];
    $fotoNueva = false;

    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === 0) {

        // saco la extension del archivo
        $arrayNombreArchivo = explode(".", $_FILES["foto"]["name"]);
        $extension = mb_strtolower($arrayNombreArchivo[count($arrayNombreArchivo)-1]);

        if ($extension !== "jpg" && $extension !== "jpeg" && $extension !== "png") {
            $errores["foto"] = "* La foto tiene que ser jpg o png";
        }
        else {
            $foto = "";

            for ($i = 0; $i < 20; $i++) {

                $foto .= chr(rand(97, 122));
            }

            $foto .= ".".$extension;

            $fotoNueva = true;
        }
    }

    // si no hay errores modifico el usuario
    if (count($errores) === 0) {

        if ($fotoNueva) {
            move_uploaded_file($_FILES["foto"]["tmp_name"], RUTABASE . "/imagenes/fotos/" . $foto);
        }

        $partes = explode("/", $datos["fecha"]);
        $fecha = $partes[2]."-".$partes[1]."-".$partes[0];

        $nombre = $conexion->escape_string($datos["nombre"]);
        $nif = $conexion->escape_string($datos["nif"]);
        $direccion = $conexion->escape_string($datos["direccion"]);
        $poblacion = $conexion->escape_string($datos["poblacion"]);
        $provincia = $conexion->escape_string($datos["provincia"]);
        $cp = $conexion->escape_string($datos["cp"]);

        $sentencia = "UPDATE usuarios SET nombre = '$nombre', nif = '$nif', direccion = '$direccion', ".
                     "poblacion = '$poblacion', provincia = '$provincia', cp = '$cp', ".
                     "fecha_nacimiento = '$fecha', foto = '$foto' WHERE cod_usuario = $id";

        if (!$conexion->query($sentencia)) {
            $errores["general"] = "* Error al modificar el usuario";
        }
        else {

            $acl->setNombre($codAcl, $datos["nombre"]);
            $acl->setUsuarioRole($codAcl, $datos["rol"]);

            if ($contrasena !== "") {
                $acl->setContrasenia($codAcl, $contrasena);
            }

            header("Location: verUsuario.php?id=$id");
            exit;
        }
    }
}

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 modificarUsuario");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 modificarUsuario", $barra);
cuerpo($id, $datos, $errores, $roles); //llamo a la vista
finCuerpo();
// **********************************************************
//vista
function cabecera() {}
//vista
function cuerpo(int $id, array $datos, array $errores, array $roles)
{
?>

    <h2>MODIFICAR USUARIO</h2>

    <?php
    if (isset($errores["general"])) {
        echo '<span class="error">'.$errores["general"].'</span><br>';
    }
    ?>

    <form action="modificarUsuario.php?id=<?php echo $id ?>" method="post" enctype="multipart/form-data">
        <label for="nick">Nick:</label>
        <input id="nick" type="text" value="<?php echo htmlspecialchars($datos["nick"]) ?>" readonly>
        <br>
        <label for="nombre">Nombre:</label>
        <input id="nombre" name="nombre" type="text" value="<?php echo htmlspecialchars($datos["nombre"]) ?>">
        <?php
        if (isset($errores["nombre"])) {
            echo '<span class="error">'.$errores["nombre"].'</span>';
        }
        ?>
        <br>
        <label for="contrasena">Contraseña:</label>
        <input id="contrasena" name="contrasena" type="password"> (En blanco si no se quiere cambiar)
        <?php
        if (isset($errores["contrasena"])) {
            echo '<span class="error">'.$errores["contrasena"].'</span>';
        }
        ?>
        <br>
        <label for="contrasena2">Repetir contraseña:</label>
        <input id="contrasena2" name="contrasena2" type="password">
        <br>
        <label for="nif">NIF:</label>
        <input id="nif" name="nif" type="text" value="<?php echo htmlspecialchars($datos["nif"]) ?>">
        <?php
        if (isset($errores["nif"])) {
            echo '<span class="error">'.$errores["nif"].'</span>';
        }
        ?>
        <br>
        <label for="direccion">Direccion:</label>
        <input id="direccion" name="direccion" type="text" value="<?php echo htmlspecialchars($datos["direccion"]) ?>">
        <?php
        if (isset($errores["direccion"])) {
            echo '<span class="error">'.$errores["direccion"].'</span>';
        }
        ?>
        <br>
        <label for="poblacion">Poblacion:</label>
        <input id="poblacion" name="poblacion" type="text" value="<?php echo htmlspecialchars($datos["poblacion"]) ?>">
        <?php
        if (isset($errores["poblacion"])) {
            echo '<span class="error">'.$errores["poblacion"].'</span>';
        }
        ?>
        <br>
        <label for="provincia">Provincia:</label>
        <input id="provincia" name="provincia" type="text" value="<?php echo htmlspecialchars($datos["provincia"]) ?>">
        <?php
        if (isset($errores["provincia"])) {
            echo '<span class="error">'.$errores["provincia"].'</span>';
        }
        ?>
        <br>
        <label for="cp">Codigo postal:</label>
        <input id="cp" name="cp" type="text" value="<?php echo htmlspecialchars($datos["cp"]) ?>">
        <?php
        if (isset($errores["cp"])) {
            echo '<span class="error">'.$errores["cp"].'</span>';
        }
        ?>
        <br>
        <label for="fecha">Fecha nacimiento:</label>
        <input id="fecha" name="fecha" type="text" value="<?php echo htmlspecialchars($datos["fecha"]) ?>"> (dd/mm/aaaa)
        <?php
        if (isset($errores["fecha"])) {
            echo '<span class="error">'.$errores["fecha"].'</span>';
        }
        ?>
        <br>
        <label for="rol">Rol:</label>
        <select id="rol" name="rol">
            <?php
                foreach ($roles as $cod => $nombre) {

                    ?> <option value="<?php echo $cod ?>" <?php echo ($cod === $datos["rol"])?"selected":"" ?>><?php echo $nombre ?></option> <?php

                }
            ?>
        </select>
        <?php
        if (isset($errores["rol"])) {
            echo '<span class="error">'.$errores["rol"].'</span>';
        }
        ?>
        <br>
        <label>Foto:</label>
        <br>
        <img src="/imagenes/fotos/<?php echo $datos["foto"]?$datos["foto"]:"nofoto.png" ?>" alt="Foto actual" width="100">
        <br>
        <input id="foto" name="foto" type="file">
        <?php
        if (isset($errores["foto"])) {
            echo '<span class="error">'.$errores["foto"].'</span>';
        }
        ?>
        <br><br>
        <input type="submit" name="modificar" value="Modificar">
    </form>

    <br>
    <a href="verUsuario.php?id=<?php echo $id ?>"><img src="/imagenes/24x24/ver.png" alt="ver"> Ver Usuario</a>
    <a href="index.php">Volver a usuarios</a>

<?php
}
