# DOCTO-VITAL

Sistema de gestión médica desarrollado con PHP, MySQL e inteligencia artificial.

## Descripción

DOCTO-VITAL permite gestionar expedientes clínicos, consultas médicas, seguimiento clínico, estudios de laboratorio y medicamentos. Integra un asistente de inteligencia artificial mediante Ollama y un modelo experimental de aprendizaje automático para analizar información relacionada con la diabetes.

El sistema está diseñado como una herramienta de apoyo. Sus resultados no sustituyen el diagnóstico ni la valoración de un profesional de la salud.

## Tecnologías

- PHP
- MySQL
- HTML, CSS y JavaScript
- Python
- Ollama
- Joblib
- XAMPP

## Instalación

1. Instalar XAMPP.
2. Copiar la carpeta DOCTO-VITAL dentro de htdocs.
3. Crear la base de datos pacientes_diabetes.
4. Configurar la estructura de las tablas necesarias en MySQL.
5. Copiar conexion.example.php y renombrar la copia como conexion.php.
6. Configurar los datos locales de conexión a MySQL.
7. Instalar Ollama y descargar el modelo de inteligencia artificial requerido.
8. Abrir el proyecto desde el navegador mediante localhost.

Nota: Este repositorio no incluye un respaldo SQL de la base de datos.

## Equipo

DOCTO-VITAL

Integrantes:

- Ángel Yael Domínguez Rodríguez: desarrollo PHP, conexión MySQL, módulos médicos e integración del asistente con Ollama.
- Monserrat Ramos Ramírez: apoyo en diseño de interfaz, pruebas del sistema, documentación y validación de funcionalidades.

## Consideraciones

- No utilizar información médica real en pruebas o demostraciones públicas.
- El modelo de diabetes tiene carácter experimental.
- Las predicciones no representan diagnósticos médicos.
- Cada instalación debe configurar sus propias credenciales de conexión.
