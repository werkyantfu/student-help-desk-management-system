<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\SupportRequestSequence;
use App\Services\SupportRequestCodeService;
use Tests\TestCase;

class SupportRequestCodeServiceTest extends TestCase
{
    private SupportRequestCodeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SupportRequestCodeService;
    }

    public function test_generates_code_matching_pattern(): void
    {
        $code = $this->service->next();

        $this->assertMatchesRegularExpression('/^KIOT-\d{4}-\d{4,}$/', $code);
    }

    public function test_codes_are_sequential(): void
    {
        $code1 = $this->service->next();
        $code2 = $this->service->next();
        $code3 = $this->service->next();

        $n1 = (int) substr($code1, -4);
        $n2 = (int) substr($code2, -4);
        $n3 = (int) substr($code3, -4);

        $this->assertSame($n1 + 1, $n2);
        $this->assertSame($n2 + 1, $n3);
    }

    public function test_year_is_embedded_in_code(): void
    {
        $code = $this->service->next();
        $year = (int) now()->format('Y');

        $this->assertStringContainsString((string) $year, $code);
    }

    public function test_format_code_static_method(): void
    {
        $this->assertSame('KIOT-2026-0001', SupportRequestSequence::formatCode(2026, 1));
        $this->assertSame('KIOT-2026-9999', SupportRequestSequence::formatCode(2026, 9999));
        $this->assertSame('KIOT-2026-10000', SupportRequestSequence::formatCode(2026, 10000));
    }

    public function test_sequence_row_is_created_for_new_year(): void
    {
        $this->assertDatabaseMissing('ticket_sequences', ['year' => now()->year]);

        $this->service->next();

        $this->assertDatabaseHas('ticket_sequences', [
            'year' => now()->year,
            'last_number' => 1,
        ]);
    }

    public function test_calling_next_multiple_times_increments_one_row(): void
    {
        $this->service->next();
        $this->service->next();
        $this->service->next();

        $this->assertDatabaseHas('ticket_sequences', [
            'year' => now()->year,
            'last_number' => 3,
        ]);

        $this->assertSame(1, SupportRequestSequence::count());
    }
}
