<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Fake supplier API endpoints for local integration testing.
 */
class SupplierController extends Controller
{
    /**
     * Accept a supplier reservation request and return a reference.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function reserve(Request $request): JsonResponse
    {
        /** @var array{sku: string, quantity: int} $data */
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $reference = Str::upper('SUP-' . Str::random(8));
        $outcome = $this->resolveOutcome();
        $accepted = $outcome !== 'fail';

        Cache::put(
            $this->cacheKey($reference),
            ['outcome' => $outcome],
            now()->addHour(),
        );

        return response()->json([
            'accepted' => $accepted,
            'reference' => $reference,
            'sku' => $data['sku'],
            'quantity' => $data['quantity'],
        ]);
    }

    /**
     * Return the current supplier delivery status for a reference.
     *
     * @param string $reference
     * @return JsonResponse
     */
    public function status(string $reference): JsonResponse
    {
        $data = Cache::get($this->cacheKey($reference));

        if (! is_array($data)) {
            return response()->json([
                'reference' => $reference,
                'status' => 'fail',
            ], 404);
        }

        $status = $data['outcome'] ?? 'fail';

        if (! is_string($status)) {
            $status = 'fail';
        }

        if (! in_array($status, ['ok', 'delayed', 'fail'], true)) {
            $status = 'fail';
        }

        return response()->json([
            'reference' => $reference,
            'status' => $status,
        ]);
    }

    /**
     * @param string $reference
     * @return string
     */
    private function cacheKey(string $reference): string
    {
        return "supplier:{$reference}";
    }

    /**
     * @return string
     */
    private function resolveOutcome(): string
    {
        $outcome = config('services.supplier.fake_outcome', 'ok');

        return is_string($outcome) ? $outcome : 'ok';
    }
}
