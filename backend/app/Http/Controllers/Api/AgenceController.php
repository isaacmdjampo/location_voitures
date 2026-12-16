<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgenceResource;
use App\Models\Agence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AgenceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AgenceResource::collection(
            Agence::actives()
                ->withCount(['vehicules' => fn (Builder $v) => $v->enLigne()])
                ->orderByRaw("FIELD(type, 'agence', 'aeroport', 'point_relais')")
                ->orderBy('nom')
                ->get()
        );
    }

    public function show(Agence $agence): AgenceResource
    {
        abort_unless($agence->actif, 404);

        return new AgenceResource($agence->loadCount(['vehicules' => fn (Builder $v) => $v->enLigne()]));
    }
}
