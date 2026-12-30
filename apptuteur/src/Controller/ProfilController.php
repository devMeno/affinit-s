<?php

namespace App\Controller;

use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Profil;
use App\Repository\CoeurRepository;

class ProfilController extends AbstractController
{
   #[Route('/profils', name: 'profil_index', methods: ['GET'])]
   public function index(Request $request, ProfilRepository $repo): Response
   {
      $ville = $request->query->get('ville', '');
      $pseudo = $request->query->get('pseudo', '');
      $ville = \is_string($ville) ? trim($ville) : '';
      $pseudo = \is_string($pseudo) ? trim($pseudo) : '';

      return $this->render('profil/index.html.twig', [
         'profils' => $repo->rechercher($ville, $pseudo),
         'ville' => $ville,
         'pseudo' => $pseudo,
      ]);
   }

   #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
   public function decouvrir(
      Request $request,
      ProfilRepository $repo,
      CoeurRepository $coeurRepo
   ): Response {
      $moi = $this->profilCourant($request, $repo);
      if ($moi === null) {
         $this->addFlash('success', "Choisissez d'abord un profil");

         return $this->redirectToRoute('demo_connexion');
      }

      $ville = $request->query->get('ville', '');
      $ville = \is_string($ville) ? trim($ville) : '';

      $ageMinValeur = $request->query->get('ageMin', '');
      $ageMinValeur = \is_string($ageMinValeur) ? trim($ageMinValeur) : '';
      $ageMin = ctype_digit($ageMinValeur) ? (int) $ageMinValeur : null;

      $ageMaxValeur = $request->query->get('ageMax', '');
      $ageMaxValeur = \is_string($ageMaxValeur) ? trim($ageMaxValeur) : '';
      $ageMax = ctype_digit($ageMaxValeur) ? (int) $ageMaxValeur : null;

      $erreur = null;
      $profils = [];
      if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
         $erreur = "L'âge minimum ne peut pas dépasser l'âge maximum.";
      } else {
         $exclus = [$moi->getId()];
         foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
         }

         $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
      }

      return $this->render('profil/decouvrir.html.twig', [
         'profils' => $profils,
         'ville' => $ville,
         'ageMin' => $ageMinValeur,
         'ageMax' => $ageMaxValeur,
         'erreur' => $erreur,
         'coeurAction' => 'send',
      ]);
   }

   #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
   public function show(
      int $id,
      Request $request,
      ProfilRepository $repo,
      CoeurRepository $coeurRepo
   ): Response
   {
      $profil = $repo->find($id);
      if ($profil === null) {
         throw $this->createNotFoundException('Profil introuvable');
      }

      $moi = $this->profilCourant($request, $repo);
      $coeurEnvoye = $moi !== null
         ? $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil])
         : null;
      $recu = $moi !== null
         && $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]) !== null;
      $envoye = $coeurEnvoye !== null;
      $coeurAction = null;
      if ($moi !== null && $moi->getId() !== $profil->getId()) {
         $coeurAction = $envoye ? 'remove' : 'send';
      }

      return $this->render('profil/show.html.twig', [
         'profil' => $profil,
         'profilCourant' => $moi,
         'coeurEnvoye' => $coeurEnvoye,
         'coeurAction' => $coeurAction,
         'envoye' => $envoye,
         'recu' => $recu,
         'match' => $envoye && $recu,
      ]);
   }

   #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
   public function nouveau(
      Request $request,
      ProfilRepository $repo,
      EntityManagerInterface $em
   ): Response
   {
      $valeursVides = [
         'pseudo' => '',
         'dateNaissance' => '',
         'ville' => '',
         'description' => '',
      ];

      if ($request->isMethod('GET')) {
         return $this->formulaire($valeursVides, [], 'profil_nouveau', [], 'profil_nouveau');
      }

      $token = $request->request->get('_token');
      if (!\is_string($token) || !$this->isCsrfTokenValid('profil_nouveau', $token)) {
         throw $this->createAccessDeniedException('Jeton CSRF invalide');
      }

      $valeurs = $this->lireValeurs($request);
      $erreurs = $this->valider($valeurs, $repo);
      if ($erreurs !== []) {
         return $this->formulaire(
            $valeurs,
            $erreurs,
            'profil_nouveau',
            [],
            'profil_nouveau',
            Response::HTTP_BAD_REQUEST
         );
      }

      $profil = new Profil();
      $profil->setPseudo($valeurs['pseudo'])
         ->setDateNaissance(new \DateTimeImmutable($valeurs['dateNaissance']))
         ->setVille($valeurs['ville'])
         ->setDescription($valeurs['description']);

      $em->persist($profil);
      $em->flush();
      $this->addFlash('success', \sprintf('Le profil « %s » a été créé.', $profil->getPseudo()));

      return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
   }

   #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
   public function modifier(
      int $id,
      Request $request,
      ProfilRepository $repo,
      EntityManagerInterface $em
   ): Response {
      $profil = $repo->find($id);
      if ($profil === null) {
         throw $this->createNotFoundException('Profil introuvable');
      }

      $tokenId = 'profil_modifier_' . $id;
      if ($request->isMethod('GET')) {
         $valeurs = [
            'pseudo' => $profil->getPseudo() ?? '',
            'dateNaissance' => $profil->getDateNaissance()?->format('Y-m-d') ?? '',
            'ville' => $profil->getVille() ?? '',
            'description' => $profil->getDescription() ?? '',
         ];

         return $this->formulaire(
            $valeurs,
            [],
            'profil_modifier',
            ['id' => $id],
            $tokenId
         );
      }

      $token = $request->request->get('_token');
      if (!\is_string($token) || !$this->isCsrfTokenValid($tokenId, $token)) {
         throw $this->createAccessDeniedException('Jeton CSRF invalide');
      }

      $valeurs = $this->lireValeurs($request);
      $erreurs = $this->valider($valeurs, $repo, $profil);
      if ($erreurs !== []) {
         return $this->formulaire(
            $valeurs,
            $erreurs,
            'profil_modifier',
            ['id' => $id],
            $tokenId,
            Response::HTTP_BAD_REQUEST
         );
      }

      $profil
         ->setPseudo($valeurs['pseudo'])
         ->setDateNaissance(new \DateTimeImmutable($valeurs['dateNaissance']))
         ->setVille($valeurs['ville'])
         ->setDescription($valeurs['description']);

      $em->flush();
      $this->addFlash('success', \sprintf('Le profil « %s » a été modifié.', $profil->getPseudo()));

      return $this->redirectToRoute('profil_show', ['id' => $id]);
   }

   private function lireValeurs(Request $request): array
   {
      $valeurs = [];
      foreach (['pseudo', 'dateNaissance', 'ville', 'description'] as $champ) {
         $valeur = $request->request->get($champ, '');
         $valeurs[$champ] = \is_string($valeur) ? trim($valeur) : '';
      }

      return $valeurs;
   }

   private function valider(
      array $valeurs,
      ProfilRepository $repo,
      ?Profil $profilEnCours = null
   ): array {
      $erreurs = [];
      $pseudo = $valeurs['pseudo'];
      $ville = $valeurs['ville'];
      $description = $valeurs['description'];

      if ($pseudo === '') {
         $erreurs[] = 'Le pseudo est obligatoire.';
      } elseif (mb_strlen($pseudo) > 50) {
         $erreurs[] = 'Le pseudo ne peut pas dépasser 50 caractères.';
      }

      if ($ville === '') {
         $erreurs[] = 'La ville est obligatoire.';
      } elseif (mb_strlen($ville) > 100) {
         $erreurs[] = 'La ville ne peut pas dépasser 100 caractères.';
      }

      if ($description === '') {
         $erreurs[] = 'La présentation est obligatoire.';
      }

      $dateNaissance = $valeurs['dateNaissance'];
      $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dateNaissance) === 1
         ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dateNaissance)
         : false;
      if ($date === false || $date->format('Y-m-d') !== $dateNaissance) {
         $erreurs[] = 'La date de naissance est invalide.';
      } elseif ($date > new \DateTimeImmutable('today -18 years')) {
         $erreurs[] = 'Vous devez avoir au moins 18 ans.';
      }

      if ($pseudo !== '') {
         $profilAvecPseudo = $repo->findOneBy(['pseudo' => $pseudo]);
         if ($profilAvecPseudo !== null && $profilAvecPseudo->getId() !== $profilEnCours?->getId()) {
            $erreurs[] = 'Ce pseudo est déjà utilisé.';
         }
      }

      return $erreurs;
   }

   

   private function formulaire(
      array $valeurs,
      array $erreurs,
      string $action,
      array $parametres,
      string $tokenId,
      int $status = Response::HTTP_OK
   ): Response {
      return $this->render('profil/formulaire.html.twig', [
         'titre' => $action === 'profil_nouveau' ? 'Créer un profil' : 'Modifier un profil',
         'valeurs' => $valeurs,
         'erreurs' => $erreurs,
         'action' => $action,
         'parametres' => $parametres,
         'token_id' => $tokenId,
      ], new Response(status: $status));
   }

   private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
   {
      $id = $request->getSession()->get('profil_id');
      $profil = $id ? $repo->find($id) : null;

      return ($profil && $profil->isActif()) ? $profil : null;
   }
}