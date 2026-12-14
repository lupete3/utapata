<?php

namespace App\Http\Controllers;

use App\Enums\BusinessEventType;
use App\Enums\BusinessStatus;
use App\Enums\ReportReason;
use App\Http\Middleware\EnsureDeviceId;
use App\Http\Requests\StoreBusinessRequest;
use App\Models\Business;
use App\Models\BusinessEvent;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Fiche publique et ajout ouvert d'une fiche.
 */
class BusinessController extends Controller
{
    public function show(Request $request, string $locale, Category $category, Commune $commune, Business $business): View|RedirectResponse
    {
        abort_if($business->status === BusinessStatus::Hidden, 404);

        $business->loadMissing(['category', 'commune', 'quartier']);

        if ($business->category_id !== $category->id || $business->commune_id !== $commune->id) {
            return redirect()->to($business->publicUrl(), 301);
        }

        if (! BusinessEvent::isBot($request->userAgent())) {
            BusinessEvent::record($business, BusinessEventType::View, EnsureDeviceId::hashFor($request), 'page');
        }

        return view('businesses.show', [
            'business' => $business,
            'reportReasons' => ReportReason::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $duplicateIds = $request->session()->get('duplicates', []);

        return view('businesses.create', [
            'category' => Category::query()->where('slug', 'pharmacie')->firstOrFail(),
            'communes' => Commune::query()->with(['quartiers' => fn ($query) => $query->orderBy('name')])->orderBy('name')->get(),
            'duplicates' => Business::query()->with(['category', 'commune', 'quartier'])->whereKey($duplicateIds)->get(),
        ]);
    }

    public function store(StoreBusinessRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['confirm_new', 'website']);

        if (! $request->boolean('confirm_new')) {
            $duplicates = Business::possibleDuplicates(
                (int) $data['category_id'],
                $data['name'],
                (int) $data['commune_id'],
                isset($data['latitude']) ? (float) $data['latitude'] : null,
                isset($data['longitude']) ? (float) $data['longitude'] : null,
            );

            if ($duplicates->isNotEmpty()) {
                return redirect()->route('businesses.create')
                    ->withInput()
                    ->with('duplicates', $duplicates->modelKeys());
            }
        }

        $deviceHash = EnsureDeviceId::hashFor($request);

        $business = DB::transaction(function () use ($data, $request, $deviceHash): Business {
            $business = Business::create([
                ...$data,
                'status' => BusinessStatus::Unverified,
                'created_by' => $request->user()?->id,
                'created_device_hash' => $deviceHash,
            ]);

            $business->contributions()->create([
                'user_id' => $request->user()?->id,
                'device_hash' => $deviceHash,
                'action' => 'created',
                'changes' => $data,
            ]);

            return $business;
        });

        return redirect()->to($business->publicUrl())
            ->with('status', __('Merci ! La fiche est publiée. Elle sera vérifiée par notre équipe.'));
    }
}
