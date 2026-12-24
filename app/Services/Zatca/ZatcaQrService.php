<?php

namespace App\Services\Zatca;

use App\Models\Company;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonInterface;

/**
 * مُولّد رمز QR المتوافق مع المرحلة الأولى لهيئة الزكاة والضريبة (ZATCA).
 *
 * الفكرة:
 * - الهيئة تطلب ترميز بيانات الفاتورة بصيغة TLV (Tag-Length-Value).
 * - كل حقل يُخزّن كالتالي: بايت للرقم (Tag) + بايت للطول + قيمة الحقل.
 * - ثم تُدمج الحقول وتُرمّز Base64، ويُولّد منها رمز QR.
 *
 * الحقول الإلزامية (Tags):
 * 1 = اسم المنشأة | 2 = الرقم الضريبي | 3 = وقت الإصدار | 4 = الإجمالي شامل الضريبة | 5 = مبلغ الضريبة.
 */
class ZatcaQrService
{
    /**
     * بناء نص TLV المُرمّز Base64 الذي يُطبع داخل رمز QR.
     *
     * @param  Company  $company  الشركة (لاسمها ورقمها الضريبي)
     * @param  float  $total  إجمالي الفاتورة شامل الضريبة
     * @param  float  $vat  مبلغ ضريبة القيمة المضافة
     * @param  CarbonInterface|null  $at  وقت الإصدار (افتراضيًا الآن)
     */
    public function payload(Company $company, float $total, float $vat, ?CarbonInterface $at = null): string
    {
        $timestamp = ($at ?? now())->toIso8601String();

        // دمج الحقول الخمسة بصيغة Tag + Length + Value.
        $tlv = $this->tag(1, (string) $company->name_ar)
            .$this->tag(2, (string) ($company->vat_number ?? ''))
            .$this->tag(3, $timestamp)
            .$this->tag(4, number_format($total, 2, '.', ''))
            .$this->tag(5, number_format($vat, 2, '.', ''));

        return base64_encode($tlv);
    }

    /** تحويل نص TLV إلى صورة SVG لرمز QR (تُطبع داخل الفاتورة). */
    public function svg(string $payload, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd
        );

        $svg = (new Writer($renderer))->writeString($payload);

        // إزالة تعريف XML حتى يُدمج الـ SVG داخل HTML بدون مشاكل.
        return preg_replace('/<\?xml.*?\?>/s', '', $svg) ?? $svg;
    }

    /**
     * تكوين حقل واحد بصيغة TLV.
     * chr($tag) = رقم الحقل بايت واحد، chr(strlen) = الطول بايت واحد.
     */
    protected function tag(int $tag, string $value): string
    {
        return chr($tag).chr(strlen($value)).$value;
    }
}
