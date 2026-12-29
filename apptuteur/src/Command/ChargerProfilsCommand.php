<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;


use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:charger-profils',
    description: 'Add a short description for your command',
)]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
    parent::__construct();
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
            ["Lune29", "1998-05-12", "Brest", "Cinéma et randonnée."],
            ["Pixel35", "1995-11-03", "Rennes", "Jeux vidéo et cuisine."],
            ["Maree29", "2000-02-18", "Brest", "Musique et voile."],
            ["Escapade", "1993-08-21", "Quimper", "Voyages et lecture."],
            ["Coconut", "1990-07-09", "Rennes", "Cyclisme et photographie."],
            ["Atlas44", "1988-12-14", "Quimper", "Randonnée et histoire."],
            ["BreizhSun", "2003-04-27", "Brest", "Natation et photographie."],
            ["CaféLune", "1997-09-30", "Rennes", "Café, lectures et peinture."],
            ["Marinette", "2001-06-16", "Brest", "Voile et musique."],
            ["OdetPlume", "1992-01-25", "Quimper", "Écriture et jardinage."],
            ["PixelOcéan", "1999-10-08", "Rennes", "Aquariophilie et jeux vidéo."],
            ["RandoRose", "1996-03-19", "Quimper", "Randonnée et botanique."],
        ];
        $repo = $this->em->getRepository(Profil::class);
        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }
            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }
        $this->em->flush();
        $output->writeln("Profils enregistrés.");
        return Command::SUCCESS;
    }
}
