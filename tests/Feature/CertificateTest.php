<?php

namespace Tests\Feature;

use App\Tenancy\Cpanel;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['atlas.client_domain' => 'books.test', 'atlas.cpanel.user' => 'me', 'atlas.cpanel.token' => 't', 'atlas.cpanel.wildcard' => false]);
    }

    /** @return array{0:string,1:string} a certificate for *.books.test signed by a made-up authority, and its key */
    private function certificate(int $days = 60): array
    {
        $conf = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($conf, "[req]\ndistinguished_name=dn\n[dn]\n[v3]\nsubjectAltName=DNS:*.books.test,DNS:books.test\n");
        $options = ['config' => $conf, 'digest_alg' => 'sha256', 'private_key_bits' => 2048];
        $caKey = openssl_pkey_new($options);
        $ca = openssl_csr_sign(openssl_csr_new(['commonName' => 'Test CA'], $caKey, $options), null, $caKey, 90, $options);
        $key = openssl_pkey_new($options);
        $crt = openssl_csr_sign(openssl_csr_new(['commonName' => 'books.test'], $key, $options), $ca, $caKey, $days, $options + ['x509_extensions' => 'v3']);
        openssl_x509_export($crt, $pem);
        openssl_pkey_export($key, $keyPem, null, $options);
        unlink($conf);

        return [$pem, $keyPem];
    }

    private function fakePanel(array $best): void
    {
        Http::fake([
            '*/fetch_best_for_domain' => Http::response(['status' => 1, 'data' => $best]),
            '*' => Http::response(['status' => 1, 'data' => []]),
        ]);
    }

    public function test_a_new_subdomain_gets_the_certificate_of_the_account_at_once(): void
    {
        [$crt, $key] = $this->certificate();
        $this->fakePanel(['crt' => $crt, 'key' => $key, 'cab' => 'CA']);

        $this->assertTrue(app(Cpanel::class)->addSubdomain('kochai.books.test'));

        Http::assertSentInOrder([
            fn ($r) => str_ends_with($r->url(), 'SubDomain/addsubdomain') && $r['domain'] === 'kochai',
            fn ($r) => str_ends_with($r->url(), 'SSL/fetch_best_for_domain') && $r['domain'] === 'kochai.books.test',
            fn ($r) => str_ends_with($r->url(), 'SSL/install_ssl') && $r['cert'] === $crt && $r['cabundle'] === 'CA',
            fn ($r) => str_ends_with($r->url(), 'SSL/start_autossl_check'),
        ]);
    }

    public function test_a_certificate_that_does_not_fit_is_not_installed(): void
    {
        [$crt, $key] = $this->certificate();
        $this->fakePanel(['crt' => $crt, 'key' => $key]);

        $this->assertFalse(app(Cpanel::class)->installCertificate('other.test'));
        $this->assertFalse(Cpanel::fits($crt, 'a.kochai.books.test'));
        $this->assertFalse(Cpanel::fits($this->certificate(1)[0], 'kochai.books.test'));
        $this->assertFalse(Cpanel::fits('', 'kochai.books.test'));
        $this->assertTrue(Cpanel::fits($crt, 'Kochai.books.test'));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), 'SSL/install_ssl'));
    }

    public function test_with_the_wildcard_address_nothing_is_asked(): void
    {
        config(['atlas.cpanel.wildcard' => true]);
        $this->fakePanel([]);

        $this->assertFalse(app(Cpanel::class)->addSubdomain('kochai.books.test'));
        Http::assertNothingSent();
    }

    public function test_the_hourly_check_repairs_an_address_that_is_not_secure(): void
    {
        $cpanel = $this->partialMock(Cpanel::class);
        $cpanel->shouldReceive('isSecure')->andReturnFalse();
        $cpanel->shouldReceive('installCertificate')->once()->with('kochai.books.test')->andReturnTrue();
        $cpanel->shouldReceive('startAutoSsl')->once();

        $this->artisan('atlas:ssl', ['domain' => 'kochai.books.test'])->expectsOutputToContain('certificate installed')->assertSuccessful();
    }
}
