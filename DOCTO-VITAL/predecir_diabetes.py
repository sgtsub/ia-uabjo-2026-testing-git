
import sys
import json
import os
import traceback

def responder(resultado):
    print(json.dumps(resultado, ensure_ascii=False), flush=True)

try:
    # Leer los datos enviados por PHP
    entrada = sys.stdin.read().strip()

    if not entrada:
        raise ValueError("PHP no envio los datos del paciente.")

    datos = json.loads(entrada)

    # Convertir valores numericos
    def obtener_numero(campo):
        valor = datos.get(campo)

        if valor is None or str(valor).strip() == "":
            return None

        return float(valor)

    glucosa = obtener_numero("Glucosa")
    imc = obtener_numero("IMC")

    # Comprobar mediciones necesarias
    faltantes = []

    if glucosa is None:
        faltantes.append("Glucosa")

    if imc is None:
        faltantes.append("IMC")

    # Si faltan datos, no es necesario cargar el modelo
    if faltantes:
        responder({
            "estado": "informacion_insuficiente",
            "clasificacion_modelo": None,
            "mensaje": "Faltan mediciones necesarias para realizar la evaluacion experimental.",
            "datos_faltantes": faltantes,
            "aviso": "Esta orientacion no es un diagnostico medico."
        })

        sys.exit(0)

    # Importar bibliotecas necesarias
    import pandas as pd
    import joblib

    # Ubicar el modelo
    carpeta = os.path.dirname(os.path.abspath(__file__))
    ruta_modelo = os.path.join(carpeta, "modelo_diabetes.joblib")

    if not os.path.exists(ruta_modelo):
        raise FileNotFoundError(
            "No se encontro modelo_diabetes.joblib en la carpeta del proyecto."
        )

    # Cargar modelo
    modelo = joblib.load(ruta_modelo)

    # Preparar datos del paciente
    paciente = pd.DataFrame([{
        "Edad": obtener_numero("Edad"),
        "Sexo": datos.get("Sexo"),
        "Embarazos": obtener_numero("Embarazos"),
        "Glucosa": glucosa,
        "Presion_Arterial": obtener_numero("Presion_Arterial"),
        "Grosor_Piel": obtener_numero("Grosor_Piel"),
        "Insulina": obtener_numero("Insulina"),
        "IMC": imc,
        "Antecedentes_Familiares": datos.get("Antecedentes_Familiares"),
        "Actividad_Fisica": datos.get("Actividad_Fisica")
    }])

    # Obtener clasificacion experimental
    prediccion = modelo.predict(paciente)[0]

    responder({
        "estado": "prediccion_experimental",
        "clasificacion_modelo": str(prediccion),
        "mensaje": "El modelo genero una clasificacion experimental.",
        "datos_faltantes": [],
        "aviso": "Esta orientacion no es un diagnostico medico."
    })

except Exception as error:

    responder({
        "estado": "error",
        "clasificacion_modelo": None,
        "mensaje": str(error),
        "datos_faltantes": []
    })
