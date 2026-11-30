<?php

namespace fsmaker\Tests;

use fsmaker\Column;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Tests de Column::fromSpec(), que crea los campos a partir de la opción --fields sin preguntar.
 */
final class ColumnSpecTest extends TestCase
{
    public function testCreaLosCamposEnOrdenConSusTipos(): void
    {
        $fields = Column::fromSpec('id:serial, nombre:string(50)!, importe:float, activo:bool, fecha:date, alta:datetime');

        $this->assertSame(['id', 'nombre', 'importe', 'activo', 'fecha', 'alta'], array_map(fn($f) => $f->nombre, $fields));
        $this->assertSame(
            ['serial', 'character varying', 'double precision', 'boolean', 'date', 'timestamp'],
            array_map(fn($f) => $f->tipo, $fields)
        );

        // el serial es la clave primaria y obligatorio
        $this->assertTrue($fields[0]->primary);
        $this->assertTrue($fields[0]->requerido);

        // "!" marca el campo como obligatorio y la longitud se respeta
        $this->assertTrue($fields[1]->requerido);
        $this->assertFalse($fields[1]->primary);
        $this->assertSame(50, $fields[1]->longitud);
        $this->assertFalse($fields[2]->requerido);
    }

    public function testLosNumerosNoTienenLimitesYLosFloatAdmitenDecimales(): void
    {
        [$importe, $cantidad] = Column::fromSpec('importe:float,cantidad:integer');

        $this->assertNull($importe->maximo);
        $this->assertNull($importe->minimo);
        $this->assertNull($importe->step);
        $this->assertStringNotContainsString('max=', $importe->getXMLViewColumn());
        $this->assertStringNotContainsString('step=', $importe->getXMLViewColumn());

        $this->assertNull($cantidad->maximo);
        $this->assertSame(1, $cantidad->step);
    }

    public function testStringSinLongitudUsaLaPredeterminada(): void
    {
        [$codigo] = Column::fromSpec('codigo:string*');

        $this->assertSame(Column::SPEC_DEFAULT_LENGTH, $codigo->longitud);
        $this->assertTrue($codigo->primary);
    }

    public function testSinClavePrimariaElPrimerCampoLoEs(): void
    {
        $fields = Column::fromSpec('codigo:string(10),nombre:string');

        $this->assertTrue($fields[0]->primary);
        $this->assertTrue($fields[0]->requerido);
        $this->assertFalse($fields[1]->primary);
    }

    public function testCamposHabitualesVanDelante(): void
    {
        $fields = Column::fromSpec('importe:float', false, true);

        $this->assertSame(
            ['id', 'creation_date', 'last_update', 'nick', 'last_nick', 'name', 'importe'],
            array_map(fn($f) => $f->nombre, $fields)
        );
        $this->assertCount(1, array_filter($fields, fn($f) => $f->primary));
    }

    public function testCamposHabitualesSinMasCampos(): void
    {
        $this->assertCount(6, Column::fromSpec('', false, true));
    }

    public function testEnExtensionesNoSeFuerzaClavePrimaria(): void
    {
        $fields = Column::fromSpec('alias:string(20)', true);

        $this->assertFalse($fields[0]->primary);
        $this->assertFalse($fields[0]->requerido);
    }

    /**
     * @dataProvider invalidSpecs
     */
    public function testEspecificacionesNoValidas(string $spec, bool $existsPrimaryKey, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        Column::fromSpec($spec, $existsPrimaryKey);
    }

    public static function invalidSpecs(): array
    {
        return [
            'tipo desconocido' => ['nombre:foo', false, "Tipo no válido"],
            'sin tipo' => ['nombre', false, 'Campo no válido'],
            'nombre con mayúsculas' => ['Nombre:string', false, 'Campo no válido'],
            'palabra prohibida' => ['action:string', false, 'no está permitido'],
            'repetido' => ['a:integer,a:text', false, 'está repetido'],
            'longitud en entero' => ['a:integer(5)', false, 'solo se admite en campos string'],
            'longitud cero' => ['a:string(0)', false, 'mayor que 0'],
            'dos claves primarias' => ['id:serial,codigo:string*', false, 'Solo puede haber una clave primaria'],
            'serial en extensión' => ['id:serial', true, 'ya tiene clave primaria'],
            'vacío' => ['', false, 'al menos un campo'],
        ];
    }
}
