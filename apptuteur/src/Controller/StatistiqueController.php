<?php

namespace App\Controller;

use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatistiqueController extends AbstractController
{
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function index(ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $profilsActifs = $profilRepo->count(['actif' => true]);
        $totalCoeurs = $coeurRepo->count([]);
        $profilsParVille = $profilRepo->compterParVille();
        $plusAimes = $coeurRepo->lesPlusAimes();

        return $this->render('statistique/index.html.twig', [
            'profilsActifs' => $profilsActifs,
            'totalCoeurs' => $totalCoeurs,
            'profilsParVille' => $profilsParVille,
            'plusAimes' => $plusAimes,
        ]);
    }
}