<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/lang/multilingue.php';
require_once '../src/config/database.php';
require_once '../src/repositories/UserRepository.php';

$userRepo = new UserRepository($bdd);
$erreurs = [];
$inscriptionReussie = false;
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['mot_de_passe'] ?? '';

    if (strlen($username) < 2 || strlen($username) > 30) {
        $erreurs[] = $t['username_length_error'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = $t['invalid_email_error'];
    }

    if (strlen($password) < 8) {
        $erreurs[] = $t['password_length_error'];
    }

    // Vérification des doublons uniquement si le format des champs est déjà valide
    if (empty($erreurs)) {
        if ($userRepo->existsByUsername($username)) {
            $erreurs[] = $t['username_taken_error'];
        }
        if ($userRepo->existsByEmail($email)) {
            $erreurs[] = $t['email_used_error'];
        }
    }

    if (empty($erreurs)) {
        $nouvelUser = new User([
            'username'     => $username,
            'email'        => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $newId = $userRepo->create($nouvelUser);
        if ($newId > 0) {
            $inscriptionReussie = true;
            $username = '';
            $email = '';
        } else {
            $erreurs[] = $t['registration_error'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($t['register_title'], ENT_QUOTES, 'UTF-8') ?> - Le Scope</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/inscriptionstyle.css">
</head>
<body>
    <?php include 'view/nav.php'; ?>

    <div class="auth-container">
        <div class="auth-card">
            
            <div class="auth-header">
                <a href="index.php" class="back-btn" aria-label="<?= htmlspecialchars($t['back_home'], ENT_QUOTES, 'UTF-8') ?>">&larr;</a>
                <h1 class="auth-title"><?= htmlspecialchars($t['register_title'], ENT_QUOTES, 'UTF-8') ?></h1>
            </div>

            <!-- Affichage des messages PHP -->
            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($erreurs as $erreur): ?>
                        <p><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($inscriptionReussie): ?>
                <div class="alert alert-success" role="status">
                    <p>
                        <?= htmlspecialchars($t['registration_success'], ENT_QUOTES, 'UTF-8') ?>
                        <a href="connexion.php"> <?= htmlspecialchars($t['click_here'], ENT_QUOTES, 'UTF-8') ?></a>.
                    </p>
                </div>
            <?php endif; ?>

            <form action="inscription.php" method="POST">
                <div class="form-group">
                    <input type="text" name="username" id="username" class="form-control" placeholder="<?= htmlspecialchars($t['username'], ENT_QUOTES, 'UTF-8') ?>" required value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                
                <div class="form-group">
                    <input type="email" name="email" id="email" class="form-control" placeholder="<?= htmlspecialchars($t['email'], ENT_QUOTES, 'UTF-8') ?>" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-group">
                    <input type="password" name="mot_de_passe" id="mot_de_passe" class="form-control" placeholder="<?= htmlspecialchars($t['password'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary"><?= htmlspecialchars($t['create_account'], ENT_QUOTES, 'UTF-8') ?></button>
            </form>

        </div>
    </div>

    <?php include 'view/footer.php'; ?>
</body>
</html>