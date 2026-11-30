<?php

namespace App\Http\Middleware;

use App\ApplicantStatus;
use App\CallType;
use App\Condition;
use App\Models\Area;
use App\Models\District;
use App\Models\EmergencyType;
use App\Models\IncidentType;
use App\Models\UrbanObject;
use App\Service;
use App\SourceType;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        return [
            ...parent::share($request),
            'timezone' => config('app.timezone'),
            'auth' => [
                'work_session' => $request->session()->get('work_session'),
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'uid' => $user->uid,
                    'area_id' => $user->area_id,
                    'default_call_type_id' => $user->defaultCallType()?->value,
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                    'roles' => $user->getRoleNames()
                ] : null,
            ],
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'type' => fn () => $request->session()->get('type'),
                'isNewIncident' => fn () => $request->session()->get('isNewIncident')
            ],
            'dictionaries' => [
                'conditions' => collect(Condition::cases())->reject(fn ($s) => $s === Condition::REQUEST)->mapWithKeys(fn($s) => [
                    $s->value => ['name' => $s->label(), 'color' => $s->color(), 'id' => $s->value],
                ]),
                'sources' => collect(SourceType::cases())->map(function ($item) {
                    return ['id' => $item->value, 'name' => $item->label()];
                })->toArray(),
                'services' => collect(Service::cases())->map(fn($s) => [
                    'id' => $s->value,
                    'name' => $s->label(),
                ]),
                'callTypes' => collect(CallType::cases())->map(fn($ct) => [
                    'id' => $ct->value,
                    'name' => $ct->label(),
                    'service_id' => $ct->relatedService()?->value,
                    'has_service' => $ct->hasRelatedService(),
                ]),
                'applicantStatuses' => collect(ApplicantStatus::cases())->map(fn($s) => [
                    'id' => $s->value,
                    'name' => $s->label(),
                ]),

            ],
            'constants' => [
                'sources' => collect(SourceType::cases())->pluck('value', 'name')->toArray(),
                'callTypes' => collect(CallType::cases())->pluck('value', 'name')->toArray(),
                'services' => collect(Service::cases())->pluck('value', 'name')->toArray(),
            ],
            'directories' => [
                'gasUtilities' => \Illuminate\Support\Facades\DB::table('gas_utilities')->get(),
                'gasEvents' => \Illuminate\Support\Facades\DB::table('gas_events')->get(),
                'incidentTypes'  => IncidentType::all(),
                'emergencyTypes' => EmergencyType::all(),
                'areas'          => Area::all(),
                'districts'      => District::all(),
                'urban_objects'  => UrbanObject::all(),
                'emergency_types' => EmergencyType::all(),
            ]

        ];
    }
}
