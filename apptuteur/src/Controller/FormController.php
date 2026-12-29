<?php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{
   private const CIVILITES = [
      'M' => 'M.',
      'Mme' => 'Mme',
   ];

   private const SECTEURS = [
      'banque-assurance' => 'Banque / Assurance',
      'industrie' => 'Industrie',
      'sante' => 'Santé',
      'services_numeriques' => 'Services numériques',
      'administration' => 'Administration',
   ];

   private const COMPETENCES = TuteurProvider::COMPETENCES;

   private const LANGUES = [
      'fr' => 'Français',
      'en' => 'Anglais',
      'es' => 'Espagnol',
      'de' => 'Allemand',
      'br' => 'Breton',
   ];

   #[Route('/tuteur/nouveau', name: 'tuteur_nouveau', methods: ['GET'])]
   public function nouveau(): Response
   {
      return $this->afficherFormulaire([], []);
   }

   #[Route('/search_tuteur', name: 'rechercher_tuteur', methods: ['GET'])]
   public function rechercher(): Response
   {
      return new Response($this->formulaireRecherche());
   }

   #[Route('/search_tuteur/verify', name: 'verify_tuteur', methods: ['GET'])]
   public function verify(Request $request): Response
   {
      $tuteurs = [
         [
            'nom' => 'Johnson',
            'prenom' => 'Paul',
            'competences' => ['java', 'devops'],
            'langues' => ['fr', 'en'],
         ],
         [
            'nom' => 'Walberg',
            'prenom' => 'Mark',
            'competences' => ['web', 'cyber'],
            'langues' => ['en'],
         ],
         [
            'nom' => 'Le Gall',
            'prenom' => 'Maëlle',
            'competences' => ['data', 'java', 'cyber'],
            'langues' => ['fr', 'br', 'en'],
         ],
      ];
      $criteres = $request->query->all();
      $nomRecherche = trim($this->valeurTexte($criteres, 'nom'));
      $competencesRecherche = is_array($criteres['competences'] ?? null)
         ? array_values(array_filter(
            $criteres['competences'],
            fn ($code): bool => is_string($code) && array_key_exists($code, self::COMPETENCES)
         ))
         : [];
      $languesRecherche = is_array($criteres['langues'] ?? null)
         ? array_values(array_filter(
            $criteres['langues'],
            fn ($code): bool => is_string($code) && array_key_exists($code, self::LANGUES)
         ))
         : [];

      $resultats = [];
      foreach ($tuteurs as $tuteur) {
         if ($nomRecherche !== '' && stripos($tuteur['nom'], $nomRecherche) === false) {
            continue;
         }
         if (array_diff($competencesRecherche, $tuteur['competences']) !== []) {
            continue;
         }
         if ($languesRecherche !== [] && array_intersect($languesRecherche, $tuteur['langues']) === []) {
            continue;
         }
         $resultats[] = $tuteur;
      }

      if ($resultats === []) {
         $htmlResultats = '<p class="aucun-resultat">Aucun tuteur ne correspond aux critères saisis.</p>';
      } else {
         $lignes = '';
         foreach ($resultats as $tuteur) {
            $competences = array_map(
               fn (string $code): string => self::COMPETENCES[$code],
               $tuteur['competences']
            );
            $langues = array_map(
               fn (string $code): string => self::LANGUES[$code],
               $tuteur['langues']
            );
            $lignes .= '<tr><td>' . self::echapper($tuteur['nom']) . '</td><td>'
               . self::echapper($tuteur['prenom']) . '</td><td>'
               . self::echapper(implode(', ', $competences)) . '</td><td>'
               . self::echapper(implode(', ', $langues)) . '</td></tr>';
         }
         $htmlResultats = '<h2>Résultats</h2><table><thead><tr><th>Nom</th><th>Prénom</th>'
            . '<th>Compétences</th><th>Langues</th></tr></thead><tbody>'
            . $lignes . '</tbody></table>';
      }

      return new Response($this->formulaireRecherche($criteres, $htmlResultats));
   }

   #[Route('/tuteur/enregistrer', name: 'tuteur_enregistrer', methods: ['POST'])]
   public function enregistrer(Request $request): Response
   {
      $donnees = $request->request->all();
      $valeurs = $donnees;
      foreach ([
         'nom',
         'prenom',
         'email',
         'civilite',
         'secteur',
         'nombre_stagiaires',
         'date_disponibilite',
         'commentaires',
      ] as $cle) {
         $valeurs[$cle] = $this->valeurTexte($donnees, $cle);
      }
      foreach (['competences', 'langues'] as $cle) {
         $valeurs[$cle] = is_array($donnees[$cle] ?? null)
            ? array_values(array_filter($donnees[$cle], 'is_string'))
            : [];
      }

      $nom = trim($this->valeurTexte($donnees, 'nom'));
      $prenom = trim($this->valeurTexte($donnees, 'prenom'));
      $email = $this->valeurTexte($donnees, 'email');
      $civilite = $this->valeurTexte($donnees, 'civilite');
      $secteur = $this->valeurTexte($donnees, 'secteur');
      $competences = is_array($donnees['competences'] ?? null) ? $donnees['competences'] : [];
      $langues = is_array($donnees['langues'] ?? null) ? $donnees['langues'] : [];
      $nombreStagiaires = filter_var(
         $this->valeurTexte($donnees, 'nombre_stagiaires'),
         FILTER_VALIDATE_INT
      );
      $erreurs = [];

      if ($nom === '') {
         $erreurs[] = 'Le nom est obligatoire.';
      }
      if ($prenom === '') {
         $erreurs[] = 'Le prénom est obligatoire.';
      }
      if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
         $erreurs[] = 'L’adresse email est invalide.';
      }
      if (!array_key_exists($civilite, self::CIVILITES)) {
         $erreurs[] = 'La civilité sélectionnée est invalide.';
      }
      if (!array_key_exists($secteur, self::SECTEURS)) {
         $erreurs[] = 'Le secteur sélectionné est invalide.';
      }
      if ($competences === []) {
         $erreurs[] = 'Sélectionnez au moins une compétence.';
      }
      if (array_filter(
         $competences,
         fn ($competence): bool => !is_string($competence)
            || !array_key_exists($competence, self::COMPETENCES)
      ) !== []) {
         $erreurs[] = 'Une ou plusieurs compétences sélectionnées sont invalides.';
      }
      if (array_filter(
         $langues,
         fn ($langue): bool => !is_string($langue) || !array_key_exists($langue, self::LANGUES)
      ) !== []) {
         $erreurs[] = 'Une ou plusieurs langues sélectionnées sont invalides.';
      }
      if ($nombreStagiaires === false || $nombreStagiaires < 1 || $nombreStagiaires > 5) {
         $erreurs[] = 'Le nombre de stagiaires doit être un entier compris entre 1 et 5.';
      }

      if ($erreurs !== []) {
         return $this->afficherFormulaire($valeurs, $erreurs, Response::HTTP_BAD_REQUEST);
      }

      $this->addFlash('success', "Le tuteur $prenom $nom a bien été enregistré.");

      return $this->redirectToRoute('tuteur_index');
   }

   private function afficherFormulaire(
      array $valeurs,
      array $erreurs,
      int $status = Response::HTTP_OK
   ): Response {
      return $this->render('form/nouveau.html.twig', [
         'valeurs' => $valeurs,
         'erreurs' => $erreurs,
         'civilites' => self::CIVILITES,
         'secteurs' => self::SECTEURS,
         'competences' => self::COMPETENCES,
         'langues' => self::LANGUES,
      ], new Response(status: $status));
   }

   private function formulaireRecherche(array $valeurs = [], string $htmlResultats = ''): string
   {
      $competencesSelectionnees = is_array($valeurs['competences'] ?? null)
         ? $valeurs['competences']
         : [];
      $languesSelectionnees = is_array($valeurs['langues'] ?? null)
         ? $valeurs['langues']
         : [];

      $casesCompetences = '';
      foreach (self::COMPETENCES as $code => $libelle) {
         $coche = in_array($code, $competencesSelectionnees, true) ? ' checked' : '';
         $casesCompetences .= '<label><input type="checkbox" name="competences[]" value="'
            . self::echapper($code) . '"' . $coche . '> ' . self::echapper($libelle) . '</label>';
      }

      $optionsLangues = '';
      foreach (self::LANGUES as $code => $libelle) {
         $selectionne = in_array($code, $languesSelectionnees, true) ? ' selected' : '';
         $optionsLangues .= '<option value="' . self::echapper($code) . '"' . $selectionne . '>'
            . self::echapper($libelle) . '</option>';
      }

      return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
         . '<title>Recherche de tuteurs</title>' . self::styles() . '</head><body>'
         . '<main><h1>Recherche de tuteurs</h1>'
         . '<form class="recherche-form" action="/search_tuteur/verify" method="get">'
         . '<div class="champ"><label for="nom">Nom</label>'
         . '<input type="text" name="nom" id="nom" value="'
         . self::echapper($this->valeurTexte($valeurs, 'nom')) . '"></div>'
         . '<fieldset><legend>Compétences</legend><div class="options">'
         . $casesCompetences . '</div></fieldset>'
         . '<div class="champ"><label for="langues">Langues</label>'
         . '<select name="langues[]" id="langues" multiple size="5">'
         . $optionsLangues . '</select></div>'
         . '<button type="submit">Rechercher</button></form>'
         . $htmlResultats . '</main></body></html>';
   }

   private function valeurTexte(array $valeurs, string $cle): string
   {
      $valeur = $valeurs[$cle] ?? '';
      return is_scalar($valeur) ? (string) $valeur : '';
   }

   private static function echapper(string $valeur): string
   {
      return htmlspecialchars($valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
   }

   private static function styles(): string
   {
      return <<<HTML
      <style>
         body { max-width: 900px; margin: 2rem auto; padding: 0 1rem; font-family: system-ui, sans-serif; }
         .recherche-form { display: grid; gap: 1rem; max-width: 40rem; }
         .champ { display: grid; grid-template-columns: 10rem minmax(0, 1fr); gap: .75rem; }
         .options { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .5rem; }
         .erreurs, .aucun-resultat { color: #a00000; background: #fff0f0; padding: .75rem 1rem; }
         table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
         th, td { border: 1px solid #bbb; padding: .65rem; text-align: left; }
      </style>
      HTML;
   }
}
