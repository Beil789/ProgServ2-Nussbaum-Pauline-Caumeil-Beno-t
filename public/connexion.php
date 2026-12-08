<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/lang/multilingue.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../src/config/database.php';
require_once __DIR__ . '/../src/repositories/UserRepository.php';

$userRepo = new UserRepository($bdd);
$erreurs = [];
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $password    = $_POST['mot_de_passe'] ?? '';

    if ($identifiant === '' || $password === '') {
        $erreurs[] = $t['login_required_fields'];
    } else {
        try {
           
            $user = $userRepo->findByIdentifiant($identifiant);

            if ($user !== null && password_verify($password, $user->getMotDePasse())) {
                session_regenerate_id(true);
                $_SESSION['user_id']  = $user->getIdUser();
                $_SESSION['username'] = $user->getUsername();
                $_SESSION['id_role']  = $user->getIdRole();

                header('Location: index.php');
                exit;
            } else {
                $erreurs[] = $t['invalid_credentials'];
            }
        } catch (PDOException $e) {
            error_log('Erreur connexion.php : ' . $e->getMessage());
            $erreurs[] = $t['technical_error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['login_title'], ENT_QUOTES, 'UTF-8') ?> - Le Scope</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/connexionstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <main class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <a href="index.php" class="back-btn" aria-label="<?= htmlspecialchars($t['back_home'], ENT_QUOTES, 'UTF-8') ?>">&larr;</a>
                <h1 class="auth-title"><?= htmlspecialchars($t['login_title'], ENT_QUOTES, 'UTF-8') ?></h1>
            </div>

            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php foreach ($erreurs as $erreur): ?>
                        <p><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="connexion.php" method="POST">
                <div class="form-group">
                    <input type="text" name="identifiant" id="identifiant" class="form-control"
                           placeholder="<?= htmlspecialchars($t['username_or_email'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="username"
                           required value="<?= htmlspecialchars($identifiant, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <input type="password" name="mot_de_passe" id="mot_de_passe" class="form-control"
                           placeholder="<?= htmlspecialchars($t['password'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="current-password" required>
                </div>

                <div class="auth-actions">
                    <button type="submit" class="btn btn-teal auth-submit"><?= htmlspecialchars($t['submit'], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>

            <a href="inscription.php" class="btn btn-pink btn-block auth-register"><?= htmlspecialchars($t['no_account'], ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </main>

    <?php include 'view/footer.php'; ?>
</body>
</html>