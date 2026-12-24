<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Services\Zatca\ZatcaQrService;
use Tests\TestCase;

class ZatcaQrTest extends TestCase
{
    public function test_tlv_payload_contains_the_zatca_required_tags(): void
    {
        $company = new Company([
            'name_ar' => 'متجر تجريبي',
            'vat_number' => '310123456700003',
        ]);

        $payload = (new ZatcaQrService)->payload($company, 115.00, 15.00);

        $decoded = base64_decode($payload, true);
        $this->assertNotFalse($decoded);

        $tags = [];
        $offset = 0;
        $length = strlen($decoded);

        while ($offset < $length) {
            $tag = ord($decoded[$offset]);
            $tagLength = ord($decoded[$offset + 1]);
            $tags[$tag] = substr($decoded, $offset + 2, $tagLength);
            $offset += 2 + $tagLength;
        }

        $this->assertSame('متجر تجريبي', $tags[1]);
        $this->assertSame('310123456700003', $tags[2]);
        $this->assertSame('115.00', $tags[4]);
        $this->assertSame('15.00', $tags[5]);
    }
}
