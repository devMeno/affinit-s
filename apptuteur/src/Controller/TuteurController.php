<?php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
   #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
   public function index(Request $request, TuteurProvider $provider): Response
   {
      $sort = $request->query->get('sort', 'nom');
      if (!is_string($sort) || !in_array($sort, ['nom', 'entreprise', 'etudiants'], true)) {
         $sort = 'nom';
      }

      $dir = $request->query->get('dir', 'asc');
      if (!is_string($dir) || !in_array($dir, ['asc', 'desc'], true)) {
         $dir = 'asc';
      }

      $tuteurs = $provider->findAll();
      usort($tuteurs, static function (array $a, array $b) use ($sort, $dir): int {
         $comparaison = match ($sort) {
            'entreprise' => strcasecmp($a['entreprise'], $b['entreprise']),
            'etudiants' => count($a['etudiants']) <=> count($b['etudiants']),
            default => strcasecmp($a['nom'], $b['nom']),
         };

         return $dir === 'desc' ? -$comparaison : $comparaison;
      });

      $vue = $request->query->get('vue') === 'cartes' ? 'cartes' : 'tableau';

      return $this->render('tuteur/index.html.twig', [
         'tuteurs' => $tuteurs,
         'sort' => $sort,
         'dir' => $dir,
         'vue' => $vue,
         'competences_libelles' => TuteurProvider::COMPETENCES,
      ]);
   }

   #[Route('/tuteurs/{id}', name: 'tuteur_show', requirements: ['id' => '\d+'], methods: ['GET'])]
   public function show(int $id, TuteurProvider $provider): Response
   {
      $tuteur = $provider->find($id);
      if ($tuteur === null) {
         throw $this->createNotFoundException('Tuteur introuvable');
      }

      return $this->render('tuteur/show.html.twig', [
         'tuteur' => $tuteur,
         'competences_libelles' => TuteurProvider::COMPETENCES,
      ]);
   }
}
