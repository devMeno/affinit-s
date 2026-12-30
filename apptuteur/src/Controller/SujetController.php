<?php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SujetController extends AbstractController
{
   #[Route('/sujets', name: 'sujet_index', methods: ['GET'])]
   public function index(Request $request, TuteurProvider $provider): Response
   {
      $tuteurs = $provider->findAll();
      $entreprises = array_values(array_unique(array_column($tuteurs, 'entreprise')));
      sort($entreprises, SORT_NATURAL | SORT_FLAG_CASE);

      $entreprise = $request->query->get('entreprise', '');
      if (!is_string($entreprise) || !in_array($entreprise, $entreprises, true)) {
         $entreprise = '';
      }

      $sujets = [];
      foreach ($tuteurs as $tuteur) {
         if ($entreprise !== '' && $tuteur['entreprise'] !== $entreprise) {
            continue;
         }

         foreach ($tuteur['etudiants'] as $etudiant) {
            $sujets[] = [
               'sujet' => $etudiant['sujet'],
               'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
               'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
               'entreprise' => $tuteur['entreprise'],
               'tuteur_id' => $tuteur['id'],
            ];
         }
      }

      usort($sujets, static fn (array $a, array $b): int => $a['sujet'] <=> $b['sujet']);

      return $this->render('sujet/index.html.twig', [
         'sujets' => $sujets,
         'entreprises' => $entreprises,
         'entreprise' => $entreprise,
      ]);
   }
}
