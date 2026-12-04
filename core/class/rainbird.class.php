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

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';
require_once __DIR__ . '/../../core/api/rainbirdApi.php';

class rainbird extends eqLogic {

    /* ***********************Methode static*************************** */
    public static function cron() {
        foreach (eqLogic::byType('rainbird', true) as $eqLogic) {
            try {
                $eqLogic->updateRainbird();
            } catch (Throwable $e) {
                // déjà signalé par updateRainbird
            }
        }
    }

    /** Version de pyrainbird installée par les dépendances. */
    const PYRAINBIRD = '6.0.2';

    public static function dependancy_info(): array
    {
        $return = [];
        $return['log'] = log::getPathToLog(__CLASS__ . '_update');
        $return['progress_file'] = jeedom::getTmpFolder(__CLASS__) . '/dependency';
        if (file_exists(jeedom::getTmpFolder(__CLASS__) . '/dependency')) {
            $return['state'] = 'in_progress';
        } elseif (is_executable(rainbirdApi::python()) && count(glob(rainbirdApi::resourcePath() . '/venv/lib/python3*/site-packages/pyrainbird-' . self::PYRAINBIRD . '.dist-info')) > 0) {
            $return['state'] = 'ok';
        } else {
            $return['state'] = 'nok';
        }
        return $return;
    }

    public static function dependancy_install(): array
    {
        log::remove(__CLASS__ . '_update');
        return [
            'script' => dirname(__FILE__) . '/../../resources/install_#stype#.sh ' . jeedom::getTmpFolder(__CLASS__) . '/dependency ' . self::PYRAINBIRD,
            'log' => log::getPathToLog(__CLASS__ . '_update')
        ];
    }

    /* *********************Méthodes d'instance************************* */

    /** Widget : zones avec nom, durée et état, retard pluie, capteur, test. */
    public function toHtml($_version = 'dashboard') {
        $replace = $this->preToHtml($_version);
        if (!is_array($replace)) {
            return $replace;
        }
        $version = jeedom::versionAlias($_version);
        $nbzone = (int) $this->getConfiguration('nbzone');
        $data = array('info' => array(), 'actions' => array(), 'nbzone' => $nbzone, 'hidden' => array(), 'mobile' => $version == 'mobile');
        // Zone masquée dans le widget si sa commande « Lancer » ou son état est décoché (« Afficher ») dans l'onglet Commandes
        for ($i = 1; $i <= $nbzone; $i++) {
            foreach (array('zonelancer' . $i, 'getzonelancer' . $i) as $logicalId) {
                $cmd = $this->getCmd(null, $logicalId);
                if (is_object($cmd) && $cmd->getIsVisible() == 0) {
                    $data['hidden'][] = $i;
                    break;
                }
            }
        }
        foreach ($this->getCmd('info') as $cmd) {
            $data['info'][$cmd->getLogicalId()] = array('id' => intval($cmd->getId()), 'value' => $cmd->execCmd(), 'history' => $cmd->getIsHistorized() == 1);
        }
        // Boutons seulement pour un utilisateur autorisé à exécuter
        if ($this->hasRight('x')) {
            $actions = array('stopirrigation', 'setraindelay', 'zonetest');
            for ($i = 1; $i <= $nbzone; $i++) {
                $actions[] = 'zonelancer' . $i;
                $actions[] = 'zonestop' . $i;
            }
            foreach ($actions as $logicalId) {
                $cmd = $this->getCmd('action', $logicalId);
                if (is_object($cmd)) {
                    $data['actions'][$logicalId] = intval($cmd->getId());
                }
            }
        }
        $id = 'rainbirdW' . $this->getId() . '_' . mt_rand();
        $replace['#cmd#'] = '<div class="rbw" id="' . $id . '"></div><script>' . file_get_contents(__DIR__ . '/../../desktop/js/widget.js')
            . "\nrainbirdWidget.init(" . json_encode($id) . ', ' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) . ')</script>';
        $replace['#eqLogic_class#'] = 'eqLogic_layout_default';
        return $this->postToHtml($_version, template_replace($replace, getTemplate('core', $version, 'eqLogic')));
    }

    /** Le mot de passe est chiffré dans la base Jeedom. */
    public function encrypt() {
        $this->setConfiguration('mdprainbird', utils::encrypt($this->getConfiguration('mdprainbird')));
    }

    public function decrypt() {
        $this->setConfiguration('mdprainbird', utils::decrypt($this->getConfiguration('mdprainbird')));
    }

    public function api(): rainbirdApi {
        return new rainbirdApi((string) $this->getConfiguration('iprainbird'), (string) $this->getConfiguration('mdprainbird'));
    }

    /** Une seule lecture : zones en cours, retard pluie, capteur, date et heure. */
    public function updateRainbird() {
        try {
            $state = $this->api()->state();
        } catch (Throwable $e) {
            if ($this->getCache('offline', 0) != 1) {
                log::add('rainbird', 'warning', $this->getHumanName() . ' : ' . $e->getMessage());
                $this->setCache('offline', 1);
            }
            $this->checkAndUpdateCmd('online', 0);
            throw $e;
        }
        $this->applyState($state);
    }

    /** Applique un état lu sur le boîtier. */
    public function applyState(array $state) {
        if (!isset($state['date'], $state['active'])) {
            return;
        }
        if ($this->getCache('offline', 0) == 1) {
            log::add('rainbird', 'info', $this->getHumanName() . ' : ' . __('de nouveau joignable', __FILE__));
            $this->setCache('offline', 0);
        }
        $this->checkAndUpdateCmd('online', 1);
        $this->checkAndUpdateCmd('daterainbird', $state['date']);
        $this->checkAndUpdateCmd('timerainbird', $state['time']);
        $this->checkAndUpdateCmd('getraindelay', (int) $state['rain_delay']);
        $this->checkAndUpdateCmd('getrainsensorstate', $state['rain_sensor'] ? 1 : 0);
        $this->checkAndUpdateCmd('dureezonetest', $this->getConfiguration('dureetestzone'));
        $active = is_array($state['active']) ? $state['active'] : array();
        for ($i = 1; $i <= (int) $this->getConfiguration('nbzone'); $i++) {
            $this->checkAndUpdateCmd('getzonelancer' . $i, in_array($i, $active) ? 1 : 0);
            $this->checkAndUpdateCmd('timezone' . $i, $this->getConfiguration('duree' . $i));
            $this->checkAndUpdateCmd('namezone' . $i, $this->getConfiguration('nomzone' . $i));
        }
    }

    /**
     * Le boîtier n'est interrogé que si l'adresse ou le mot de passe change (ou au premier enregistrement) :
     * un enregistrement ne doit pas échouer parce que le Rain Bird est occupé.
     *
     * @throws Exception
     */
    public function preSave() {
        // Bouton « Ajouter » : l'équipement est d'abord créé avec son seul nom
        if ($this->getId() == '' && trim((string) $this->getConfiguration('iprainbird')) === '') {
            return;
        }
        if (trim((string) $this->getConfiguration('iprainbird')) === '') {
            throw new Exception(__('Veuillez saisir l\'adresse IP du Rain Bird', __FILE__));
        }
        if ((string) $this->getConfiguration('mdprainbird') === '') {
            throw new Exception(__('Veuillez saisir le mot de passe du Rain Bird', __FILE__));
        }
        $old = self::byId($this->getId());
        $changed = !is_object($old)
            || $old->getConfiguration('iprainbird') != $this->getConfiguration('iprainbird')
            || $old->getConfiguration('mdprainbird') != $this->getConfiguration('mdprainbird');
        if ($changed || (int) $this->getConfiguration('nbzone') < 1) {
            try {
                $info = $this->api()->info();
            } catch (Throwable $e) {
                throw new Exception(__('Rain Bird', __FILE__) . ' : ' . $e->getMessage());
            }
            $this->setConfiguration('model', $info['model']);
            $this->setConfiguration('version', $info['version']);
            $this->setConfiguration('serial', $info['serial']);
            $this->setConfiguration('programs', (int) $info['programs']);
            $this->setConfiguration('nbzone', count($info['zones']) > 0 ? max($info['zones']) : 0);
        }
        for ($i = 1; $i <= (int) $this->getConfiguration('nbzone'); $i++) {
            if ($this->getConfiguration('nomzone' . $i) === '') {
                $this->setConfiguration('nomzone' . $i, 'Zone ' . $i);
            }
            if ($this->getConfiguration('duree' . $i) === '') {
                $this->setConfiguration('duree' . $i, 0);
            }
            $duration = $this->getConfiguration('duree' . $i);
            if (!preg_match('/^\d+$/D', (string) $duration) || (int) $duration > 240) {
                throw new Exception(__('Durée de la zone', __FILE__) . ' ' . $i . ' : ' . __('nombre entier de minutes, de 0 à 240', __FILE__));
            }
            $this->setConfiguration('nomzone' . $i, mb_substr(trim((string) $this->getConfiguration('nomzone' . $i)), 0, 50));
        }
        if ($this->getConfiguration('dureetestzone') === '') {
            $this->setConfiguration('dureetestzone', 2);
        }
        $test = $this->getConfiguration('dureetestzone');
        if (!preg_match('/^\d+$/D', (string) $test) || (int) $test < 1 || (int) $test > 99) {
            throw new Exception(__('Test de toutes les zones : nombre entier de minutes, de 1 à 99', __FILE__));
        }
    }

    /** Crée une commande absente ; une commande existante garde son nom et ses réglages. */
    private function ensureCmd(string $logicalId, string $name, string $type, string $subType, array $options = array()) {
        $cmd = $this->getCmd(null, $logicalId);
        if (is_object($cmd)) {
            return $cmd;
        }
        $cmd = new rainbirdCmd();
        $cmd->setName($name);
        $cmd->setLogicalId($logicalId);
        $cmd->setEqLogic_id($this->getId());
        $cmd->setType($type);
        $cmd->setSubType($subType);
        $cmd->setGeneric_type($type == 'info' ? 'GENERIC_INFO' : 'GENERIC_ACTION');
        if (isset($options['unit'])) {
            $cmd->setUnite($options['unit']);
        }
        if (isset($options['visible'])) {
            $cmd->setIsVisible($options['visible']);
        }
        if (isset($options['history'])) {
            $cmd->setIsHistorized($options['history']);
        }
        if (isset($options['min'])) {
            $cmd->setConfiguration('minValue', $options['min']);
            $cmd->setConfiguration('maxValue', $options['max']);
        }
        if (isset($options['value'])) {
            $cmd->setValue($options['value']->getId());
        }
        $cmd->save();
        return $cmd;
    }

    public function postSave() {
        for ($i = 1; $i <= (int) $this->getConfiguration('nbzone'); $i++) {
            $this->ensureCmd('namezone' . $i, 'Name Zone' . $i, 'info', 'string');
            $state = $this->ensureCmd('getzonelancer' . $i, 'Zone ' . $i, 'info', 'binary', array('history' => 1));
            $this->ensureCmd('timezone' . $i, 'Durée zone ' . $i, 'info', 'numeric', array('unit' => 'minutes'));
            $this->ensureCmd('zonelancer' . $i, 'Lancer la zone ' . $i, 'action', 'other', array('value' => $state));
            $this->ensureCmd('zonestop' . $i, 'Arreter la zone ' . $i, 'action', 'other', array('value' => $state));
        }
        $this->ensureCmd('online', 'Connecté', 'info', 'binary', array('history' => 1));
        $this->ensureCmd('daterainbird', 'Date', 'info', 'string');
        $this->ensureCmd('timerainbird', 'Heure', 'info', 'string');
        $this->ensureCmd('stopirrigation', 'Stop Irrigation', 'action', 'other');
        $delay = $this->ensureCmd('getraindelay', 'Stop Irrigation sur un nombre de jours', 'info', 'numeric', array('unit' => 'Jours', 'visible' => 0, 'min' => 0, 'max' => 14));
        $this->ensureCmd('setraindelay', 'Retarder arrosage', 'action', 'slider', array('min' => 0, 'max' => 14, 'value' => $delay));
        $test = $this->ensureCmd('dureezonetest', 'Durée Zone Test', 'info', 'numeric', array('unit' => 'minutes'));
        $this->ensureCmd('zonetest', 'Zone Test', 'action', 'other', array('value' => $test));
        $this->ensureCmd('getrainsensorstate', 'Capteur de pluie', 'info', 'binary', array('history' => 1));
        // Programmes A, B, C... : absents sur certains modèles (ESP-RZXe)
        if ((int) $this->getConfiguration('programs', 1) > 0 || is_object($this->getCmd(null, 'setprogram'))) {
            $program = $this->ensureCmd('program', 'Programme', 'info', 'numeric', array('visible' => 0));
            $this->ensureCmd('setprogram', 'Lancer un programme', 'action', 'slider', array('min' => 0, 'max' => max(0, (int) $this->getConfiguration('programs', 4) - 1), 'value' => $program));
        }
        $advance = $this->ensureCmd('getadvancezone', 'Zone suivante', 'info', 'numeric', array('visible' => 0));
        $this->ensureCmd('advancezone', 'Prochaine zone', 'action', 'slider', array('value' => $advance));

        if ($this->getIsEnable() == 1) {
            try {
                $this->updateRainbird();
            } catch (Throwable $e) {
                // déjà signalé ; l'enregistrement reste valide
            }
        }
    }

    /** Supprime l'ajustement saisonnier : pyrainbird ne sait que le lire, et beaucoup de modèles le refusent. */
    public function removeWaterBudget(): int {
        $removed = 0;
        foreach (array('waterbudget', 'getwaterbudget') as $logicalId) {
            $cmd = $this->getCmd(null, $logicalId);
            if (is_object($cmd)) {
                $cmd->remove();
                $removed++;
            }
        }
        return $removed;
    }

    /** Ordre envoyé au boîtier, journalisé, puis relecture de l'état. */
    public function order(string $label, callable $send) {
        log::add('rainbird', 'info', $this->getHumanName() . ' : ' . $label);
        $this->applyState($send($this->api()));
    }
}

class rainbirdCmd extends cmd {

    /**
     * @throws Exception
     */
    public function execute($_options = []) {
        /** @var rainbird $eqLogic */
        $eqLogic = $this->getEqLogic();
        $logicalId = $this->getLogicalId();
        $slider = isset($_options['slider']) && is_numeric($_options['slider']) ? (int) round((float) $_options['slider']) : null;

        if (preg_match('/^zonelancer(\d+)$/', $logicalId, $match)) {
            $zone = (int) $match[1];
            $minutes = (int) $eqLogic->getConfiguration('duree' . $zone);
            if ($minutes < 1) {
                throw new Exception(__('Durée non réglée pour la zone', __FILE__) . ' ' . $zone);
            }
            $eqLogic->order('arrosage de la zone ' . $zone . ' pendant ' . $minutes . ' min', function ($api) use ($zone, $minutes) {
                return $api->irrigateZone($zone, $minutes);
            });
            return;
        }
        // Le Rain Bird ne sait arrêter que l'arrosage en cours, quelle que soit la zone
        if (preg_match('/^zonestop(\d+)$/', $logicalId) || $logicalId === 'stopirrigation') {
            $eqLogic->order('arrêt de l\'arrosage', function ($api) {
                return $api->stopIrrigation();
            });
            return;
        }
        switch ($logicalId) {
            case 'refresh':
                $eqLogic->updateRainbird();
                return;
            case 'setraindelay':
                if ($slider === null || $slider < 0 || $slider > 14) {
                    throw new Exception(__('Nombre de jours entre 0 et 14', __FILE__));
                }
                $eqLogic->order('retard de l\'arrosage : ' . $slider . ' jour(s)', function ($api) use ($slider) {
                    return $api->setRainDelay($slider);
                });
                return;
            case 'zonetest':
                $value = (int) $eqLogic->getConfiguration('dureetestzone');
                $eqLogic->order('test de toutes les zones, ' . $value . ' min par zone', function ($api) use ($value) {
                    return $api->testZone($value);
                });
                return;
            case 'setprogram':
                if ($slider === null || $slider < 0) {
                    throw new Exception(__('Numéro de programme invalide', __FILE__));
                }
                $eqLogic->order('lancement du programme ' . $slider, function ($api) use ($slider) {
                    return $api->setProgram($slider);
                });
                $eqLogic->checkAndUpdateCmd('program', $slider);
                return;
            case 'advancezone':
                if ($slider === null || $slider < 0) {
                    throw new Exception(__('Valeur invalide', __FILE__));
                }
                $eqLogic->order('passage à la zone suivante (' . $slider . ')', function ($api) use ($slider) {
                    return $api->advanceZone($slider);
                });
                $eqLogic->checkAndUpdateCmd('getadvancezone', $slider);
                return;
        }
    }
}
