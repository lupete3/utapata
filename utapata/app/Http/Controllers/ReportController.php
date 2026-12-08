<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Enums\ReviewStatus;
use App\Http\Middleware\EnsureDeviceId;
use App\Http\Requests\StoreReportRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;

/**
 * Signalement d'un problème sur une fiche. Un même appareil ne compte qu'une fois par motif.
 */
class ReportController extends Controller
{
    public function store(StoreReportRequest $request, string $locale, Business $business): RedirectResponse
    {
        abort_if($business->status === BusinessStatus::Hidden, 404);

        $business->reports()->firstOrCreate(
            [
                'device_hash' => EnsureDeviceId::hashFor($request),
                'reason' => $request->validated('reason'),
                'status' => ReviewStatus::Pending,
            ],
            [
                'user_id' => $request->user()?->id,
                'comment' => $request->validated('comment'),
            ],
        );

        $business->refresh();

        if ($business->status === BusinessStatus::Hidden) {
            return redirect()->route('home')->with('status', __('Merci ! Cette fiche est masquée en attendant la vérification.'));
        }

        return redirect()->to($business->loadMissing(['category', 'commune'])->publicUrl())
            ->with('status', __('Merci pour votre signalement. Notre équipe va vérifier.'));
    }
}
