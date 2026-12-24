<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Services\InecSourceMonitorService;

final class InecSourceMonitorServiceTest extends TestCase
{
    public function testValidateUrlAcceptsOfficialHttpsAllowlistedHost(): void
    {
        $r = InecSourceMonitorService::validateUrl('https://www.inecnigeria.org/elections/2027-general-elections-update');
        $this->assertTrue($r['ok']);
        $this->assertSame('www.inecnigeria.org', $r['host']);
    }

    public function testValidateUrlRejectsHttp(): void
    {
        $r = InecSourceMonitorService::validateUrl('http://www.inecnigeria.org/');
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('HTTPS', (string)$r['error']);
    }

    public function testValidateUrlRejectsNonAllowlistedHost(): void
    {
        $r = InecSourceMonitorService::validateUrl('https://example.com/malicious');
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('allowlist', strtolower((string)$r['error']));
    }

    public function testValidateUrlRejectsLocalhostAndPrivateIps(): void
    {
        $local = InecSourceMonitorService::validateUrl('https://localhost/test');
        $this->assertFalse($local['ok']);
        $this->assertFalse(InecSourceMonitorService::isPublicIp('127.0.0.1'));
        $this->assertFalse(InecSourceMonitorService::isPublicIp('10.0.0.5'));
        $this->assertFalse(InecSourceMonitorService::isPublicIp('192.168.1.2'));
        $this->assertFalse(InecSourceMonitorService::isPublicIp('169.254.169.254'));
        $this->assertFalse(InecSourceMonitorService::isPublicIp('::1'));
    }

    public function testValidateUrlRejectsCredentialsAndBadPort(): void
    {
        $creds = InecSourceMonitorService::validateUrl('https://user:pass@www.inecnigeria.org/');
        $this->assertFalse($creds['ok']);
        $port = InecSourceMonitorService::validateUrl('https://www.inecnigeria.org:8080/');
        $this->assertFalse($port['ok']);
    }

    public function testClassifyCandidateDetects2027RegisterAndPvc(): void
    {
        $reg = InecSourceMonitorService::classifyCandidate('https://www.inecnigeria.org/final-register-2027.pdf', 'Final Register 2027');
        $this->assertTrue($reg['is_2027']);
        $this->assertTrue($reg['is_voter_register_candidate']);
        $this->assertFalse($reg['is_pvc_stats']);

        $pvc = InecSourceMonitorService::classifyCandidate('https://inecnigeria.org/statistics/pvc', 'PVC Statistics');
        $this->assertTrue($pvc['is_pvc_stats']);
        $this->assertFalse($pvc['is_voter_register_candidate']);
    }

    public function testClassifyBytesAndPiiGuard(): void
    {
        $this->assertSame('pdf', InecSourceMonitorService::classifyBytes("%PDF-1.4...", 'x.pdf', 'application/pdf'));
        $this->assertSame('json', InecSourceMonitorService::classifyBytes('{"a":1}', 'x.json', 'application/json'));
        $csvPii = "vin,surname,firstname,phone,date_of_birth\nABC,DOE,JOHN,080,2000-01-01";
        $this->assertTrue(InecSourceMonitorService::looksLikeIndividualVoterData($csvPii, 'csv'));
        $csvAgg = "state,registered_voters\nLagos,100\n";
        $this->assertFalse(InecSourceMonitorService::looksLikeIndividualVoterData($csvAgg, 'csv'));
    }

    public function testExtractCandidateLinksFiltersToAllowlistedHosts(): void
    {
        $html = '<html><body>'
            . '<a href="https://www.inecnigeria.org/wp-content/uploads/2027/final-register.pdf">Final Register 2027</a>'
            . '<a href="https://evil.example.com/payload.pdf">Bad</a>'
            . '<a href="/about">About</a>'
            . '</body></html>';
        $links = InecSourceMonitorService::extractCandidateLinks($html, 'https://www.inecnigeria.org/news/');
        $urls = array_column($links, 'url');
        $this->assertContains('https://www.inecnigeria.org/wp-content/uploads/2027/final-register.pdf', $urls);
        $this->assertNotContains('https://evil.example.com/payload.pdf', $urls);
        $this->assertContains('https://www.inecnigeria.org/about', $urls);
    }
}
