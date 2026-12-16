{!! strtoupper($titre) !!}

@foreach ($intro as $paragraphe)
{!! $paragraphe !!}

@endforeach
@if ($alerte)
>> {!! $alerte['texte'] !!}

@endif
@if ($bouton)
{!! $bouton['libelle'] !!} : {!! $bouton['url'] !!}
@if ($lien_secondaire)
{!! $lien_secondaire['libelle'] !!} : {!! $lien_secondaire['url'] !!}
@endif

@endif
@if ($recap)
----------------------------------------
Référence {!! $recap['reference'] !!} · {!! $recap['vehicule'] !!}
Départ : {!! $recap['debut'] !!} — {!! $recap['depart'] !!}
Retour : {!! $recap['fin'] !!} — {!! $recap['retour'] !!}
@if ($recap['options'])
Inclus : {!! implode(' · ', $recap['options']) !!}
@endif
{!! $recap['paye'] ? 'Total payé' : 'Total à régler' !!} ({!! $recap['duree'] !!}) : {!! $recap['total'] !!} (≈ {!! $recap['total_eur'] !!})
@if ($recap['caution'])
Caution : {!! $recap['caution'] !!}, restituée au retour.
@endif
----------------------------------------

@endif
@foreach ($reservations as $ligne)
- {!! $ligne['reference'] !!} · {!! $ligne['vehicule'] !!} · {!! $ligne['dates'] !!} ({!! $ligne['statut'] !!})
  {!! $ligne['url'] !!}
@endforeach
@foreach ($blocs as $bloc)
{!! strtoupper($bloc['titre']) !!}
@foreach ($bloc['lignes'] as $l)
{!! ($bloc['puces'] ?? false) ? '- ' : '' !!}{!! $l !!}
@endforeach

@endforeach
@if ($note)
{!! $note !!}

@endif
@if ($demo)
Mode démonstration : les paiements sont simulés, aucun montant réel n'est débité.

@endif
--
Locavia · Location de voitures à Abidjan, Côte d'Ivoire
{!! $contact['telephone'] !!} · {!! $contact['email'] !!}
{!! $contact['site'] !!}
