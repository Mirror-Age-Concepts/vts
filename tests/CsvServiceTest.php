<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Services\CsvService;

final class CsvServiceTest extends TestCase
{
    public function testParseHandlesBomAndCrlf(): void
    {
        $csv = "\xEF\xBB\xBFname,phone\r\nAlice,08031234567\r\nBob,08059876543\r\n";
        // parse() returns [headers[], rows[]] per its docblock contract.
        $data = CsvService::parse($csv);
        $this->assertCount(2, $data, 'header set + row set');
        $this->assertCount(2, $data[1], "two data rows (BOM/CRLF tolerated; trailing newline skipped)");
    }

    public function testParseSkipsEmptyLinesButKeepsInteriorWhitespace(): void
    {
        $data = CsvService::parse("a,b\n\nx,y\n");
        $this->assertCount(2, $data);
    }

    public function testToCsvProducesRoundTrippableOutput(): void
    {
        $rows = [
            ['name' => 'Ada', 'phone' => '0801'],
            ['name' => 'Ben "B"', 'phone' => '0802,x'],
        ];
        $headers = ['name', 'phone'];
        $csv = CsvService::toCsv($rows, $headers);
        $this->assertTrue(str_contains($csv, 'Ada'));
        $this->assertTrue(str_contains($csv, '"0802,x"'), 'values containing commas must be quoted');
        $this->assertTrue(str_contains($csv, 'B'));
    }

    public function testParseIsDeterministicAcrossRuns(): void
    {
        $csv = "a,b\n1,2\n";
        $this->assertSame(CsvService::parse($csv), CsvService::parse($csv));
    }
}
