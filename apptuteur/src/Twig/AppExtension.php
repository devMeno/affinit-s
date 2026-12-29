<?php
namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
   public function getFilters(): array
   {
      return [
         new TwigFilter('initiales', [$this, 'initiales']),
         new TwigFilter('tel', [$this, 'tel'], ['is_safe' => ['html']]),
      ];
   }

   public function initiales(array $personne): string
   {
      $initiales = [];
      foreach (['prenom', 'nom'] as $cle) {
         $nom = trim(is_string($personne[$cle] ?? null) ? $personne[$cle] : '');
         if (preg_match('/^\X/u', $nom, $correspondance) === 1) {
            $initiale = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $correspondance[0]);
            $initiales[] = strtoupper($initiale !== false ? $initiale : $correspondance[0]) . '.';
         }
      }

      return implode(' ', $initiales);
   }

   public function tel(string $telephone): string
   {
      $numero = preg_replace('/\D+/', '', $telephone) ?? '';
      if (str_starts_with(trim($telephone), '+')) {
         $numero = '+' . $numero;
      }

      return '<a href="tel:' . htmlspecialchars($numero, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
         . '">' . htmlspecialchars($telephone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>';
   }
}
