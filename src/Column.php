<?php
/**
 * @author Carlos García Gómez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <hola@danielfg.es>
 */

namespace fsmaker;

use function Laravel\Prompts\select;

/**
 * Columna de una tabla de plugin definida por el usuario (nombre, tipo, longitud, límites, etc.).
 * Sabe preguntar sus propiedades de forma interactiva o crearse desde una especificación y genera
 * los fragmentos de código que dependen de ella: propiedad y métodos del modelo, columna y restricción
 * del XML de la tabla y columna del XMLView.
 */
final class Column
{
    /**
     * Nombres de campo que no se pueden usar porque chocan con parámetros reservados de los controladores.
     * Lista separada por comas.
     * @var string
     */
    const FORBIDDEN_WORDS = 'action,activetab,code';

    /**
     * Tipos que admite fromSpec(): nombre en la especificación => tipo de la columna.
     */
    const SPEC_TYPES = [
        'serial' => 'serial',
        'integer' => 'integer',
        'int' => 'integer',
        'float' => 'double precision',
        'double' => 'double precision',
        'boolean' => 'boolean',
        'bool' => 'boolean',
        'string' => 'character varying',
        'varchar' => 'character varying',
        'text' => 'text',
        'timestamp' => 'timestamp',
        'datetime' => 'timestamp',
        'date' => 'date',
        'time' => 'time',
    ];

    /**
     * Longitud por defecto de los campos de texto (character varying) creados con fromSpec().
     */
    const SPEC_DEFAULT_LENGTH = 100;

    /** @var string Alineación del campo en la vista: left, right, center o none */
    public $display = '';

    /** @var int Longitud de los campos de texto (character varying) */
    public $longitud = 0;

    /** @var int|null Valor máximo permitido; null si no se establece */
    public $maximo = 100;

    /** @var int|null Valor mínimo permitido; null si no se establece */
    public $minimo = 0;

    /** @var string Nombre del campo */
    public $nombre = '';

    /** @var bool Si es la clave primaria */
    public $primary = false;

    /** @var bool Si el campo es obligatorio (NOT NULL) */
    public $requerido = false;

    /** @var float|null Incremento; null si no se establece */
    public $step = 1;

    /** @var string Tipo de columna de la tabla (serial, integer, double precision, character varying...) */
    public $tipo = 'integer';

    /**
     * @param array $propiedades Valores iniciales indexados por nombre de propiedad; se ignoran los que no son propiedades de la clase
     */
    public function __construct(array $propiedades = [])
    {
        foreach ($propiedades as $property => $value) {
            if (property_exists($this, $property)) {
                $this->{$property} = $value;
            }
        }
    }

    /**
     * Pregunta al usuario el tipo del campo (y sus propiedades según el tipo) y los guarda en la columna.
     * No admite serial si ya existe una clave primaria.
     *
     * @param Column[] $previous Columnas ya definidas, para impedir un segundo serial o clave primaria
     * @param bool $existsPrimaryKey Si la tabla ya tiene clave primaria (por ejemplo, en extensiones)
     */
    public function ask(array $previous, bool $existsPrimaryKey = false): void
    {
        while (true) {
            // Construimos las opciones base
            $options = [
                '1' => 'serial (autonumérico, ideal para ids)',
                '2' => 'integer',
                '3' => 'float',
                '4' => 'boolean',
                '5' => 'character varying',
                '6' => 'text',
                '7' => 'timestamp',
                '8' => 'date',
                '9' => 'time'
            ];

            // Si ya existe una primary key, quitamos la opción de serial
            if ($existsPrimaryKey) {
                unset($options['1']);
            }

            $type = (int)select(
                label: 'Elija el tipo de campo',
                options: $options,
                default: $existsPrimaryKey ? '2' : '1',
                scroll: count($options),  // cantidad de opciones a mostrar a la vez en pantalla (el resto scroll
                required: true
            );

            // Si no existe primary key y el usuario eligió serial, verificamos que no haya otra
            if (!$existsPrimaryKey && $type === 1) {
                foreach ($previous as $column) {
                    if ($column->tipo === 'serial' || $column->primary) {
                        Utils::echo("\nYa hay un campo de tipo serial o primary key.\n");
                        continue 2;
                    }
                }
            }
            
            if ($type >= 1 && $type <= 9) {
                $this->setType($type);
                break;
            }

            // linea unreachable
            Utils::echo("\nOpción incorrecta.\n");
        }
    }

    /**
     * Pregunta de forma interactiva los campos de una tabla hasta que el usuario deja vacío el nombre.
     * Ofrece añadir los campos habituales, devuelve los campos ordenados por nombre y, si no hay clave
     * primaria, pide elegir una.
     *
     * @param bool $existsPrimaryKey Si la tabla ya tiene clave primaria (extensiones): no se ofrecen los campos habituales ni se pide clave primaria
     * @return Column[]
     */
    public static function askMulti(bool $existsPrimaryKey = false): array
    {
        $fields = [];

        // si ya existe una primary key (por ejemplo, en extensiones), no preguntamos por los campos por defecto
        if (false === $existsPrimaryKey) {
            $prompt = Utils::promptYesOrNo(
                label: '¿Desea crear los campos habituales? (No = Default)'
            );

            if ($prompt === 'si') {
                $fields = self::defaultFields();

                $addedNames = [];
                foreach ($fields as $field) {
                    $addedNames[] = $field->nombre;
                }
                Utils::echo("\n -> Se han registrado los campos: " . implode(', ', $addedNames) . ".\n\n");
            }
        }

        while (true) {
            // Verificamos dinámicamente si ya existe una primary key en los campos actuales
            $hasPrimaryKey = $existsPrimaryKey;
            foreach ($fields as $field) {
                if ($field->tipo === 'serial' || $field->primary) {
                    $hasPrimaryKey = true;
                    break;
                }
            }

            $name = Utils::prompt(
                label: 'Nombre del campo (vacío para terminar)',
                placeholder: 'Dejar vacío o Ej: email',
                hint: 'El nombre del campo debe empezar por letra, solo minúsculas, números o guiones bajos.',
                regex: '/^[a-z][a-z0-9_]*$/',
                errorMessage: 'Inválido, debe empezar por letra, solo minúsculas, números o guiones bajos.',
                allowEmpty: true
            );
            if ($name === '') {
                break;
            }

            if (in_array($name, explode(',', self::FORBIDDEN_WORDS))) {
                Utils::echo("\n" . self::FORBIDDEN_WORDS . " son nombres no permitidos.\n");
                continue;
            }

            $column = new Column(['nombre' => $name]);
            $column->ask($fields, $hasPrimaryKey);

            $fields[] = $column;
        }

        // ordenamos el array por la propiedad nombre
        usort($fields, function ($a, $b) {
            return strcmp($a->nombre, $b->nombre);
        });

        if (false === $existsPrimaryKey) {
            self::askPrimaryKey($fields);
        }

        return $fields;
    }

    /**
     * Devuelve los campos habituales de un modelo: id (clave primaria), creation_date, last_update, nick, last_nick
     * y name.
     *
     * @return Column[]
     */
    public static function defaultFields(): array
    {
        return [
            new Column([
                'display' => 'none',
                'nombre' => 'id',
                'primary' => true,
                'requerido' => true,
                'tipo' => 'serial'
            ]),
            new Column([
                'display' => 'none',
                'nombre' => 'creation_date',
                'requerido' => true,
                'tipo' => 'timestamp'
            ]),
            new Column([
                'display' => 'none',
                'nombre' => 'last_update',
                'tipo' => 'timestamp'
            ]),
            new Column([
                'display' => 'none',
                'nombre' => 'nick',
                'tipo' => 'character varying',
                'longitud' => 50
            ]),
            new Column([
                'display' => 'none',
                'nombre' => 'last_nick',
                'tipo' => 'character varying',
                'longitud' => 50
            ]),
            new Column([
                'nombre' => 'name',
                'tipo' => 'character varying',
                'longitud' => 100
            ]),
        ];
    }

    /**
     * Crea los campos a partir de una especificación, sin preguntar nada (para agentes de IA, scripts o CI).
     *
     * Formato: campos separados por comas, cada uno "nombre:tipo[(longitud)][!][*]":
     * - tipo: uno de SPEC_TYPES (serial, integer, float, boolean, string, text, timestamp, date, time y sus alias).
     * - (longitud): solo para string; por defecto SPEC_DEFAULT_LENGTH.
     * - "!": el campo es obligatorio (NOT NULL).
     * - "*": el campo es la clave primaria. Un serial siempre lo es.
     *
     * Si no hay clave primaria (ni serial ni "*") y la tabla no la tiene ya, el primer campo pasa a serlo.
     * Los campos numéricos no tienen máximo ni mínimo, y los float admiten decimales.
     *
     * @param string $spec Especificación de los campos. Puede estar vacía si $defaultFields es true
     * @param bool $existsPrimaryKey Si la tabla ya tiene clave primaria (extensiones): no se admite serial ni "*"
     * @param bool $defaultFields Si se añaden delante los campos habituales de defaultFields()
     * @return Column[] Campos en el orden indicado
     * @throws \InvalidArgumentException Si la especificación no es válida
     */
    public static function fromSpec(string $spec, bool $existsPrimaryKey = false, bool $defaultFields = false): array
    {
        $fields = $defaultFields && false === $existsPrimaryKey ? self::defaultFields() : [];
        $names = array_map(fn(Column $field) => $field->nombre, $fields);
        $format = 'Formato: nombre:tipo[(longitud)][!][*]. Tipos: ' . self::specTypesHelp() . '.';

        $items = trim($spec) === '' ? [] : explode(',', $spec);
        foreach ($items as $item) {
            $item = trim($item);
            if (1 !== preg_match('/^([a-z][a-z0-9_]*):([a-z]+)(?:\((\d+)\))?([!*]*)$/', $item, $match)) {
                throw new \InvalidArgumentException("Campo no válido: '$item'. $format");
            }

            [, $name, $typeName, $length, $modifiers] = $match;
            if (false === isset(self::SPEC_TYPES[$typeName])) {
                throw new \InvalidArgumentException("Tipo no válido en '$item': '$typeName'. $format");
            }
            if (in_array($name, explode(',', self::FORBIDDEN_WORDS))) {
                throw new \InvalidArgumentException("El campo '$name' no está permitido (" . self::FORBIDDEN_WORDS . ').');
            }
            if (in_array($name, $names)) {
                throw new \InvalidArgumentException("El campo '$name' está repetido.");
            }

            $type = self::SPEC_TYPES[$typeName];
            if ($length !== '' && $type !== 'character varying') {
                throw new \InvalidArgumentException("La longitud solo se admite en campos string: '$item'.");
            }
            if ($length !== '' && (int)$length < 1) {
                throw new \InvalidArgumentException("La longitud debe ser mayor que 0: '$item'.");
            }

            $primary = $type === 'serial' || str_contains($modifiers, '*');
            if ($primary && $existsPrimaryKey) {
                throw new \InvalidArgumentException("La tabla ya tiene clave primaria, '$item' no puede serlo.");
            }

            $fields[] = new Column([
                'display' => 'left',
                'longitud' => $length !== '' ? (int)$length : self::SPEC_DEFAULT_LENGTH,
                'maximo' => null,
                'minimo' => null,
                'nombre' => $name,
                'primary' => $primary,
                'requerido' => $primary || str_contains($modifiers, '!'),
                // sin step el widget numérico usa "any" y admite decimales
                'step' => $type === 'integer' ? 1 : null,
                'tipo' => $type,
            ]);
            $names[] = $name;
        }

        if (empty($fields)) {
            throw new \InvalidArgumentException('Debe indicar al menos un campo. ' . $format);
        }

        $primaryKeys = array_filter($fields, fn(Column $field) => $field->primary);
        if (count($primaryKeys) > 1) {
            throw new \InvalidArgumentException('Solo puede haber una clave primaria (un serial o un campo con "*").');
        }
        if (empty($primaryKeys) && false === $existsPrimaryKey) {
            $fields[0]->primary = true;
            $fields[0]->requerido = true;
        }

        return $fields;
    }

    /**
     * Devuelve la lista de tipos que admite fromSpec(), para los mensajes de ayuda y de error.
     *
     * @return string Tipos separados por comas
     */
    public static function specTypesHelp(): string
    {
        return implode(', ', array_keys(self::SPEC_TYPES));
    }

    /**
     * Devuelve la línea de código que inicializa este campo en el método clear() del modelo.
     * @return string Código PHP con sangría, o cadena vacía si el tipo no necesita inicialización
     */
    public function getModelClear(): string
    {
        if ($this->nombre === 'nick') {
            return "        \$this->" . $this->nombre . " = Session::user()->nick;\n";
        }

        switch ($this->tipo) {
            case 'integer':
                return '        $this->' . $this->nombre . " = 0;\n";

            case 'double precision':
                return '        $this->' . $this->nombre . " = 0.0;\n";

            case 'boolean':
                return '        $this->' . $this->nombre . " = false;\n";

            case 'date':
                return '        $this->' . $this->nombre . " = Tools::date();\n";

            case 'time':
                return '        $this->' . $this->nombre . " = Tools::hour();\n";

            case 'timestamp':
                return '        $this->' . $this->nombre . " = Tools::dateTime();\n";

            default:
                return '';
        }
    }

    /**
     * Devuelve la declaración de la propiedad del modelo, con su docblock @var.
     * @return string Código PHP con sangría, o cadena vacía si el tipo no está soportado
     */
    public function getModelProperty(): string
    {
        switch ($this->tipo) {
            case 'integer':
            case 'serial':
                return "    /** @var int */\n"
                    . "    public $" . $this->nombre . ";" . "\n\n";

            case 'double precision':
                return "    /** @var float */\n"
                    . "    public $" . $this->nombre . ";" . "\n\n";

            case 'boolean':
                return "    /** @var bool */\n"
                    . "    public $" . $this->nombre . ";" . "\n\n";

            case 'character varying':
            case 'date':
            case 'text':
            case 'time':
            case 'timestamp':
                return "    /** @var string */\n"
                    . "    public $" . $this->nombre . ";" . "\n\n";

            default:
                return '';
        }
    }

    /**
     * Devuelve el código que actualiza este campo antes de guardar (solo last_update y last_nick).
     * @return string Código PHP con sangría, o cadena vacía si el campo no lo necesita
     */
    public function getModelSaveUpdate(): string
    {
        if ($this->nombre === 'last_update') {
            return '        $this->last_update = Tools::dateTime();' . "\n";
        }

        if ($this->nombre === 'last_nick') {
            return '        $this->last_nick = Session::user()->nick;' . "\n";
        }

        return '';
    }

    /**
     * Devuelve el código que normaliza este campo en el método test() del modelo: fecha y usuario de
     * creación por defecto, y limpieza de HTML en los textos.
     * @return string Código PHP con sangría, o cadena vacía si el campo no lo necesita
     */
    public function getModelTest(): string
    {
        if ($this->nombre === 'creation_date') {
            return '        $this->creation_date = $this->creation_date ?? Tools::dateTime();' . "\n";
        }

        if ($this->nombre === 'nick') {
            return '        $this->nick = $this->nick ?? Session::user()->nick;' . "\n";
        }

        if (in_array($this->nombre, ['last_nick', 'last_update'])) {
            return '';
        }

        switch ($this->tipo) {
            case 'character varying':
            case 'text':
                return '        $this->' . $this->nombre . ' = Tools::noHtml($this->' . $this->nombre . ");\n";

            default:
                return '';
        }
    }

    /**
     * Devuelve el bloque <column> de este campo para el XML de la tabla.
     * @return string
     */
    public function getTableXmlColumn(): string
    {
        $return = "    <column>\n"
            . "        <name>" . $this->nombre . "</name>\n";

        if ($this->tipo === 'character varying') {
            $return .= "        <type>" . $this->tipo . "(" . $this->longitud . ")</type>\n";
        } else {
            $return .= "        <type>" . $this->tipo . "</type>\n";
        }

        if ($this->requerido || $this->primary) {
            $return .= "        <null>NO</null>\n";
        }

        $return .= "    </column>\n";

        return $return;
    }

    /**
     * Devuelve el bloque <constraint> de este campo para el XML de la tabla: la clave primaria o, para campos
     * con nombre conocido (codcliente, codproveedor, codserie, idcontacto, nick...), la clave ajena correspondiente.
     *
     * @param string $table_name Nombre de la tabla
     * @return string XML con sangría, o cadena vacía si el campo no lleva restricción
     */
    public function getTableXmlConstraint(string $table_name): string
    {
        if ($this->primary) {
            return "    <constraint>\n"
                . '        <name>' . $table_name . "_pkey</name>\n"
                . '        <type>PRIMARY KEY (' . $this->nombre . ")</type>\n"
                . "    </constraint>\n";
        }

        $on_delete = $this->requerido ? 'ON DELETE CASCADE' : 'ON DELETE SET NULL';

        switch ($this->nombre) {
            case 'codcliente':
                return "    <constraint>\n"
                    . "        <name>ca_" . $table_name . "_" . $this->nombre . "</name>\n"
                    . "        <type>FOREIGN KEY (" . $this->nombre . ") REFERENCES clientes (codcliente) " . $on_delete . " ON UPDATE CASCADE</type>\n"
                    . "    </constraint>\n";

            case 'codproveedor':
                return "    <constraint>\n"
                    . "        <name>ca_" . $table_name . "_" . $this->nombre . "</name>\n"
                    . "        <type>FOREIGN KEY (" . $this->nombre . ") REFERENCES proveedores (codproveedor) " . $on_delete . " ON UPDATE CASCADE</type>\n"
                    . "    </constraint>\n";

            case 'codserie':
                return "    <constraint>\n"
                    . "        <name>ca_" . $table_name . "_" . $this->nombre . "</name>\n"
                    . "        <type>FOREIGN KEY (" . $this->nombre . ") REFERENCES series (codserie) " . $on_delete . " ON UPDATE CASCADE</type>\n"
                    . "    </constraint>\n";

            case 'idcontacto':
            case 'id_contacto':
                return "    <constraint>\n"
                    . "        <name>ca_" . $table_name . "_" . $this->nombre . "</name>\n"
                    . "        <type>FOREIGN KEY (" . $this->nombre . ") REFERENCES contactos (idcontacto) " . $on_delete . " ON UPDATE CASCADE</type>\n"
                    . "    </constraint>\n";

            case 'last_nick':
            case 'nick':
                return "    <constraint>\n"
                    . "        <name>ca_" . $table_name . "_" . $this->nombre . "</name>\n"
                    . "        <type>FOREIGN KEY (" . $this->nombre . ") REFERENCES users (nick) " . $on_delete . " ON UPDATE CASCADE</type>\n"
                    . "    </constraint>\n";
        }

        return '';
    }

    /**
     * Devuelve el bloque <column> de este campo para un XMLView, con el widget adecuado a su nombre o tipo.
     *
     * @param int $tabs Espacios de sangría del bloque
     * @param int $order Valor del atributo order de la columna
     * @return string
     */
    public function getXMLViewColumn(int $tabs = 4, int $order = 100): string
    {
        $name = str_replace('_', '-', $this->nombre);
        $required = $this->requerido ? ' required="true"' : '';
        $spaces = str_repeat(' ', $tabs);

        switch ($this->nombre) {
            case 'codcliente':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="autocomplete" fieldname="' . $this->nombre . '"' . $required . ">\n"
                    . $spaces . '        <values source="clientes" fieldcode="codcliente" fieldtitle="nombre"/>' . "\n"
                    . $spaces . "    </widget>\n"
                    . $spaces . "</column>\n";

            case 'codproveedor':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="autocomplete" fieldname="' . $this->nombre . '"' . $required . ">\n"
                    . $spaces . '        <values source="proveedores" fieldcode="codproveedor" fieldtitle="nombre"/>' . "\n"
                    . $spaces . "    </widget>\n"
                    . $spaces . "</column>\n";

            case 'codserie':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="select" fieldname="' . $this->nombre . '"' . $required . ">\n"
                    . $spaces . '        <values source="series" fieldcode="codserie" fieldtitle="nombre"/>' . "\n"
                    . $spaces . "    </widget>\n"
                    . $spaces . "</column>\n";

            case 'idcontacto':
            case 'id_contacto':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="autocomplete" fieldname="' . $this->nombre . '"' . $required . ">\n"
                    . $spaces . '        <values source="contactos" fieldcode="idcontacto" fieldtitle="email"/>' . "\n"
                    . $spaces . "    </widget>\n"
                    . $spaces . "</column>\n";

            case 'last_nick':
            case 'nick':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="select" fieldname="' . $this->nombre . '"' . $required . ">\n"
                    . $spaces . '        <values source="users" fieldcode="nick" fieldtitle="nick"/>' . "\n"
                    . $spaces . "    </widget>\n"
                    . $spaces . "</column>\n";
        }

        switch ($this->tipo) {
            default:
                $max_length = is_null($this->longitud) ? '' : ' maxlength="' . $this->longitud . '"';
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="text" fieldname="' . $this->nombre . '"' . $max_length . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'serial':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="text" fieldname="' . $this->nombre . '" readonly="true"/>' . "\n"
                    . $spaces . "</column>\n";

            case 'double precision':
            case 'integer':
                $max = is_null($this->maximo) ? '' : ' max="' . $this->maximo . '"';
                $min = is_null($this->minimo) ? '' : ' min="' . $this->minimo . '"';
                $step = is_null($this->step) ? '' : ' step="' . $this->step . '"';
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="number" fieldname="' . $this->nombre . '"' . $max . $min . $step . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'boolean':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="checkbox" fieldname="' . $this->nombre . '"' . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'text':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="textarea" fieldname="' . $this->nombre . '"' . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'timestamp':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="datetime" fieldname="' . $this->nombre . '"' . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'date':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="date" fieldname="' . $this->nombre . '"' . $required . "/>\n"
                    . $spaces . "</column>\n";

            case 'time':
                return $spaces . '<column name="' . $name . '" display="' . $this->display . '" order="' . $order . '">' . "\n"
                    . $spaces . '    <widget type="time" fieldname="' . $this->nombre . '"' . $required . "/>\n"
                    . $spaces . "</column>\n";
        }
    }

    /**
     * Pregunta la alineación del campo en la vista (izquierda, derecha, centro u oculto).
     */
    private function askDisplay(): void
    {
        $this->display = select(
            label: "¿Cual es la alineación del campo {$this->nombre}?",
            options: [
                // 'valor que devuelve' => 'key que se muestra al usuario a elegir'
                'left' => 'Izquierda (predeterminada)',
                'right' => 'Derecha',
                'center' => 'Centro',
                'none' => 'Ocultar'
            ],
            default: 'left',
            scroll: 4, // cantidad de opciones a mostrar a la vez en pantalla (el resto scroll)
            required: true
        );
    }

    /**
     * Pregunta la longitud de un campo de texto; si no es válida usa 30.
     */
    private function askLongitud(): void
    {
        $long = (int)Utils::prompt(
            label: 'Longitud de caracteres:',
            placeholder: 'Ej: 30',
            default: '30',
            hint: 'Un número entero positivo',
            regex: '/^[0-9]+$/', // regex de uno o más carácteres numéticos
            errorMessage: 'Inválido, debe ser un número entero positivo.'
        );

        if ($long > 0) {
            $this->longitud = $long;
            return;
        }

        Utils::echo("\nLongitud incorrecta. Se establecerá a 30.\n");
        $this->longitud = 30;
    }

    /**
     * Pregunta el valor máximo permitido; si se deja vacío o no es numérico queda en null.
     */
    private function askMaximo(): void
    {
        $max = Utils::prompt(
            label: '¿Valor máximo permitido?',
            allowEmpty: true,
            hint: 'Deja en blanco para no establecer valor'
        );

        if ($max !== '' && is_numeric($max)) {
            $this->maximo = $max;
            return;
        }

        $this->maximo = null;
    }

    /**
     * Pregunta el valor mínimo permitido; si se deja vacío o no es numérico queda en null.
     */
    private function askMinimo(): void
    {
        $min = Utils::prompt(
            label: '¿Valor mínimo permitido?',
            allowEmpty: true,
            hint: 'Deja en blanco para no establecer valor'
        );

        if ($min !== '' && is_numeric($min)) {
            $this->minimo = $min;
            return;
        }

        $this->minimo = null;
    }

    /**
     * Pide elegir qué campo es la clave primaria cuando no hay ninguna (ni serial), y lo marca como
     * clave primaria y obligatorio.
     *
     * @param Column[] $fields Campos de la tabla (se modifica el elegido)
     */
    private static function askPrimaryKey(array &$fields): void
    {
        // si hay un campo serial o primary key, terminamos
        foreach ($fields as $field) {
            if ($field->tipo === 'serial' || $field->primary) {
                return;
            }
        }

        // indicamos que campo es la clave primaria
        while (true) {
            if (count($fields) === 0) {
                // no hay campos a elegir
                break;
            }

            $fieldsToShowInOptions = [];
            foreach ($fields as $index => $field) {
                $fieldsToShowInOptions[$index] = $field->nombre;
            }

            $pos = select(
                label: 'No estableció ninguna clave primaria',
                options: $fieldsToShowInOptions,
                scroll: count($fieldsToShowInOptions),
                required: true
            );
            // buscar key de la opción seleccionada (al ser un array numérico y no una lista, devuelve el value select())
            $pos = array_search($pos, $fieldsToShowInOptions, true);

            $fields[$pos]->primary = true;
            $fields[$pos]->requerido = true;
            break;
        }
    }

    /**
     * Pregunta si el campo es obligatorio.
     */
    private function askRequerido(): void
    {
        do {
            $requerido = Utils::promptYesOrNo("¿El campo {$this->nombre} es obligatorio? (No = predeterminado)");
            $this->requerido = $requerido === 'si';
        } while ($requerido !== 'si' && $requerido !== 'no');
    }

    /**
     * Pregunta el incremento del campo numérico; si se deja vacío o no es numérico queda en null.
     */
    private function askStep(): void
    {
        $step = Utils::prompt(
            label: '¿Valor de incremento?',
            allowEmpty: true,
            hint: 'Deja en blanco para no establecer valor'
        );

        if ($step !== '' && is_numeric($step)) {
            $this->step = $step;
            return;
        }

        $this->step = null;
    }

    /**
     * Asigna el tipo según la opción elegida en ask() y pregunta las propiedades que dependen de él
     * (límites, longitud, obligatorio y alineación). Un serial es siempre clave primaria y obligatorio.
     *
     * @param int $type Opción elegida: 1 serial, 2 integer, 3 float, 4 boolean, 5 character varying, 6 text, 7 timestamp, 8 date, 9 time
     */
    private function setType(int $type): void
    {
        switch ($type) {
            case 1:
                $this->tipo = 'serial';
                $this->primary = true;
                $this->requerido = true;
                return;

            case 2:
                $this->tipo = 'integer';
                $this->askMaximo();
                $this->askMinimo();
                $this->askStep();
                break;

            case 3:
                $this->tipo = 'double precision';
                $this->askMaximo();
                $this->askMinimo();
                $this->askStep();
                break;

            case 4:
                $this->tipo = 'boolean';
                break;

            case 5:
                $this->tipo = 'character varying';
                $this->askLongitud();
                break;

            case 6:
                $this->tipo = 'text';
                break;

            case 7:
                $this->tipo = 'timestamp';
                break;

            case 8:
                $this->tipo = 'date';
                break;

            case 9:
                $this->tipo = 'time';
                break;
        }

        if ($this->tipo !== 'serial') {
            $this->askRequerido();
        }

        $this->askDisplay();
    }
}
