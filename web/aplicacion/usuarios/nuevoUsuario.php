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
        "TEXTO"=> "Nuevo usuario",
        "ADICIONAL" => " >> "
    ],
];

// guardo la direccion de la pagina visitada
$_SESSION["paginaActual"] = "/aplicacion/usuarios/nuevoUsuario.php";

// si no hay un usuario conectado redirecciono a la pagina del login
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// para crear hace falta el permiso 2 y el 3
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

// roles para el combo
$roles = $acl->dameRoles();

// arrays para errores y datos del formulario
$errores = [];
$datos = [
    "nick" => "",
    "nombre" => "",
    "nif" => "",
    "direccion" => "",
    "poblacion" => "",
    "provincia" => "",
    "cp" => "00000",
    "fecha" => "",
    "rol" => $acl->getCodRole("normales")
];

// recojo si se ha pulsado el boton de crear
$crear = isset($_POST["crear"]);

if ($crear) {

    $datos["nick"] = isset($_POST["nick"])?mb_strtolower(trim($_POST["nick"])):"";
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

    if ($datos["nick"] === "" || !validaCadena($datos["nick"], 50, $datos["nick"])) {
        $errores["nick"] = "* El nick es obligatorio y de 50 caracteres como maximo";
    }
    else if ($acl->existeUsuario($datos["nick"])) {
        $errores["nick"] = "* Ya existe un usuario con ese nick";
    }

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

    if ($contrasena === "" || $contrasena !== $contrasena2) {
        $errores["contrasena"] = "* La contraseña es obligatoria y tienen que ser iguales";
    }

    $foto = "";

    if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === 0) {

        // saco la extension del archivo
        $arrayNombreArchivo = explode(".", $_FILES["foto"]["name"]);
        $extension = mb_strtolower($arrayNombreArchivo[count($arrayNombreArchivo)-1]);

        if ($extension !== "jpg" && $extension !== "jpeg" && $extension !== "png") {
            $errores["foto"] = "* La foto tiene que ser jpg o png";
        }
        else {
            for ($i = 0; $i < 20; $i++) {
                $foto .= chr(rand(97, 122));
            }
            $foto .= "." . $extension;
        }
    }

    // si no hay errores guardo el usuario
    if (count($errores) === 0) {

        if ($foto !== "") {
            move_uploaded_file($_FILES["foto"]["tmp_name"],RUTABASE."/imagenes/fotos/".$foto);
        }

        $partes = explode("/", $datos["fecha"]);
        $fecha = $partes[2] . "-" . $partes[1] . "-" . $partes[0];

        $nick = $conexion->escape_string($datos["nick"]);
        $nombre = $conexion->escape_string($datos["nombre"]);
        $nif = $conexion->escape_string($datos["nif"]);
        $direccion = $conexion->escape_string($datos["direccion"]);
        $poblacion = $conexion->escape_string($datos["poblacion"]);
        $provincia = $conexion->escape_string($datos["provincia"]);
        $cp = $conexion->escape_string($datos["cp"]);

        $sentencia = "INSERT INTO usuarios (nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto) " .
                     "VALUES ('$nick', '$nombre', '$nif', '$direccion', '$poblacion', '$provincia', '$cp', '$fecha', 0, '$foto')";

        if (!$conexion->query($sentencia)) {
            $errores["general"] = "* Error al guardar el usuario";
        }
        else {

            $id = $conexion->insert_id;

            $acl->anadirUsuario($datos["nombre"], $datos["nick"], $contrasena, $datos["rol"]);

            header("Location: verUsuario.php?id=$id");
            exit;
        }
    }
}

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 nuevoUsuario");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 nuevoUsuario", $barra);
cuerpo($datos, $errores, $roles); //llamo a la vista
finCuerpo();
// **********************************************************
//vista
function cabecera() {}
//vista
function cuerpo(array $datos, array $errores, array $roles)
{
?>

    <h2>NUEVO USUARIO</h2>

    <?php
    if (isset($errores["general"])) {
        echo '<span class="error">'.$errores["general"].'</span><br>';
    }
    ?>

    <form action="nuevoUsuario.php" method="post" enctype="multipart/form-data">
        <label for="nick">Nick:</label>
        <input id="nick" name="nick" type="text" value="<?php echo htmlspecialchars($datos["nick"]) ?>">
        <?php
        if (isset($errores["nick"])) {
            echo '<span class="error">'.$errores["nick"].'</span>';
        }
        ?>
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
        <input id="contrasena" name="contrasena" type="password">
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
        <label for="foto">Foto:</label>
        <input id="foto" name="foto" type="file">
        <?php
        if (isset($errores["foto"])) {
            echo '<span class="error">'.$errores["foto"].'</span>';
        }
        ?>
        <br><br>
        <input type="submit" name="crear" value="Crear usuario">
    </form>

    <br>
    <a href="index.php">Volver a usuarios</a>

<?php
}
