<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShippingLabel;
use Illuminate\Support\Facades\Storage;

class LabelController extends Controller
{
    public function show(ShippingLabel $label)
    {
        $label->loadMissing('order');

        if (! $label->label_path || ! Storage::disk('public')->exists($label->label_path)) {
            abort(404, 'Label not found');
        }

        $contentType = match (strtoupper((string) $label->label_format)) {
            'PDF' => 'application/pdf',
            'PNG' => 'image/png',
            'ZPL' => 'application/zpl',
            default => 'text/html; charset=UTF-8',
        };

        return response(Storage::disk('public')->get($label->label_path), 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'inline; filename="'.$label->order?->order_number.'-fedex-label.'.strtolower($label->label_format ?: 'pdf').'"',
        ]);
    }
}
