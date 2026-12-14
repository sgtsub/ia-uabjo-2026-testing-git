
<?php
// Menú principal de Docto-vital

$pagina_actual = basename($_SERVER["PHP_SELF"]);

function enlaceActivo($archivo, $pagina_actual) {
    return $archivo === $pagina_actual ? "activo" : "";
}
?>

<aside class="menu">

    <div class="logo">
        ✚ DOCTO<span>-VITAL</span>
    </div>

    <a href="bienvenida.php" style="
        display: block !important;
        width: 100%;
        margin: 15px 0 20px;
        padding: 14px 8px;
        background: #dff5f1 !important;
        color: #087f70 !important;
        border-radius: 8px;
        text-align: center;
        font-weight: bold;
        text-decoration: none;
        font-size: 13px;
    ">
        ← VOLVER AL PANEL MÉDICO
    </a>

    <h4>Principal</h4>

    <a href="bienvenida.php"
       class="<?php echo enlaceActivo('bienvenida.php', $pagina_actual); ?>">
        <span>▣</span> Panel médico
    </a>

    <h4>Atención médica</h4>

    <a href="registro_paciente.php"
       class="<?php echo enlaceActivo('registro_paciente.php', $pagina_actual); ?>">
        <span>＋</span> Registrar paciente
    </a>

    <a href="pacientes.php"
       class="<?php echo enlaceActivo('pacientes.php', $pagina_actual); ?>">
        <span>♙</span> Expedientes clínicos
    </a>

    <a href="consultas_medicas.php"
       class="<?php echo enlaceActivo('consultas_medicas.php', $pagina_actual); ?>">
        <span>▣</span> Consultas médicas
    </a>

    <a href="historial_consultas.php"
       class="<?php echo enlaceActivo('historial_consultas.php', $pagina_actual); ?>">
        <span>▤</span> Historial de consultas
    </a>

    <a href="seguimiento_clinico.php"
       class="<?php echo enlaceActivo('seguimiento_clinico.php', $pagina_actual); ?>">
        <span>♥</span> Seguimiento clínico
    </a>

    <a href="estudios_laboratorio.php"
       class="<?php echo enlaceActivo('estudios_laboratorio.php', $pagina_actual); ?>">
        <span>♧</span> Estudios de laboratorio
    </a>

    <a href="medicamentos.php"
       class="<?php echo enlaceActivo('medicamentos.php', $pagina_actual); ?>">
        <span>♡</span> Medicamentos y tratamientos
    </a>

    <a href="alertas_medicamentos.php"
       class="<?php echo enlaceActivo('alertas_medicamentos.php', $pagina_actual); ?>">
        <span>⚑</span> Alertas de medicamentos
    </a>

    <h4>Herramientas médicas</h4>

    <a href="ayuda_diabetes.php"
       class="<?php echo enlaceActivo('ayuda_diabetes.php', $pagina_actual); ?>">
        <span>✚</span> Biblioteca médica
    </a>

    <h4>Administración</h4>

    <a href="registro_doctor.php"
       class="<?php echo enlaceActivo('registro_doctor.php', $pagina_actual); ?>">
        <span>＋</span> Registrar doctor
    </a>

    <a href="cerrar_sesion.php" class="salir">
        Cerrar sesión
    </a>

</aside>

<?php
// Mostrar el asistente flotante en las páginas que utilizan este menú.
require_once __DIR__ . "/asistente_flotante.php";
?>

