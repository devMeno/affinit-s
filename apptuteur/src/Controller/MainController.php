<?php
// src/Controller/MainController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class MainController extends AbstractController
{
   #[Route('/index')]
   public function index(): Response
   {
      return new Response(
         '<html><body>Votre première page</body></html>'
      );
   }

   #[Route('/bonjour/{nom}', name: 'bonjour', defaults: ['nom' => 'Inconnu'])]
   public function indexbis(string $nom): Response
   {
      return $this->render('main/bonjour.html.twig', [
         'nom' => $nom,
      ]);
   }

   //#[Route('/calcul/{number}', requirements: ['number' => '[1-9]?[0-9]|100'])]
   public function indexter(int $number): Response
   {
      //$request = Request::createFromGlobals();
      //$number = $request->query->get('number', 0);
      return new Response(
         "<html><body>Calcul $number</body></html>"
      );
   }
}
