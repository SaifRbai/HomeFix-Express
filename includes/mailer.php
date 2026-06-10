<?php
// includes/mailer.php — Helper email simple (utilise mail() PHP)
// Pour XAMPP Windows : configurer php.ini [mail function] avec sendmail_from et SMTP
// Ou remplacer sendMail() par une intégration SMTP tierce si nécessaire

define('MAIL_FROM',      'noreply@homefix-express.tn');
define('MAIL_FROM_NAME', 'Homefix-Express');
define('MAIL_REPLY_TO',  'contact@homefix-express.tn');

function sendMail(string $to, string $subject, string $htmlBody): bool {
    $boundary = md5(uniqid((string)rand(), true));
    $plainBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $htmlBody));

    $headers  = "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . MAIL_REPLY_TO . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"\r\n";
    $headers .= "X-Mailer: Homefix-Express\r\n";

    $body  = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $body .= $plainBody . "\r\n\r\n";
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $body .= mailLayout($subject, $htmlBody) . "\r\n\r\n";
    $body .= "--$boundary--";

    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}

function mailLayout(string $title, string $content): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base     = $protocol . '://' . $host . (defined('BASE_URL') ? BASE_URL : '/HomeFix-Express');
    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:'Segoe UI',Arial,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F8FAFC;padding:40px 20px">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08)">
      <tr><td style="background:linear-gradient(135deg,#1D4ED8,#2563EB);padding:32px 40px;text-align:center">
        <div style="font-family:Georgia,serif;font-weight:800;font-size:22px;color:#fff;letter-spacing:-.02em">Homefix-Express</div>
      </td></tr>
      <tr><td style="padding:40px;color:#0F172A">
        <h2 style="margin:0 0 16px;font-size:20px;font-weight:700;color:#0F172A">{$title}</h2>
        {$content}
      </td></tr>
      <tr><td style="background:#F1F5F9;padding:20px 40px;text-align:center;font-size:12px;color:#64748B">
        © 2026 Homefix-Express · Tous droits réservés<br>
        <a href="{$base}/pages/confidentialite.php" style="color:#3B82F6">Politique de confidentialité</a>
      </td></tr>
    </table>
  </td></tr>
</table>
</body></html>
HTML;
}

function mailDemande(string $toEmail, string $toNom, string $action, array $dem): bool {
    $msgs = [
        'nouvelle'  => ['Nouvelle demande reçue',       "Vous avez reçu une nouvelle demande de <strong>" . htmlspecialchars($dem['client_nom'] ?? '') . "</strong> pour le service <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong>."],
        'acceptee'  => ['Votre demande a été acceptée', "Bonne nouvelle ! Votre demande pour <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong> a été <strong style='color:#059669'>acceptée</strong>."],
        'refusee'   => ['Votre demande a été refusée',  "Votre demande pour <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong> a été refusée. Vous pouvez en créer une nouvelle auprès d'un autre prestataire."],
        'annulee'   => ['Demande annulée',              "La demande pour <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong> a été annulée par le client."],
        'terminee'  => ['Intervention terminée',        "L'intervention pour <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong> est marquée comme terminée. Pensez à laisser un avis !"],
        'negocie'   => ['Contre-proposition reçue',     "Vous avez reçu une contre-proposition pour <strong>" . htmlspecialchars($dem['svc_titre'] ?? '') . "</strong>. Connectez-vous pour consulter les détails."],
    ];
    if (!isset($msgs[$action])) return false;
    [$subject, $body] = $msgs[$action];

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base     = $protocol . '://' . $host . (defined('BASE_URL') ? BASE_URL : '/HomeFix-Express');
    $html = "<p style='font-size:15px;line-height:1.7;color:#374151'>Bonjour <strong>" . htmlspecialchars($toNom) . "</strong>,</p>"
          . "<p style='font-size:15px;line-height:1.7;color:#374151'>" . $body . "</p>"
          . "<p style='margin-top:28px'><a href='$base/client/mes_demandes.php' style='background:#2563EB;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px'>Voir mes demandes</a></p>";

    return sendMail($toEmail, $subject, $html);
}
