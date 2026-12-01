<?php

namespace App\Services;

use App\Models\OrdenReparacion;
use Illuminate\Support\Str;

/**
* Servicio que genera códigos únicos para las órdenes de reparación.
*
* Formato: OR-XXXXXX donde X es alfanumérico. Ejemplo: OR-A4F9B2
*
* El código debe ser único, por tanto , en caso de generar un código que ya existe, se reintenta con uno nuevo.
*/

class CodigoOrdenService
{
    /**
    * Contante con la longitud de la parte aleatoria del código
    */
    private const LONGITUD_CODIGO = 6;

    /**
    * Constante con el número máximo de reintentos si el código generado ya existe.
    */
    private const MAX_REINTENTOS = 5;

    /**
    * Genera un código único para cada orden de reparación.
    *
    * Flujo:
    *  1. Genera un código aleatorio 'OR-XXXXXX'.
    *  2. Comprueba si ya existe en la base de datos.
    *  3. Si existe, genera otro y reintenta hasta MAX_REINTENTOS.
    *  4. Si tras MAX_REINTENTOS no se ha encontrado uno libre, lanza una excepción.
    *
    * @return string  Código único con formato 'OR-XXXXXX'.
    * @throws \RuntimeException  Si no se encuentra un código libre.
    */

    public function generar(): string
    {
        for ($intento = 0; $intento < self::MAX_REINTENTOS; $intento++) {
            $codigo = $this->generarCodigoAleatorio();

            // Comprueba si el código ya existe en la base de datos.
            $yaExiste = OrdenReparacion::where('codigo', $codigo)->exists();

            if (! $yaExiste) {
                return $codigo;
            }
        }

        // Si llega aquí, no se ha encontrado un código libre tras varios intentos.
        throw new \RuntimeException(
            'No se pudo generar un código único de orden de reparación tras ' . self::MAX_REINTENTOS . ' intentos.'
        );
    }

    /**
    * Genera un código aleatorio con el formato 'OR-XXXXXX'.
    */

    private function generarCodigoAleatorio(): string
    {
        return 'OR-' . strtoupper(Str::random(self::LONGITUD_CODIGO));
    }
}