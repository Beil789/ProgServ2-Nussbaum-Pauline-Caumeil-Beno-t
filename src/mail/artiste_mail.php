<?php

require_once __DIR__ . '/../../utils/autoloader.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function envoyerMailModerationArtiste(
    string $destinataire,
    string $nomArtiste,
    int $idArtiste,
    string $decision
): void {
    if ($destinataire === '' || !filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $mailConfigFile = __DIR__ . '/../config/mail.ini';
    $config = parse_ini_file($mailConfigFile, true);
    if (!$config) {
        throw new Exception('Erreur lors de la lecture de mail.ini');
    }

    $host = (string) ($config['host'] ?? '');
    $port = filter_var($config['port'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $authentication = filter_var($config['authentication'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $username = (string) ($config['username'] ?? '');
    $password = (string) ($config['password'] ?? '');
    $fromEmail = (string) ($config['from_email'] ?? '');
    $fromName = (string) ($config['from_name'] ?? 'LE SCOPE');
    $encryption = strtolower(trim((string) ($config['encryption'] ?? '')));

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $host;
    $mail->Port = $port;
    $mail->SMTPAuth = $authentication;

    if ($authentication) {
        $mail->Username = $username;
        $mail->Password = $password;
    }

    // Compatible Mailpit (sans chiffrement) et Infomaniak (TLS/SSL selon mail.ini)
    if ($encryption === 'ssl' || $encryption === 'smtps') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($encryption === 'tls' || $encryption === 'starttls') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false;
    }

    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress($destinataire, $nomArtiste);

    $nomSafe = htmlspecialchars($nomArtiste, ENT_QUOTES, 'UTF-8');
    $urlPage = 'https://le-scope.neptunes.ch/artiste.php?id=' . $idArtiste;
    $urlSafe = htmlspecialchars($urlPage, ENT_QUOTES, 'UTF-8');
    $contactSafe = htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8');

    $mail->isHTML(true);

    if ($decision === 'valider') {
        $mail->Subject = 'Votre page artiste a été validée — LE SCOPE';
        $mail->Body = '<p>Bonjour ' . $nomSafe . ',</p>'
            . '<p>Votre page artiste a bien été validée, celle-ci est désormais publique sur notre site '
            . '<a href="' . $urlSafe . '">' . $urlSafe . '</a>.</p>'
            . '<p>Belle journée à vous,<br>L’équipe LE SCOPE</p>';
        $mail->AltBody = "Bonjour {$nomArtiste},\n\n"
            . "Votre page artiste a bien été validée, celle-ci est désormais publique sur notre site : {$urlPage}\n\n"
            . "L'équipe LE SCOPE";
    } else {
        $mail->Subject = 'Votre page artiste n’a pas été retenue — LE SCOPE';
        $mail->Body = '<p>Bonjour ' . $nomSafe . ',</p>'
            . '<p>Votre page artiste a été refusée par nos modérateurs. '
            . 'En cas de recours, vous pouvez nous contacter par retour d’e-mail'
            . ($contactSafe !== '' ? ' (' . $contactSafe . ')' : '')
            . '. Merci de votre compréhension.</p>'
            . '<p>Cordialement,<br>L’équipe LE SCOPE</p>';
        $mail->AltBody = "Bonjour {$nomArtiste},\n\n"
            . "Votre page artiste a été refusée par nos modérateurs. "
            . "En cas de recours, vous pouvez nous contacter par retour d'e-mail. "
            . "Merci de votre compréhension.\n\nL'équipe LE SCOPE";
    }

    $mail->send();
}