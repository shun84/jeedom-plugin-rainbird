<?php declare(strict_types=1);

require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

/**
 * Appelle resources/rainbird_jeedom.py (bibliothèque pyrainbird).
 * Pas de shell : arguments passés tels quels, adresse et mot de passe en variables d'environnement.
 */
class rainbirdApi
{
    const TIMEOUT = 30;

    private $iprainbird;
    private $mdprainbird;

    public function __construct(string $iprainbird, string $mdprainbird)
    {
        $this->iprainbird = trim($iprainbird);
        $this->mdprainbird = $mdprainbird;
    }

    public static function resourcePath(): string
    {
        return realpath(dirname(__FILE__) . '/../../resources');
    }

    public static function python(): string
    {
        return self::resourcePath() . '/venv/bin/python3';
    }

    /** Modèle, version, numéro de série, zones présentes [1, 2...], nombre de programmes. */
    public function info(): array
    {
        return $this->run(array('info'));
    }

    /** Zones en cours [n°...], retard pluie (jours), capteur, date et heure du boîtier. */
    public function state(): array
    {
        return $this->run(array('state'));
    }

    public function irrigateZone(int $zone, int $minutes): array
    {
        return $this->action(array('irrigate', (string) $zone, (string) $minutes));
    }

    public function stopIrrigation(): array
    {
        return $this->action(array('stop'));
    }

    public function setRainDelay(int $days): array
    {
        return $this->action(array('raindelay', (string) $days));
    }

    public function testZone(int $value): array
    {
        return $this->action(array('testzone', (string) $value));
    }

    public function setProgram(int $program): array
    {
        return $this->action(array('program', (string) $program));
    }

    public function advanceZone(int $value): array
    {
        return $this->action(array('advance', (string) $value));
    }

    /** Ordre puis état relu par le même lancement de Python. */
    private function action(array $args): array
    {
        $result = $this->run($args);
        return isset($result['state']) && is_array($result['state']) ? $result['state'] : array();
    }

    private function run(array $args): array
    {
        if (!preg_match('/^[A-Za-z0-9.-]{1,253}(:[0-9]{1,5})?$/D', $this->iprainbird)) {
            throw new Exception(__('Adresse du Rain Bird invalide', __FILE__));
        }
        if ($this->mdprainbird === '') {
            throw new Exception(__('Mot de passe du Rain Bird manquant', __FILE__));
        }
        if (!is_executable(self::python())) {
            throw new Exception(__('Dépendances non installées : relancez-les depuis la page du plugin', __FILE__));
        }
        $command = array_merge(array(self::python(), '-I', self::resourcePath() . '/rainbird_jeedom.py'), $args);
        $env = array('RAINBIRD_HOST' => $this->iprainbird, 'RAINBIRD_PASSWORD' => $this->mdprainbird, 'PATH' => '/usr/bin:/bin', 'LANG' => 'C.UTF-8');
        $process = proc_open($command, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, self::resourcePath(), $env);
        if (!is_resource($process)) {
            throw new Exception(__('Impossible de lancer Python', __FILE__));
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $output = '';
        $errors = '';
        $end = microtime(true) + self::TIMEOUT;
        do {
            $output .= (string) stream_get_contents($pipes[1]);
            $errors .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            usleep(50000);
        } while (microtime(true) < $end);
        if ($status['running']) {
            proc_terminate($process);
        }
        $output .= (string) stream_get_contents($pipes[1]);
        $errors .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        if ($status['running']) {
            throw new Exception(__('Pas de réponse du Rain Bird', __FILE__));
        }
        $result = json_decode(trim($output), true);
        if (!is_array($result) || !isset($result['ok'])) {
            log::add('rainbird', 'debug', 'Réponse illisible : ' . substr(trim($output . ' ' . $errors), -500));
            throw new Exception(__('Réponse illisible du script Python (dépendances à relancer ?)', __FILE__));
        }
        if ($result['ok'] !== true) {
            throw new Exception(isset($result['error']) && is_string($result['error']) ? $result['error'] : __('Erreur inconnue', __FILE__));
        }
        unset($result['ok']);
        return $result;
    }
}
