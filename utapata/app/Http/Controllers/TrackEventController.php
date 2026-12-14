<?php

namespace App\Http\Controllers;

use App\Enums\BusinessEventType;
use App\Http\Middleware\EnsureDeviceId;
use App\Models\Business;
use App\Models\BusinessEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Reçoit les clics de contact (appel, WhatsApp, itinéraire) envoyés en arrière-plan par le navigateur.
 * Répond toujours vite et sans contenu : un clic perdu ne doit jamais gêner le visiteur.
 */
class TrackEventController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'business' => ['required', 'integer'],
            'type' => ['required', Rule::enum(BusinessEventType::class)->only(BusinessEventType::clicks())],
            'source' => ['nullable', Rule::in(BusinessEvent::SOURCES)],
        ]);

        $business = Business::query()->publiclyVisible()->find($validated['business']);

        if ($business !== null && ! BusinessEvent::isBot($request->userAgent())) {
            BusinessEvent::record(
                $business,
                BusinessEventType::from($validated['type']),
                EnsureDeviceId::hashFor($request),
                $validated['source'] ?? null,
            );
        }

        return response()->noContent();
    }
}
