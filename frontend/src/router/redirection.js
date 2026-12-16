/**
 * Adresse de retour après connexion. On n'accepte qu'un chemin interne (« /… »)
 * pour qu'un lien piégé ne puisse pas renvoyer vers un autre site.
 */
export function redirectionSure(cible, defaut = "/compte") {
  return typeof cible === "string" && cible.startsWith("/") && !cible.startsWith("//") ? cible : defaut;
}
