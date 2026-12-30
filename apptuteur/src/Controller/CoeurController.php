<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CoeurController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $entityManager
    ): Response {
        $submittedToken = $request->request->get('_token');
        if (
            !\is_string($submittedToken)
            || !$this->isCsrfTokenValid('coeur_envoyer_' . $id, $submittedToken)
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $moi = $this->profilCourant($request, $profilRepo);
        if ($moi === null) {
            $this->addFlash('success', "Choisissez d'abord un profil");

            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $profilRepo->find($id);
        if ($cible === null || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        if ($moi->getId() === $cible->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas vous envoyer un cœur.');
        }

        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible]) !== null) {
            throw $this->createAccessDeniedException('Vous avez déjà envoyé un cœur à ce profil.');
        }

        $coeur = new Coeur($moi, $cible);
        $entityManager->persist($coeur);
        $entityManager->flush();

        $coeurInverse = $coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi]);
        if ($coeurInverse !== null) {
            $this->addFlash('success', "C'est un match avec " . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $profilRepo);
        if ($moi === null) {
            $this->addFlash('success', "Choisissez d'abord un profil");

            return $this->redirectToRoute('demo_connexion');
        }

        $mesCoeursEnvoyes = $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']);
        $mesCoeursReçus = $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']);
        $emetteursRecus = [];
        foreach ($mesCoeursReçus as $coeurRecu) {
            $emetteurId = $coeurRecu->getEmetteur()?->getId();
            if ($emetteurId !== null) {
                $emetteursRecus[$emetteurId] = true;
            }
        }

        $matchs = array_values(array_filter(
            $mesCoeursEnvoyes,
            static function (Coeur $coeurEnvoye) use ($emetteursRecus): bool {
                $destinataireId = $coeurEnvoye->getDestinataire()?->getId();

                return $destinataireId !== null && isset($emetteursRecus[$destinataireId]);
            }
        ));

        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $matchs,
            'envoyes' => $mesCoeursEnvoyes,
            'recus' => $mesCoeursReçus,
        ]);
    }

    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $entityManager
    ): Response {
        $submittedToken = $request->request->get('_token');
        if (
            !\is_string($submittedToken)
            || !$this->isCsrfTokenValid('coeur_retirer_' . $id, $submittedToken)
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $moi = $this->profilCourant($request, $profilRepo);
        if ($moi === null) {
            $this->addFlash('success', "Choisissez d'abord un profil");

            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = $coeurRepo->find($id);
        if ($coeur === null) {
            throw $this->createNotFoundException('Cœur introuvable.');
        }

        if ($coeur->getEmetteur()?->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas retirer ce cœur.');
        }

        $entityManager->remove($coeur);
        $entityManager->flush();
        $this->addFlash('success', 'Cœur retiré');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}
