<?php

use Kirby\Cms\App as Kirby;
use Kirby\Http\Response;

/**
 * Inscription à la newsletter (formulaire du snippet components/newsletter), reprise du countdown, en double opt-in :
 * Brevo envoie un e-mail de confirmation (modèle double opt-in) et n'ajoute l'adresse à la liste qu'après le clic sur
 * son lien, qui mène ensuite à la page de confirmation du site (gabarit confirmation).
 * Réponse JSON pour le formulaire en JS (src/js/custom/newsletter.js), retour à la page d'origine sinon.
 * Configuration dans site/config/newsletter.php (non versionné, voir newsletter.example.php).
 */
Kirby::plugin('projetnk/newsletter', [
    'options' => [
        'cache' => true,
    ],
    'routes' => [
        [
            'pattern' => 'newsletter',
            'method' => 'POST',
            'action' => function () {
                $file = kirby()->root('config') . '/newsletter.php';
                $config = is_readable($file) ? include $file : null;
                $email = filter_var(get('email'), FILTER_VALIDATE_EMAIL);
                $ok = false;
                $message = 'Cette adresse e-mail n’est pas valide.';
                $success = 'Dernière étape : cliquez sur le lien de l’e-mail que nous venons de vous envoyer pour confirmer votre inscription (pensez à vérifier vos spams).';
                $detail = null;

                // Anti-robots : champ caché rempli = robot, réponse de succès sans appel à Brevo ; au-delà de
                // 10 envois par heure depuis la même adresse IP, refus
                $cache = kirby()->cache('projetnk.newsletter');
                $key = md5(kirby()->visitor()->ip());
                $tries = $cache->get($key, 0) + 1;
                $cache->set($key, $tries, 60);

                if (get('website')) {
                    $ok = true;
                    $message = $success;
                } elseif ($tries > 10) {
                    $message = 'Trop de tentatives, réessayez dans une heure.';
                } elseif (!$config) {
                    $message = 'Un souci technique nous empêche de vous inscrire, réessayez plus tard.';
                    $detail = match (true) {
                        !is_file($file) => 'site/config/newsletter.php introuvable',
                        !is_readable($file) => 'site/config/newsletter.php illisible (droits du fichier)',
                        default => 'site/config/newsletter.php ne renvoie pas de tableau (return [ … ];)',
                    };
                } elseif (!is_array($config) || empty($config['brevo_key']) || empty($config['brevo_list'])) {
                    $config = is_array($config) ? $config : [];
                    $message = 'Un souci technique nous empêche de vous inscrire, réessayez plus tard.';
                    $detail = 'site/config/newsletter.php incomplet : brevo_key et brevo_list sont requis';
                } elseif ($email) {
                    // Page ouverte après la confirmation : celle du site (gabarit confirmation), sinon l'accueil
                    $redirect = $config['brevo_redirect'] ?? site()->children()->template('confirmation')->first()?->url() ?? site()->url();
                    // Sans modèle de double opt-in (brevo_template vide) : inscription simple, ajout direct à la liste
                    $doi = !empty($config['brevo_template']);
                    $curl = curl_init('https://api.brevo.com/v3/contacts' . ($doi ? '/doubleOptinConfirmation' : ''));
                    curl_setopt_array($curl, [
                        CURLOPT_POST => true,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_HTTPHEADER => [
                            'accept: application/json',
                            'content-type: application/json',
                            'api-key: ' . $config['brevo_key'],
                        ],
                        CURLOPT_POSTFIELDS => json_encode($doi ? [
                            'email' => $email,
                            'includeListIds' => [(int)$config['brevo_list']],
                            'templateId' => (int)$config['brevo_template'],
                            'redirectionUrl' => $redirect,
                        ] : [
                            'email' => $email,
                            'listIds' => [(int)$config['brevo_list']],
                            'updateEnabled' => true,
                        ]),
                    ]);
                    $body = curl_exec($curl);
                    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                    $error = curl_error($curl);
                    curl_close($curl);

                    $ok = $status >= 200 && $status < 300;
                    $message = $ok ? $success : 'Un souci technique nous empêche de vous inscrire, réessayez plus tard.';
                    $detail = match (true) {
                        $ok => null,
                        $status === 0 => 'Brevo injoignable : ' . $error,
                        default => 'Erreur Brevo ' . $status . ' : ' . (json_decode($body, true)['message'] ?? $body),
                    };
                }

                if ($detail) {
                    error_log('newsletter : ' . $detail);

                    if ($config['debug'] ?? false) {
                        $message = $detail;
                    }
                }

                if (str_contains(kirby()->request()->header('Accept') ?? '', 'application/json')) {
                    // Détail de l'erreur renvoyé seulement en debug (chemins de configuration, réponse de Brevo)
                    return Response::json(['ok' => $ok, 'message' => $message, 'detail' => ($config['debug'] ?? false) ? $detail : null], $ok ? 200 : 400);
                }

                return go(kirby()->request()->header('Referer') ?? site()->url());
            },
        ],
    ],
]);
