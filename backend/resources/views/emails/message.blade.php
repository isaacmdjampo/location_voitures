@php
    // Couleurs Locavia en hexadécimal (les clients e-mail ne lisent ni oklch ni les variables CSS).
    $c = ['fond' => '#F4F1EA', 'carte' => '#FFFFFF', 'encre' => '#161B26', 'texte' => '#2A303C', 'doux' => '#646B78',
          'ligne' => '#E6E1D6', 'ambre' => '#F2A93B', 'ambreEncre' => '#2B1D07', 'ambreTexte' => '#9A520B', 'creme' => '#F7F3EA'];
    $tons = ['ambre' => ['#FFF6E6', '#F2C77E', '#7A4508'], 'vert' => ['#EAF7EE', '#9AD3AC', '#1E5B33'], 'rouge' => ['#FDECEC', '#F0A8A8', '#8A1F1F']];
    $police = "font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $titre }}</title>
<style>
  @media (max-width: 620px) {
    .conteneur { width: 100% !important; }
    .pad { padding-left: 22px !important; padding-right: 22px !important; }
    .col { display: block !important; width: 100% !important; }
    .photo { width: 100% !important; height: auto !important; }
    h1 { font-size: 26px !important; }
  }
  a { color: {{ $c['ambreTexte'] }}; }
</style>
</head>
<body style="margin:0;padding:0;background:{{ $c['fond'] }};{{ $police }}">
{{-- Texte d'aperçu affiché dans la boîte de réception, invisible dans le message --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}&#8199;&#65279;&#847;&#8199;&#65279;&#847;&#8199;&#65279;&#847;&#8199;&#65279;&#847;</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $c['fond'] }};">
<tr><td align="center" style="padding:28px 12px;">
<table role="presentation" class="conteneur" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  {{-- En-tête --}}
  <tr><td class="pad" style="padding:6px 36px 22px;">
    <a href="{{ $contact['site'] }}" style="text-decoration:none;font-size:26px;font-weight:800;letter-spacing:-0.5px;color:{{ $c['encre'] }};{{ $police }}">Loca<span style="color:{{ $c['ambreTexte'] }};">via</span></a>
  </td></tr>

  <tr><td style="background:{{ $c['carte'] }};border-radius:22px;border:1px solid {{ $c['ligne'] }};">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">

    {{-- Titre --}}
    <tr><td class="pad" style="padding:38px 40px 8px;">
      @if ($eyebrow)
        <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:{{ $c['ambreTexte'] }};">{{ $eyebrow }}</p>
      @endif
      <h1 style="margin:0;font-size:30px;line-height:1.15;font-weight:700;letter-spacing:-0.5px;color:{{ $c['encre'] }};">{{ $titre }}</h1>
    </td></tr>

    {{-- Introduction --}}
    <tr><td class="pad" style="padding:16px 40px 4px;">
      @foreach ($intro as $paragraphe)
        <p style="margin:0 0 12px;font-size:16px;line-height:1.6;color:{{ $c['texte'] }};">{{ $paragraphe }}</p>
      @endforeach
    </td></tr>

    @if ($alerte)
      @php [$fondA, $bordA, $texteA] = $tons[$alerte['ton']] ?? $tons['ambre']; @endphp
      <tr><td class="pad" style="padding:8px 40px 4px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
          <td style="padding:14px 18px;background:{{ $fondA }};border:1px solid {{ $bordA }};border-radius:14px;font-size:15px;line-height:1.5;font-weight:600;color:{{ $texteA }};">{{ $alerte['texte'] }}</td>
        </tr></table>
      </td></tr>
    @endif

    {{-- Bouton principal (lien « bulletproof » : un tableau, lisible même sans CSS) --}}
    @if ($bouton)
      <tr><td class="pad" style="padding:22px 40px 6px;">
        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
          <td align="center" bgcolor="{{ $c['ambre'] }}" style="border-radius:999px;">
            <a href="{{ $bouton['url'] }}" style="display:inline-block;padding:16px 32px;font-size:16px;font-weight:700;color:{{ $c['ambreEncre'] }};text-decoration:none;border-radius:999px;{{ $police }}">{{ $bouton['libelle'] }}&nbsp;&rarr;</a>
          </td>
        </tr></table>
        @if ($lien_secondaire)
          <p style="margin:14px 0 0;font-size:14px;"><a href="{{ $lien_secondaire['url'] }}" style="color:{{ $c['ambreTexte'] }};font-weight:600;">{{ $lien_secondaire['libelle'] }}</a></p>
        @endif
      </td></tr>
    @endif

    {{-- Récapitulatif de la réservation --}}
    @if ($recap)
      <tr><td class="pad" style="padding:26px 40px 6px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $c['creme'] }};border-radius:18px;">
          @if ($recap['photo'])
            <tr><td style="padding:0;"><img class="photo" src="{{ $recap['photo'] }}" width="518" alt="{{ $recap['vehicule'] }}" style="display:block;width:100%;max-width:518px;height:auto;border-radius:18px 18px 0 0;border:0;"></td></tr>
          @endif
          <tr><td style="padding:20px 22px 6px;">
            <p style="margin:0;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:{{ $c['doux'] }};">Référence <strong style="color:{{ $c['encre'] }};letter-spacing:2px;">{{ $recap['reference'] }}</strong></p>
            <p style="margin:6px 0 0;font-size:20px;font-weight:700;color:{{ $c['encre'] }};">{{ $recap['vehicule'] }}@if ($recap['categorie'])<span style="font-size:14px;font-weight:400;color:{{ $c['doux'] }};"> · {{ $recap['categorie'] }}</span>@endif</p>
          </td></tr>
          <tr><td style="padding:10px 22px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td class="col" width="50%" valign="top" style="padding:6px 10px 6px 0;">
                  <p style="margin:0;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:{{ $c['doux'] }};">Départ</p>
                  <p style="margin:4px 0 0;font-size:15px;font-weight:600;color:{{ $c['encre'] }};">{{ $recap['debut'] }}</p>
                  <p style="margin:2px 0 0;font-size:13px;line-height:1.45;color:{{ $c['texte'] }};">{{ $recap['depart'] }}</p>
                </td>
                <td class="col" width="50%" valign="top" style="padding:6px 0;">
                  <p style="margin:0;font-size:12px;text-transform:uppercase;letter-spacing:1px;color:{{ $c['doux'] }};">Retour</p>
                  <p style="margin:4px 0 0;font-size:15px;font-weight:600;color:{{ $c['encre'] }};">{{ $recap['fin'] }}</p>
                  <p style="margin:2px 0 0;font-size:13px;line-height:1.45;color:{{ $c['texte'] }};">{{ $recap['retour'] }}</p>
                </td>
              </tr>
            </table>
          </td></tr>
          @if ($recap['options'])
            <tr><td style="padding:2px 22px 8px;font-size:13px;line-height:1.5;color:{{ $c['texte'] }};"><strong>Inclus :</strong> {{ implode(' · ', $recap['options']) }}</td></tr>
          @endif
          <tr><td style="padding:8px 22px 20px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:1px solid {{ $c['ligne'] }};">
              <tr>
                <td style="padding-top:14px;font-size:14px;color:{{ $c['doux'] }};">{{ $recap['paye'] ? 'Total payé' : 'Total à régler' }} · {{ $recap['duree'] }}</td>
                <td align="right" style="padding-top:14px;">
                  <span style="font-size:22px;font-weight:800;color:{{ $c['encre'] }};white-space:nowrap;">{{ $recap['total'] }}</span><br>
                  <span style="font-size:12px;color:{{ $c['doux'] }};">≈ {{ $recap['total_eur'] }}</span>
                </td>
              </tr>
              @if ($recap['caution'])
                <tr><td colspan="2" style="padding-top:8px;font-size:12px;color:{{ $c['doux'] }};">Caution : {{ $recap['caution'] }}, bloquée au départ et restituée au retour (non encaissée).</td></tr>
              @endif
            </table>
          </td></tr>
        </table>
      </td></tr>
    @endif

    {{-- Liste de réservations (e-mail « Retrouver mes réservations ») --}}
    @if ($reservations)
      <tr><td class="pad" style="padding:18px 40px 6px;">
        @foreach ($reservations as $ligne)
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 10px;border:1px solid {{ $c['ligne'] }};border-radius:14px;">
            <tr>
              <td style="padding:14px 16px;">
                <p style="margin:0;font-size:13px;letter-spacing:1.5px;font-weight:700;color:{{ $c['encre'] }};">{{ $ligne['reference'] }} <span style="font-weight:400;letter-spacing:0;color:{{ $c['doux'] }};">· {{ $ligne['statut'] }}</span></p>
                <p style="margin:4px 0 0;font-size:15px;font-weight:600;color:{{ $c['encre'] }};">{{ $ligne['vehicule'] }}</p>
                <p style="margin:2px 0 0;font-size:13px;color:{{ $c['texte'] }};">{{ $ligne['dates'] }}</p>
              </td>
              <td align="right" style="padding:14px 16px;white-space:nowrap;"><a href="{{ $ligne['url'] }}" style="font-size:14px;font-weight:700;color:{{ $c['ambreTexte'] }};">Ouvrir&nbsp;&rarr;</a></td>
            </tr>
          </table>
        @endforeach
      </td></tr>
    @endif

    {{-- Blocs d'information --}}
    @foreach ($blocs as $bloc)
      <tr><td class="pad" style="padding:18px 40px 0;">
        <p style="margin:0 0 6px;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:{{ $c['encre'] }};">{{ $bloc['titre'] }}</p>
        @foreach ($bloc['lignes'] as $l)
          @if (str_starts_with($l, 'Itinéraire : '))
            <p style="margin:0 0 4px;font-size:15px;line-height:1.55;color:{{ $c['texte'] }};"><a href="{{ substr($l, strlen('Itinéraire : ')) }}" style="color:{{ $c['ambreTexte'] }};font-weight:600;">Ouvrir l'itinéraire dans Google Maps</a></p>
          @else
            <p style="margin:0 0 4px;font-size:15px;line-height:1.55;color:{{ $c['texte'] }};">@if ($bloc['puces'] ?? false)<span style="color:{{ $c['ambreTexte'] }};">&#10003;</span>&nbsp; @endif{{ $l }}</p>
          @endif
        @endforeach
      </td></tr>
    @endforeach

    @if ($note)
      <tr><td class="pad" style="padding:22px 40px 0;"><p style="margin:0;font-size:13px;line-height:1.55;color:{{ $c['doux'] }};">{{ $note }}</p></td></tr>
    @endif

    @if ($demo)
      <tr><td class="pad" style="padding:16px 40px 0;"><p style="margin:0;padding:10px 14px;border:1px dashed {{ $c['ambre'] }};border-radius:10px;font-size:12px;color:{{ $c['ambreTexte'] }};">Mode démonstration : les paiements sont simulés, aucun montant réel n'est débité.</p></td></tr>
    @endif

    <tr><td style="padding:0 0 36px;"></td></tr>
  </table>
  </td></tr>

  {{-- Pied de message --}}
  <tr><td class="pad" style="padding:24px 36px 8px;font-size:13px;line-height:1.6;color:{{ $c['doux'] }};">
    <p style="margin:0 0 6px;"><strong style="color:{{ $c['encre'] }};">Locavia</strong> · Location de voitures à Abidjan, Côte d'Ivoire</p>
    <p style="margin:0 0 6px;">
      {{ $contact['telephone'] }}@if ($contact['whatsapp']) · WhatsApp {{ $contact['whatsapp'] }}@endif · <a href="mailto:{{ $contact['email'] }}" style="color:{{ $c['doux'] }};">{{ $contact['email'] }}</a>
    </p>
    <p style="margin:0;font-size:12px;">Vous recevez cet e-mail suite à une réservation faite avec cette adresse sur <a href="{{ $contact['site'] }}" style="color:{{ $c['doux'] }};">Locavia</a>. Ce n'est pas vous ? Répondez à ce message, nous nous en occupons.</p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
