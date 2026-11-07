<?php

declare(strict_types=1);

namespace VtsTest;

/**
 * Structural integrity: every registered route resolves to an existing
 * controller method, and every controller render target exists on disk.
 * (Converted from the Module 00 audit probe into a permanent regression test.)
 */
final class RouteIntegrityTest extends TestCase
{
    private array $routes = [];

    public function setUp(): void
    {
        if ($this->routes === []) {
            $src = file_get_contents(VTS_ROOT . '/app/routes.php');
            if (preg_match_all("/\\\$router->(get|post|put|delete)\s*\(\s*'([^']+)'\s*,\s*(\w+Controller)::class\s*,\s*'(\w+)'\s*\)/", $src, $m, PREG_SET_ORDER)) {
                foreach ($m as $r) {
                    $verb = strtoupper($r[1]);
                    $this->routes[] = [$verb === 'PUT' ? 'PUT|POST' : $verb, $r[2], 'Vts\\Controllers\\' . $r[3], $r[4]];
                }
            }
        }
    }

    public function testRouteTableIsNotEmpty(): void
    {
        $this->assertGreaterThan(100, count($this->routes), 'route count sanity');
    }

    public function testEveryRouteResolvesToAnExistingControllerMethod(): void
    {
        $broken = [];
        foreach ($this->routes as [$verb, $path, $class, $method]) {
            $file = VTS_ROOT . '/app/controllers/' . substr($class, strrpos($class, '\\') + 1) . '.php';
            if (!is_file($file)) {
                $broken[] = "$verb /$path -> missing class $class";
                continue;
            }
            if (!preg_match('/function\s+' . $method . '\s*\(/', (string) file_get_contents($file))) {
                $broken[] = "$verb /$path -> $class::$method not found";
            }
        }
        $this->assertCount(0, $broken, 'broken routes: ' . implode('; ', $broken));
    }

    public function testEveryControllerRenderTargetExistsOnDisk(): void
    {
        $missing = [];
        $controllers = glob(VTS_ROOT . '/app/controllers/*.php');
        foreach ($controllers as $file) {
            preg_match_all("/->render\(\s*'([^']+)'/", (string) file_get_contents($file), $mm);
            foreach ($mm[1] as $tpl) {
                if (!is_file(VTS_ROOT . '/app/views/' . $tpl . '.php')) {
                    $missing[] = basename($file) . ' -> ' . $tpl;
                }
            }
        }
        $this->assertCount(0, $missing, 'missing views: ' . implode('; ', $missing));
    }

    public function testAppDirectoryHasNoSyntaxErrors(): void
    {
        $bad = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(VTS_ROOT . '/app'));
        foreach ($it as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $out, $code);
            if ($code !== 0) {
                $bad[] = $file->getPathname();
            }
            $out = [];
        }
        $this->assertCount(0, $bad, 'files failing php -l: ' . implode(', ', $bad));
    }
}
