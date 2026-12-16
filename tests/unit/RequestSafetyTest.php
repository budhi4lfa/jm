<?php

use App\Filters\RequestSafety;
use CodeIgniter\Test\CIUnitTestCase;

final class RequestSafetyTest extends CIUnitTestCase
{
    public function testPhpLimitsAndUnlimitedValues(): void
    {
        foreach (['48M' => 48 * 1024 * 1024, '5m' => 5 * 1024 * 1024, '2G' => 2 * 1024 ** 3, '512K' => 512 * 1024, '0' => 0, '-1' => 0, '1024' => 1024] as $value => $expected) {
            $this->assertSame($expected, RequestSafety::iniBytes((string) $value));
        }
    }

    public function testOversizedBodyIsRejectedBeforeCsrfOrDatabase(): void
    {
        $request = service('request');
        $request->setMethod('POST');
        $request->setHeader('Content-Length', (string) (RequestSafety::MAX_REQUEST_BYTES + 1));
        $response = (new RequestSafety())->before($request);
        $this->assertSame(413, $response->getStatusCode());
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('Unggahan terlalu besar', $response->getBody());
    }

    public function testPrivatePathsAndResponseHeaders(): void
    {
        foreach (['/admin/login', '/cek-status', '/pengajuan-vendor/tahap/1', '/pengajuan-berhasil'] as $path) {
            $request = new \CodeIgniter\HTTP\IncomingRequest(new \Config\App(), new \CodeIgniter\HTTP\URI('http://example.com' . $path), null, new \CodeIgniter\HTTP\UserAgent());
            $this->assertTrue(RequestSafety::privatePath($request));
            $response = RequestSafety::protect($request, service('response', null, false));
            $this->assertSame('DENY', $response->getHeaderLine('X-Frame-Options'));
            $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
            $this->assertStringContainsString('noindex', $response->getHeaderLine('X-Robots-Tag'));
            $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        }
    }
}
