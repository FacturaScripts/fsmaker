<?php
/**
 * @author Daniel Fernández Giménez <hola@danielfg.es>
 */

namespace fsmaker\Console;

use RuntimeException;

/**
 * Error en los datos de entrada de un comando: una opción con un valor no válido o una opción obligatoria que falta
 * cuando el comando se ejecuta sin terminal o con --no-interaction.
 *
 * BaseCommand::run() la captura, muestra el mensaje y termina el comando con Command::FAILURE.
 */
class InputException extends RuntimeException
{
}
