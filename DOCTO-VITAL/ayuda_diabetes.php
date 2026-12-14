
<?php
session_start();

require_once __DIR__ . "/proteger.php";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ayuda y riesgos de la diabetes - Docto-vital</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f2f6f8;
            margin: 0;
            color: #333;
        }

        .menu {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100vh;
            overflow-y: auto;
            background: #102a43;
            color: white;
            z-index: 1000;
        }

        header {
            background: #1f6f8b;
            color: white;
            padding: 25px;
            text-align: center;
            margin-left: 260px;
        }

        header h2 {
            color: white;
        }

        .contenedor {
            max-width: 1000px;
            margin: 25px 25px 25px 285px;
            padding: 20px;
        }

        .seccion {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 7px #00000015;
        }

        h2 {
            color: #1f6f8b;
        }

        h3 {
            color: #24566a;
        }

        p, li {
            line-height: 1.7;
        }

        a {
            color: #0879a5;
        }

        button {
            background: #1f6f8b;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 6px;
            cursor: pointer;
            margin: 5px;
            font-size: 15px;
        }

        button:hover {
            background: #15546b;
        }

        #mensaje {
            margin-top: 15px;
            font-weight: bold;
        }

        .aviso {
            background: #fff4d6;
            padding: 15px;
            border-left: 5px solid #e5a000;
            border-radius: 5px;
        }

        .volver {
            display: inline-block;
            background: #1f6f8b;
            color: white;
            padding: 12px 18px;
            text-decoration: none;
            border-radius: 6px;
        }

        .volver:hover {
            background: #15546b;
        }

        footer {
            text-align: center;
            padding: 20px;
            color: #666;
            margin-left: 260px;
        }

        @media(max-width:850px) {

            .menu {
                position: relative;
                width: 100%;
                height: auto;
            }

            header {
                margin-left: 0;
            }

            .contenedor {
                margin: 20px auto;
                padding: 15px;
            }

            footer {
                margin-left: 0;
            }
        }

        @media(max-width:500px) {

            header {
                padding: 15px;
            }

            .seccion {
                padding: 15px;
            }

            button {
                width: 100%;
                margin: 5px 0;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/menu.php"; ?>

<header>
    <h1>Docto-vital</h1>
    <h2>Ayuda y riesgos de la diabetes</h2>
    <p>Información educativa para conocer, prevenir y atender la diabetes.</p>
</header>

<div class="contenedor">

    <section class="seccion">
        <h2>1. Encuentra servicios médicos cercanos</h2>

        <p>
            Puedes utilizar tu ubicación para buscar médicos,
            hospitales y centros de salud cercanos.
        </p>

        <button onclick="buscarLugar('médicos')">
            Buscar médicos cercanos
        </button>

        <button onclick="buscarLugar('hospitales')">
            Buscar hospitales
        </button>

        <button onclick="buscarLugar('centros de salud')">
            Buscar centros de salud
        </button>

        <p id="mensaje">
            Presiona un botón y permite el acceso a tu ubicación.
        </p>
    </section>

    <section class="seccion">
        <h2>2. ¿Qué es la diabetes?</h2>

        <p>
            La diabetes es una enfermedad crónica que ocurre cuando
            el organismo no produce suficiente insulina o no utiliza
            adecuadamente la insulina que produce. Esto provoca que
            aumente la glucosa (azúcar) en la sangre.
        </p>

        <h3>Tipos principales de diabetes</h3>

        <ul>
            <li>
                <strong>Diabetes tipo 1:</strong>
                el organismo produce muy poca o ninguna insulina.
            </li>

            <li>
                <strong>Diabetes tipo 2:</strong>
                el organismo no utiliza correctamente la insulina.
            </li>

            <li>
                <strong>Diabetes gestacional:</strong>
                aparece durante el embarazo.
            </li>
        </ul>
    </section>

    <section class="seccion">
        <h2>3. Síntomas de la diabetes</h2>

        <p>Algunos síntomas que pueden presentarse son:</p>

        <ul>
            <li>Mucha sed.</li>
            <li>Necesidad frecuente de orinar.</li>
            <li>Hambre constante.</li>
            <li>Pérdida de peso sin explicación.</li>
            <li>Cansancio frecuente.</li>
            <li>Visión borrosa.</li>
            <li>Heridas que tardan en sanar.</li>
        </ul>

        <p>
            Algunas personas pueden tener diabetes tipo 2 sin presentar
            síntomas evidentes.
        </p>
    </section>

    <section class="seccion">
        <h2>4. Factores de riesgo</h2>

        <p>
            Algunos factores que pueden aumentar el riesgo de desarrollar
            diabetes tipo 2 son:
        </p>

        <ul>
            <li>Antecedentes familiares de diabetes.</li>
            <li>Sobrepeso u obesidad.</li>
            <li>Poca actividad física.</li>
            <li>Alimentación poco saludable.</li>
            <li>Edad avanzada.</li>
            <li>Antecedentes de diabetes gestacional.</li>
        </ul>

        <p>
            Tener uno o varios factores de riesgo no significa que una
            persona necesariamente tenga diabetes.
        </p>
    </section>

    <section class="seccion">
        <h2>5. ¿Cómo se diagnostica la diabetes?</h2>

        <p>
            El diagnóstico debe realizarlo un profesional de la salud
            mediante una evaluación y pruebas de laboratorio.
        </p>

        <h3>Pruebas utilizadas</h3>

        <ul>
            <li>
                <strong>Glucosa en ayunas:</strong>
                mide el nivel de azúcar en la sangre después de no
                consumir alimentos durante al menos ocho horas.
            </li>

            <li>
                <strong>Hemoglobina A1c:</strong>
                permite conocer el promedio aproximado de glucosa
                en la sangre durante los últimos tres meses.
            </li>

            <li>
                <strong>Prueba de tolerancia a la glucosa:</strong>
                mide cómo responde el organismo después de consumir
                una bebida con glucosa.
            </li>
        </ul>

        <p>
            En adultos no embarazados, algunos valores utilizados como
            criterios de diabetes son:
        </p>

        <ul>
            <li>Glucosa en ayunas: 126 mg/dL o más.</li>
            <li>Hemoglobina A1c: 6.5 % o más.</li>
            <li>
                Glucosa a las dos horas de una prueba de tolerancia:
                200 mg/dL o más.
            </li>
        </ul>

        <p>
            Estos resultados deben ser interpretados por un profesional.
            Generalmente se necesita confirmar el resultado mediante
            otra prueba, salvo determinadas situaciones clínicas.
        </p>
    </section>

    <section class="seccion">
        <h2>6. Riesgos y complicaciones</h2>

        <p>
            Cuando la diabetes no se controla adecuadamente durante
            mucho tiempo, puede ocasionar diferentes complicaciones:
        </p>

        <ul>
            <li>
                <strong>Problemas del corazón:</strong>
                aumenta el riesgo de enfermedades cardiovasculares.
            </li>

            <li>
                <strong>Daño en los riñones:</strong>
                puede afectar su capacidad para filtrar la sangre.
            </li>

            <li>
                <strong>Problemas de visión:</strong>
                puede dañar los vasos sanguíneos de los ojos.
            </li>

            <li>
                <strong>Daño en los nervios:</strong>
                puede causar hormigueo, dolor o pérdida de sensibilidad.
            </li>

            <li>
                <strong>Problemas en los pies:</strong>
                pueden aparecer heridas que tardan en sanar.
            </li>
        </ul>
    </section>

    <section class="seccion">
        <h2>7. ¿Cómo prevenir o controlar la diabetes?</h2>

        <ul>
            <li>Mantener una alimentación equilibrada.</li>
            <li>Realizar actividad física regularmente.</li>
            <li>Mantener un peso saludable.</li>
            <li>Evitar el consumo de tabaco.</li>
            <li>Realizar revisiones médicas periódicas.</li>
            <li>Seguir las indicaciones del personal médico.</li>
        </ul>
    </section>

    <section class="seccion">
        <h2>8. Fuentes oficiales de información</h2>

        <p>
            La información de esta sección se basa en instituciones
            de salud reconocidas. Puedes consultar sus publicaciones:
        </p>

        <ul>
            <li>
                <a href="https://www.who.int/es/news-room/fact-sheets/detail/diabetes"
                   target="_blank" rel="noopener">
                    Organización Mundial de la Salud (OMS) - Diabetes
                </a>
            </li>

            <li>
                <a href="https://www.cdc.gov/diabetes/diabetes-testing/index.html"
                   target="_blank" rel="noopener">
                    Centros para el Control y la Prevención de Enfermedades
                    (CDC) - Pruebas para detectar diabetes
                </a>
            </li>

            <li>
                <a href="https://www.niddk.nih.gov/health-information/diabetes/overview/tests-diagnosis"
                   target="_blank" rel="noopener">
                    Instituto Nacional de Diabetes y Enfermedades Digestivas
                    y Renales (NIDDK) - Diagnóstico
                </a>
            </li>

            <li>
                <a href="https://www.gob.mx/salud"
                   target="_blank" rel="noopener">
                    Secretaría de Salud de México
                </a>
            </li>

            <li>
                <a href="https://www.cedulaprofesional.sep.gob.mx/"
                   target="_blank" rel="noopener">
                    Registro Nacional de Profesionistas - SEP
                </a>
            </li>
        </ul>

        <p>
            El registro de la SEP permite consultar información sobre
            cédulas profesionales. La búsqueda de servicios médicos
            en el mapa no confirma por sí sola las credenciales de
            cada profesional.
        </p>
    </section>

    <section class="seccion aviso">
        <h2>Importante</h2>

        <p>
            Docto-vital es una herramienta de apoyo educativo.
            La información y los resultados experimentales del sistema
            no sustituyen una consulta médica, un análisis de laboratorio
            ni un diagnóstico realizado por un profesional de la salud.
        </p>

        <p>
            Si presentas síntomas o tienes dudas sobre tu salud,
            acude a un servicio médico.
        </p>
    </section>

    <a class="volver" href="bienvenida.php">
        Volver al panel principal
    </a>

</div>

<footer>
    <p>Docto-vital | Información y orientación sobre diabetes</p>
</footer>

<script>
function buscarLugar(tipo) {

    const mensaje = document.getElementById("mensaje");

    if (!navigator.geolocation) {

        mensaje.textContent =
            "Tu navegador no permite utilizar la ubicación.";

        return;
    }

    mensaje.textContent = "Obteniendo tu ubicación...";

    navigator.geolocation.getCurrentPosition(

        function(posicion) {

            const latitud = posicion.coords.latitude;
            const longitud = posicion.coords.longitude;

            const busqueda = encodeURIComponent(
                tipo + " cerca de mí"
            );

            const url =
                "https://www.google.com/maps/search/" +
                busqueda + "/@" +
                latitud + "," + longitud + ",14z";

            mensaje.textContent =
                "Ubicación encontrada. Abriendo el mapa...";

            window.open(url, "_blank");
        },

        function(error) {

            if (error.code === 1) {

                mensaje.textContent =
                    "No permitiste el acceso a tu ubicación. " +
                    "Activa el permiso de ubicación en tu navegador.";

            } else {

                mensaje.textContent =
                    "No se pudo obtener tu ubicación. " +
                    "Verifica que el GPS esté activado.";
            }
        }
    );
}
</script>

</body>
</html>
