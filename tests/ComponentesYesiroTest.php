<?php
use PHPUnit\Framework\TestCase;

final class ComponentesYesiroTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testNombreRolMapeaCajeroAVendedor(): void
    {
        $this->assertSame('Vendedor', nombre_rol('cajero'));
        $this->assertSame('Administrador', nombre_rol('administrador'));
        $this->assertSame('rol_desconocido', nombre_rol('rol_desconocido'));
    }

    public function testTienePermisoSegunRolEnSesion(): void
    {
        $_SESSION['rol'] = 'cajero';
        $this->assertTrue(tiene_permiso('ventas.cobrar'));
        $this->assertFalse(tiene_permiso('ventas.cancelar'));

        $_SESSION['rol'] = 'jefe';
        $this->assertTrue(tiene_permiso('ventas.cancelar'));
        $this->assertFalse(tiene_permiso('ventas.cobrar'));
    }

    public function testRolesAsignablesSoloParaSistemas(): void
    {
        $_SESSION['rol'] = 'sistemas';
        $roles = roles_asignables();
        $this->assertContains('cajero', $roles);
        $this->assertContains('administrador', $roles);

        $_SESSION['rol'] = 'administrador';
        $this->assertSame([], roles_asignables());
    }

    public function testPuedeGestionarUsuario(): void
    {
        $_SESSION['rol'] = 'sistemas';
        $this->assertTrue(puede_gestionar_usuario('cajero'));

        $_SESSION['rol'] = 'administrador';
        $this->assertFalse(puede_gestionar_usuario('cajero'));
    }

    public function testFuncionEEscapaCaracteresXss(): void
    {
        $entrada = '<script>alert("xss")</script>';
        $salida = e($entrada);
        $this->assertStringNotContainsString('<script>', $salida);
        $this->assertSame('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $salida);
    }

    public function testFuncionDineroFormateaMontos(): void
    {
        $this->assertSame('$25.50', dinero(25.5));
        $this->assertSame('$0.00', dinero(0));
        $this->assertSame('$1,250.00', dinero('1250'));
    }
}