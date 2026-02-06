<?php
$nom_base_donnees = 'tache.json';
$nom_du_script = 'index.php';

// Lecture sécurisée du JSON
$tabTaches = [];
if (file_exists($nom_base_donnees)) {
    $jsonContenu = file_get_contents($nom_base_donnees);
    $tabTaches = json_decode($jsonContenu, true);
    if (!is_array($tabTaches)) $tabTaches = [];
}

// AJOUT D’UNE TÂCHE
if (isset($_POST['btnEnregistrer'])) {
    $nouvelleTache = [
        "id" => uniqid(),
        "titre" => $_POST['titre'],
        "description" => $_POST['description'],
        "priorite" => $_POST['priorite'],
        "statut" => "à faire",
        "dateCreation" => date("Y-m-d"),
        "dateLimite" => $_POST['dateLimite']
    ];
    $tabTaches[] = $nouvelleTache;
    file_put_contents($nom_base_donnees, json_encode($tabTaches, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header("Location: $nom_du_script");
    exit();
}

// CHANGEMENT DE STATUT
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'update') {
    foreach ($tabTaches as $i => $t) {
        if (!is_array($t) || !isset($t['id'])) continue;
        if ($t['id'] === $_GET['id']) {
            if ($t['statut'] === "à faire") $tabTaches[$i]['statut'] = "en cours";
            elseif ($t['statut'] === "en cours") $tabTaches[$i]['statut'] = "terminée";
        }
    }
    file_put_contents($nom_base_donnees, json_encode($tabTaches, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header("Location: $nom_du_script");
    exit();
}

// SUPPRESSION
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    foreach ($tabTaches as $i => $t) {
        if (!is_array($t) || !isset($t['id'])) continue;
        if ($t['id'] === $_GET['id']) unset($tabTaches[$i]);
    }
    $tabTaches = array_values($tabTaches);
    file_put_contents($nom_base_donnees, json_encode($tabTaches, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    header("Location: $nom_du_script");
    exit();
}

// FILTRAGE & RECHERCHE
$filtreStatut = $_GET['filtreStatut'] ?? '';
$filtrePriorite = $_GET['filtrePriorite'] ?? '';
$recherche = $_GET['recherche'] ?? '';

$tabTachesFiltres = array_filter($tabTaches, function($t) use ($filtreStatut, $filtrePriorite, $recherche) {
    if (!is_array($t)) return false;
    if ($filtreStatut && $t['statut'] !== $filtreStatut) return false;
    if ($filtrePriorite && $t['priorite'] !== $filtrePriorite) return false;
    if ($recherche && stripos($t['titre'], $recherche) === false && stripos($t['description'], $recherche) === false) return false;
    return true;
});

// STATISTIQUES
$total = count($tabTaches);
$terminees = count(array_filter($tabTaches, fn($t) => $t['statut'] === 'terminée'));
$pourcentageTerminees = $total > 0 ? round(($terminees/$total)*100, 1) : 0;
$enRetard = count(array_filter($tabTaches, fn($t) => $t['statut'] !== 'terminée' && $t['dateLimite'] < date('Y-m-d')));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
<div class="container">
    <h2 class="mb-4 text-center fw-bold">Gestion des Tâches</h2>

    <!-- FORMULAIRE -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="titre" class="form-control" placeholder="Titre" required>
                </div>
                <div class="col-md-3">
                    <input type="text" name="description" class="form-control" placeholder="Description">
                </div>
                <div class="col-md-2">
                    <select name="priorite" class="form-select">
                        <option value="basse">Basse</option>
                        <option value="moyenne">Moyenne</option>
                        <option value="haute">Haute</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="dateLimite" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="btnEnregistrer" class="btn btn-primary w-100">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- FILTRE & RECHERCHE -->
    <form method="GET" class="row g-3 mb-3">
        <div class="col-md-3">
            <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" class="form-control" placeholder="Recherche...">
        </div>
        <div class="col-md-3">
            <select name="filtreStatut" class="form-select">
                <option value="">Statut</option>
                <option value="à faire" <?= $filtreStatut==='à faire'?'selected':'' ?>>À faire</option>
                <option value="en cours" <?= $filtreStatut==='en cours'?'selected':'' ?>>En cours</option>
                <option value="terminée" <?= $filtreStatut==='terminée'?'selected':'' ?>>Terminée</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="filtrePriorite" class="form-select">
                <option value="">Priorité</option>
                <option value="basse" <?= $filtrePriorite==='basse'?'selected':'' ?>>Basse</option>
                <option value="moyenne" <?= $filtrePriorite==='moyenne'?'selected':'' ?>>Moyenne</option>
                <option value="haute" <?= $filtrePriorite==='haute'?'selected':'' ?>>Haute</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-secondary w-100">Filtrer</button>
        </div>
    </form>

    <!-- STATISTIQUES -->
    <div class="mb-3">
        <span class="badge bg-primary">Total: <?= $total ?></span>
        <span class="badge bg-success">Terminées: <?= $terminees ?> (<?= $pourcentageTerminees ?>%)</span>
        <span class="badge bg-danger">En retard: <?= $enRetard ?></span>
    </div>

    <!-- TABLEAU DES TÂCHES -->
    <table class="table table-bordered table-striped shadow-sm">
        <thead class="table-dark">
            <tr>
                <th>Tâche</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tabTachesFiltres as $t): ?>
            <?php if (!is_array($t)) continue; ?>
            <?php $retard = $t['statut'] !== 'terminée' && $t['dateLimite'] < date('Y-m-d'); ?>
            <tr class="<?= $retard?'table-danger':'' ?>">
                <td>
                    <strong><?= htmlspecialchars($t['titre']) ?></strong><br>
                    <small><?= htmlspecialchars($t['description']) ?></small><br>
                    <small class="text-danger">Limite : <?= htmlspecialchars($t['dateLimite']) ?></small>
                </td>
                <td><?= htmlspecialchars($t['priorite']) ?></td>
                <td>
                    <span class="badge
                        <?= $t['statut'] === 'terminée' ? 'bg-success' :
                           ($t['statut'] === 'en cours' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                        <?= htmlspecialchars($t['statut']) ?>
                    </span>
                </td>
                <td>
                    <a href="index.php?action=update&id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">➜</a>
                    <a href="index.php?action=delete&id=<?= $t['id'] ?>"
                       class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Supprimer cette tâche ?')">🗑</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

</div>
</body>
</html>
