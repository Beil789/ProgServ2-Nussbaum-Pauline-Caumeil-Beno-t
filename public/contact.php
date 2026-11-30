<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/lang/multilingue.php';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['contact'], ENT_QUOTES, 'UTF-8') ?> - Le Scope</title>
     <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/contactstyle.css">
</head>
<body>
    <?php include 'view/header.php'; ?>

    <main class="main-container">
        

        <h1 class="page-title"><?= htmlspecialchars($t['contact'], ENT_QUOTES, 'UTF-8') ?></h1>

        <div class="contact-content">
            

            <div class="contact-text">
                <h2><?= htmlspecialchars($t['contact_title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p>
                    HEIG-VD<br>
                    Avenue des Sports 20<br>
                    CH-1401 Yverdon-les-Bains
                </p>

                <h2><?= htmlspecialchars($t['team_contact'], ENT_QUOTES, 'UTF-8') ?></h2>
                
                <div class="team-member">
                    <strong><?= htmlspecialchars($t['moderator_f'], ENT_QUOTES, 'UTF-8') ?> : Pauline Nussbaum</strong><br>
                    <a href="mailto:pauline.nussbaum2@hes-so.ch">pauline.nussbaum2@hes-so.ch</a>
                </div>

                <div class="team-member">
                    <strong><?= htmlspecialchars($t['moderator_m'], ENT_QUOTES, 'UTF-8') ?> : Benoît Caumeil</strong><br>
                    <a href="mailto:benoit.caumeil@hes-so.ch">benoit.caumeil@hes-so.ch</a>
                </div>
            </div>

           
            <div class="contact-image">
               
                <img src="" alt="<?= htmlspecialchars($t['team_photo'], ENT_QUOTES, 'UTF-8') ?>" class="team-photo">
            </div>

        </div>

    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>