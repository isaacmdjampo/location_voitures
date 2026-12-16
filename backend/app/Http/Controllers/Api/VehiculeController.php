<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogueRequest;
use App\Http\Requests\PeriodeRequest;
use App\Http\Resources\VehiculeDetailResource;
use App\Http\Resources\VehiculeResource;
use App\Models\Categorie;
use App\Models\Equipement;
use App\Models\Vehicule;
use App\Services\DisponibiliteService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VehiculeController extends Controller
{
    public function __construct(private DisponibiliteService $disponibilite) {}

    /** Catalogue : filtres, tri, pagination et, si des dates sont données, seulement les véhicules libres. */
    public function index(CatalogueRequest $request): AnonymousResourceCollection
    {
        $query = $this->requeteDeBase();
        $periode = null;

        if ($request->filled('q')) {
            $mots = $request->validated('q');
            $query->where(fn (Builder $q) => $q
                ->where('marque', 'like', "%{$mots}%")
                ->orWhere('modele', 'like', "%{$mots}%")
                ->orWhereRaw("CONCAT(marque, ' ', modele) LIKE ?", ["%{$mots}%"]));
        }
        if ($categories = $request->liste('categorie')) {
            $query->whereHas('categorie', fn (Builder $c) => $c->whereIn('slug', $categories));
        }
        if ($carburants = $request->liste('carburant')) {
            $query->whereIn('carburant', $carburants);
        }
        if ($request->filled('transmission')) {
            $query->where('transmission', $request->validated('transmission'));
        }
        foreach ($request->liste('equipements') as $slug) {
            $query->whereHas('equipements', fn (Builder $e) => $e->where('slug', $slug));
        }
        if ($request->filled('places_min')) {
            $query->where('places', '>=', (int) $request->validated('places_min'));
        }
        if ($request->filled('prix_min')) {
            $query->where('prix_jour', '>=', (int) $request->validated('prix_min'));
        }
        if ($request->filled('prix_max')) {
            $query->where('prix_jour', '<=', (int) $request->validated('prix_max'));
        }
        if ($request->filled('agence')) {
            $query->where('agence_id', (int) $request->validated('agence'));
        }
        if ($request->boolean('chauffeur')) {
            $query->where('chauffeur_disponible', true);
        }

        if ($request->filled('debut')) {
            [$debut, $fin] = $this->periodeValide($request->validated('debut'), $request->validated('fin'));
            [$d, $f] = $this->disponibilite->periodeAvecBattement($debut, $fin);
            $query->libresEntre($d, $f);
            $periode = [
                'debut' => $debut->toIso8601String(),
                'fin' => $fin->toIso8601String(),
                'mode' => $this->disponibilite->modePour($debut)->value,
            ];
        }

        match ($request->validated('tri') ?? 'recommande') {
            'prix_asc' => $query->orderBy('prix_jour'),
            'prix_desc' => $query->orderByDesc('prix_jour'),
            'recent' => $query->orderByDesc('annee')->orderBy('prix_jour'),
            'populaire' => $query->withCount('reservations')->orderByDesc('reservations_count')->orderBy('prix_jour'),
            'note' => $query->orderByDesc('note_moyenne')->orderByDesc('nb_avis'),
            default => $query->orderByDesc('mise_en_avant')->orderBy('prix_jour'),
        };
        $query->orderBy('id');

        return VehiculeResource::collection(
            $query->paginate((int) ($request->validated('par_page') ?? 12))->withQueryString()
        )->additional(['periode' => $periode]);
    }

    /** Valeurs possibles des filtres, pour construire l'interface du catalogue. */
    public function filtres(): JsonResponse
    {
        $enLigne = Vehicule::query()->enLigne();

        return response()->json([
            'categories' => Categorie::orderBy('ordre')
                ->withCount(['vehicules' => fn (Builder $v) => $v->enLigne()])
                ->get(['id', 'nom', 'slug', 'description'])
                ->map(fn ($c) => ['nom' => $c->nom, 'slug' => $c->slug, 'description' => $c->description, 'nb' => $c->vehicules_count]),
            'marques' => (clone $enLigne)->distinct()->orderBy('marque')->pluck('marque'),
            'carburants' => (clone $enLigne)->distinct()->orderBy('carburant')->pluck('carburant'),
            'transmissions' => (clone $enLigne)->distinct()->orderBy('transmission')->pluck('transmission'),
            'places' => (clone $enLigne)->distinct()->orderBy('places')->pluck('places'),
            'prix' => ['min' => (clone $enLigne)->min('prix_jour') ?? 0, 'max' => (clone $enLigne)->max('prix_jour') ?? 0],
            'equipements' => Equipement::withCount(['vehicules' => fn (Builder $v) => $v->enLigne()])
                ->orderByDesc('vehicules_count')->orderBy('nom')->limit(20)->get()
                ->filter(fn ($e) => $e->vehicules_count > 0)->values()
                ->map(fn ($e) => ['nom' => $e->nom, 'slug' => $e->slug, 'nb' => $e->vehicules_count]),
        ]);
    }

    /** Fiche complète : photos, équipements, agence, avis publiés et véhicules similaires. */
    public function show(Vehicule $vehicule): VehiculeDetailResource
    {
        abort_unless($vehicule->actif, 404);

        $vehicule->load([
            'categorie', 'agence', 'photos', 'equipements', 'photoPrincipale',
            'avis' => fn ($a) => $a->publies()->latest()->limit(6),
        ])->loadAvg(['avis as note_moyenne' => fn ($a) => $a->publies()], 'note')
            ->loadCount(['avis as nb_avis' => fn ($a) => $a->publies()]);

        $similaires = $this->requeteDeBase()
            ->where('categorie_id', $vehicule->categorie_id)
            ->whereKeyNot($vehicule->id)
            ->orderByRaw('ABS(CAST(prix_jour AS SIGNED) - ?)', [$vehicule->prix_jour])
            ->limit(3)->get();

        return (new VehiculeDetailResource($vehicule))->additional([
            'similaires' => VehiculeResource::collection($similaires),
        ]);
    }

    /** Disponibilité d'un véhicule : réponse oui/non pour une période, et calendrier des 90 prochains jours. */
    public function disponibilite(PeriodeRequest $request, Vehicule $vehicule): JsonResponse
    {
        abort_unless($vehicule->actif, 404);

        $reponse = [
            'vehicule' => $vehicule->slug,
            'periodes_occupees' => $this->disponibilite->periodesOccupees($vehicule, now()->startOfDay(), now()->addDays(90)),
            'battement_heures' => $this->disponibilite->battementHeures(),
        ];

        if ($request->filled('debut')) {
            [$debut, $fin] = $this->periodeValide($request->validated('debut'), $request->validated('fin'));
            $libre = $vehicule->statut->value === 'disponible' && $this->disponibilite->estLibre($vehicule, $debut, $fin);
            $reponse += [
                'debut' => $debut->toIso8601String(),
                'fin' => $fin->toIso8601String(),
                'mode' => $this->disponibilite->modePour($debut)->value,
                'disponible' => $libre,
                'message' => $libre
                    ? 'Ce véhicule est disponible sur cette période.'
                    : ($vehicule->statut->value !== 'disponible'
                        ? 'Ce véhicule est momentanément indisponible ('.mb_strtolower($vehicule->statut->libelle()).').'
                        : 'Ce véhicule est déjà réservé sur une partie de cette période.'),
            ];
        }

        return response()->json($reponse);
    }

    private function requeteDeBase(): Builder
    {
        return Vehicule::query()->enLigne()
            ->with(['categorie', 'photoPrincipale', 'agence', 'equipements'])
            ->withAvg(['avis as note_moyenne' => fn (Builder $a) => $a->publies()], 'note')
            ->withCount(['avis as nb_avis' => fn (Builder $a) => $a->publies()]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodeValide(string $debut, string $fin): array
    {
        $d = Carbon::parse($debut);
        $f = Carbon::parse($fin);
        if ($erreurs = $this->disponibilite->erreursPeriode($d, $f)) {
            throw ValidationException::withMessages($erreurs);
        }

        return [$d, $f];
    }
}
