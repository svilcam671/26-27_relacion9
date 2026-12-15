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

$consulta = "SELECT * FROM usuarios";

$resultado = $conexion->query($consulta);

if (!$resultado) {
    paginaError("Error en la consulta");
    exit;
}

$datos["usuarios"] = [];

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


    $datos["usuarios"][$fila["cod_usuario"]] = $fila;
}

$datos["nuevo"] = "";

if ($acceso->puedePermiso(3)) {

    $datos["nuevo"] = "<a href='nuevoUsuario.php'>" .
                            "<img src='/imagenes/24x24/nuevo.png' alt='nuevo'> Añadir Usuario" .
                        "</a>";

}

//dibuja la plantilla de la vista
inicioCabecera("Relacion 9 BD");
cabecera();
finCabecera();
inicioCuerpo("Relacion 9 BD", $barra);
cuerpo($datos);  //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera()
{

?>
    <!-- Esto va en el head -->
<?php

}

//vista
function cuerpo(array $datos)
{
?>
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

            foreach ($datos["usuarios"] as $cod => $usuario) {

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

    <?php echo $datos["nuevo"]; ?>

<?php
}
