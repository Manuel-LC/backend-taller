<?php

namespace App\Services;

use App\Models\Cita;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;

/**
* Servicio que calcula la disponibilidad de citas del taller.
*
* Este servicio encapsula toda la lógica de cálculo de slots libres.
* Es la pieza más delicada del proyecto porque de ella depende que no
* se solapen citas y que el cliente solo pueda reservar horas válidas.
*
* Responsabilidades:
*  - Generar todos los slots de un día según el horario del
*    taller y la duración del slot.
*  - Filtrar los slots pasados (anteriores a ahora).
*  - Filtrar los slots que no cumplen la antelación mínima.
*  - Filtrar los slots que ya están ocupados por otra cita no cancelada.
*/

class DisponibilidadService
{
    /**
    * Devuelve los slots disponibles para una fecha concreta.
    *
    * Flujo:
    *  1. Genera todos los slots del día (9:00, 9:30, ...).
    *  2. Si la fecha es hoy, descarta los slots pasados.
    *  3. Descarta los slots que no cumplen la antelación mínima.
    *  4. Consulta qué slots están ya ocupados en la bbdd.
    *  5. Devuelve solo los libres.
    *
    * @param  string  $fecha  Fecha en formato 'Y-m-d'.
    * @return array          Array de strings con las horas libres en formato 'H:i' (ej. '09:00', '09:30', ...).
    */

    public function obtenerSlotsDisponibles(string $fecha): array
    {

        // Comprueba si el día es laborable antes de nada.
        // Si es fin de semana, no hay slots disponibles.
        $carbon = Carbon::parse($fecha);
        $diaSemana = (int) $carbon->format('N'); // 1=Lun, ..., 7=Dom
        if (! in_array($diaSemana, $this->obtenerDiasLaborables())) {
            return [];
        }

        // Paso 1: generar todos los slots del día.
        $slotsTeoricos = $this->generarSlotsDelDia($fecha);

        // Paso 2 y 3: filtrar por antelación y por fecha pasada.
        $slotsCandidatos = $this->filtrarSlotsValidos($slotsTeoricos);

        // Paso 4: consultar qué slots están ocupados en bbdd.
        $slotsOcupados = $this->obtenerSlotsOcupados($fecha);

        // Paso 5: devolver los candidatos que no están ocupados.
        $slotsLibres = array_values(array_diff($slotsCandidatos, $slotsOcupados));

        return $slotsLibres;
    }

    /**
    * Comprueba si un slot concreto está disponible para reservar.
    *
    * Se usa al crear una cita para revalidar que el slot sigue libre.
    * Si entre el momento en que el cliente vio el slot libre y el momento en que envía el
    * POST /citas otro cliente se lo ha cogido, este método devuelve
    * false y el controlador devuelve error.
    *
    * @param  string  $fechaHora  Fecha y hora en formato 'Y-m-d H:i'.
    * @return bool                true si el slot está libre, false si no.
    */

    public function esSlotDisponible(string $fechaHora): bool
    {
        $carbon = Carbon::parse($fechaHora);

        // Validación 1: la fecha debe ser hoy en adelante.
        if ($carbon->isPast()) {
            return false;
        }

        // Validación 2: el día debe ser laborable.
        $diaSemana = (int) $carbon->format('N'); // 1=Lun, ..., 7=Dom
        if (! in_array($diaSemana, $this->obtenerDiasLaborables())) {
            return false;
        }

        // Validación 3: la hora debe estar dentro del horario del taller.
        if (! $this->esHoraLaborable($carbon)) {
            return false;
        }

        // Validación 4: la hora debe ser un slot válido (múltiplo de la duración del slot desde la apertura).
        if (! $this->esInicioDeSlot($carbon)) {
            return false;
        }

        // Validación 5: debe cumplir la antelación mínima.
        if ($carbon->lt(Carbon::now()->addMinutes($this->obtenerAntelacionMinima()))) {
            return false;
        }

        // Validación 6: no debe haber ya una cita no cancelada en esa fecha y hora exacta.
        $yaOcupado = Cita::where('fecha_hora', $carbon)
            ->whereNotIn('estado', ['CANCELADA'])
            ->exists();

        return ! $yaOcupado;
    }

    /**
    * Genera todos los slots de un día según el horario del taller y la duración del slot.
    *
    * Devuelve un array de objetos, uno por cada slot. Por
    * ejemplo, para un horario de 9:00-13:30 y 16:00-19:30 con slot de 30 minutos,
    * devuelve 20 slots: 10 por la mañana y 10 por la tarde.
    *
    * @param  string  $fecha  Fecha en formato 'Y-m-d'.
    * @return array          Array de objetos, uno por slot.
    */

    private function generarSlotsDelDia(string $fecha): array
    {
        $slots = [];
        $duracion = $this->obtenerDuracionSlot();
        $horario = $this->obtenerHorario();

        // Para cada turno (mañana y tarde), generamos los slots.
        foreach (['manana', 'tarde'] as $turno) {
            $inicio = Carbon::parse("{$fecha} {$horario[$turno]['inicio']}");
            $fin    = Carbon::parse("{$fecha} {$horario[$turno]['fin']}");

            // Mientras el inicio del slot no llegue al fin del turno,
            // generamos un slot y avanzamos la duración del slot.
            while ($inicio->copy()->addMinutes($duracion)->lte($fin)) {
                $slots[] = $inicio->copy();
                $inicio->addMinutes($duracion);
            }
        }

        return $slots;
    }

    /**
    * Filtra los slots que ya han pasado o no cumplen la antelación mínima.
    *
    * Solo se aplica a slots de hoy. Para fechas futuras, todos los slots pasan el filtro.
    *
    * @param  array  $slots  Array de objetos.
    * @return array         Array de strings 'H:i' con los slots válidos.
    */

    private function filtrarSlotsValidos(array $slots): array
    {
        $ahora = Carbon::now();
        $antelacion = $this->obtenerAntelacionMinima();
        $limiteInferior = $ahora->copy()->addMinutes($antelacion);

        $validos = [];

        foreach ($slots as $slot) {
            // El slot debe ser posterior al límite inferior (ahora + antelación).
            if ($slot->gte($limiteInferior)) {
                $validos[] = $slot->format('H:i');
            }
        }

        return $validos;
    }

    /**
    * Consulta en la bbdd qué slots del día están ocupados.
    *
    * Busca todas las citas del día que no estén canceladas. Como cada
    * cita ocupa un slot completo, con saber qué fecha_hora están ya
    * ocupadas es suficiente.
    *
    * @param  string  $fecha  Fecha en formato 'Y-m-d'.
    * @return array           Array de strings 'H:i' con los slots ocupados.
    */

    private function obtenerSlotsOcupados(string $fecha): array
    {
        // Si un cliente pide una cita pendiente, otro cliente no puede reservar la misma
        // franja hasta que se resuelva (confirmada o cancelada).
        $citas = Cita::whereDate('fecha_hora', $fecha)
            ->whereNotIn('estado', ['CANCELADA'])
            ->get();

        // Extraemos solo la hora 'H:i' de cada cita.
        return $citas->map(function ($cita) {
            return $cita->fecha_hora->format('H:i');
        })->toArray();
    }

    /**
    * Comprueba si una hora concreta cae dentro de algún turno del taller.
    *
    * @param  Carbon  $carbon  Fecha y hora a comprobar.
    * @return bool             true si está dentro del horario.
    */

    private function esHoraLaborable(Carbon $carbon): bool
    {
        $hora = $carbon->format('H:i');
        $horario = $this->obtenerHorario();

        // Mañana: entre inicio y fin.
        $enManana = $hora >= $horario['manana']['inicio']
                 && $hora <  $horario['manana']['fin'];

        // Tarde: entre inicio y fin.
        $enTarde = $hora >= $horario['tarde']['inicio']
                && $hora <  $horario['tarde']['fin'];

        return $enManana || $enTarde;
    }

    /**
    * Comprueba si una hora es el inicio de un slot válido.
    *
    * Por ejemplo, con slot de 30 minutos y apertura a las 9:00:
    * Son inicios válidos: 9:00, 9:30, 10:00, 10:30, ... 
    * Son inválidos: 9:15, 9:45, 10:05, ...
    *
    * @param  Carbon  $carbon  Fecha y hora a comprobar.
    * @return bool             true si es un inicio de slot válido.
    */

    private function esInicioDeSlot(Carbon $carbon): bool
    {
        $slotsTeoricos = $this->generarSlotsDelDia($carbon->format('Y-m-d'));
        $horaBuscada = $carbon->format('H:i');

        foreach ($slotsTeoricos as $slot) {
            if ($slot->format('H:i') === $horaBuscada) {
                return true;
            }
        }

        return false;
    }

    /**
    * Helpers de acceso a la configuración.
    * Centralizan la lectura de config/taller.php para no repetir Config::get(...) en cada método 
    * y para poder cambiar la fuente de configuración en el futuro sin tocar toda la clase.
    */

    private function obtenerHorario(): array
    {
        return Config::get('taller.horario');
    }

    private function obtenerDiasLaborables(): array
    {
        return Config::get('taller.dias_laborables');
    }

    private function obtenerDuracionSlot(): int
    {
        return Config::get('taller.duracion_slot');
    }

    private function obtenerAntelacionMinima(): int
    {
        return Config::get('taller.antelacion_minima');
    }
}