<?php

/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

// Fonction exécutée automatiquement après l'installation du plugin
  function rainbird_install() {

  }

// Fonction exécutée automatiquement après la mise à jour du plugin
  function rainbird_update() {
      $dependencyInfo = rainbird::dependancy_info();
      if (!isset($dependencyInfo['state'])) {
          message::add('rainbird', __('Veuilez vérifier les dépendances', __FILE__));
      } elseif ($dependencyInfo['state'] == 'nok') {
          message::add('rainbird', __('Cette mise à jour nécessite absolument de relancer les dépendances même si elles apparaissent vertes', __FILE__));
      }

      foreach (rainbird::byType('rainbird') as $rainbird){
          // Ajustement saisonnier : pyrainbird ne sait que le lire, la commande ne faisait rien
          if ($rainbird->removeWaterBudget() > 0) {
              log::add('rainbird', 'info', $rainbird->getHumanName() . ' : ' . __('commandes d\'ajustement saisonnier supprimées (non pilotables)', __FILE__));
          }
          // Enregistrer chiffre le mot de passe et crée les nouvelles commandes
          try {
              // Sans changement, Jeedom n'enregistre rien et le mot de passe resterait en clair
              $rainbird->setChanged(true);
              $rainbird->save();
          } catch (Throwable $e) {
              log::add('rainbird', 'error', $rainbird->getHumanName() . ' : ' . $e->getMessage());
          }
      }

  }

// Fonction exécutée automatiquement après la suppression du plugin
  function rainbird_remove() {

  }
