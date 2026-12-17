<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Modération des avis';
$adminActive = 'avis';

$success = '';
$error = '';

$statutsAutorises = ['En attente', 'Validé', 'Refusé'];

/**
 * Retourne la classe CSS de badge correspondant à un statut de modération.
 */
function badgeStatutAvis(string $statut): string
{
    switch ($statut) {
        case 'Validé':
            return 'badge-green';
        case 'Refusé':
            return 'badge-red';
        default:
            return 'badge-orange';
    }
}

/**
 * Génère l'affichage en étoiles pleines/vides pour une note sur 5.
 */
function afficherEtoiles(int $note): string
{
    $n = max(0, min(5, $note));
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}

/**
 * Supprime un fichier image local du disque (ignore les URLs externes).
 */
function supprimerImageLocale(string $url): void
{
    if ($url === '' || preg_match('#^https?://#i', $url) || strpos($url, '..') !== false) {
        return;
    }

    $chemin = __DIR__ . '/../' . ltrim($url, '/');
    if (is_file($chemin)) {
        @unlink($chemin);
    }
}

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        switch ($action) {
            // 1. Modifier le statut de modération d'un avis
            case 'update_statut':
                $idAvis = (int) ($_POST['idAvis'] ?? 0);
                $nouveauStatut = trim($_POST['statutModeration'] ?? '');

                if ($idAvis <= 0 || !in_array($nouveauStatut, $statutsAutorises, true)) {
                    $error = 'Statut ou identifiant d\'avis invalide.';
                } else {
                    $stmtUpd = $conn->prepare('UPDATE Avis
                                               SET statutModeration = ?
                                               WHERE idAvis = ?');
                    $stmtUpd->execute([$nouveauStatut, $idAvis]);

                    if ($stmtUpd->rowCount() === 0) {
                        $error = 'Avis introuvable ou statut inchangé.';
                    } else {
                        $success = 'Avis #' . $idAvis . ' passé en « ' . $nouveauStatut . ' ».';
                    }
                }
                break;

            // 2. Supprimer uniquement une photo associée à un avis
            case 'delete_image':
                $idImageAvis = (int) ($_POST['idImageAvis'] ?? 0);

                if ($idImageAvis <= 0) {
                    $error = 'Image invalide.';
                } else {
                    $stmtImg = $conn->prepare('SELECT urlImage FROM ImagesAvis
                                               WHERE idImageAvis = ?');
                    $stmtImg->execute([$idImageAvis]);
                    $urlImage = $stmtImg->fetchColumn();

                    if ($urlImage === false) {
                        $error = 'Image introuvable.';
                    } else {
                        $stmtDelImg = $conn->prepare('DELETE FROM ImagesAvis
                                                      WHERE idImageAvis = ?');
                        $stmtDelImg->execute([$idImageAvis]);

                        supprimerImageLocale((string) $urlImage);
                        $success = 'Photo #' . $idImageAvis . ' supprimée.';
                    }
                }
                break;

            // 3. Supprimer définitivement un avis (et ses photos en cascade)
            case 'delete_avis':
                $idAvis = (int) ($_POST['idAvis'] ?? 0);

                if ($idAvis <= 0) {
                    $error = 'Identifiant d\'avis invalide.';
                } else {
                    // Récupère les URLs avant le DELETE CASCADE pour nettoyer le disque
                    $stmtImgs = $conn->prepare('SELECT urlImage FROM ImagesAvis
                                                WHERE idAvis = ?');
                    $stmtImgs->execute([$idAvis]);
                    $urls = $stmtImgs->fetchAll(PDO::FETCH_COLUMN);

                    $stmtDel = $conn->prepare('DELETE FROM Avis
                                               WHERE idAvis = ?');
                    $stmtDel->execute([$idAvis]);

                    if ($stmtDel->rowCount() === 0) {
                        $error = 'Avis introuvable.';
                    } else {
                        foreach ($urls as $url) {
                            supprimerImageLocale((string) $url);
                        }
                        $success = 'Avis #' . $idAvis . ' supprimé définitivement.';
                    }
                }
                break;
        }
    } catch (PDOException $ex) {
        $error = 'Erreur SQL : ' . $ex->getMessage();
    }
}

// Compteurs par statut pour les raccourcis de modération
$compteurs = [
    'En attente' => 0,
    'Validé'     => 0,
    'Refusé'     => 0,
];

$stmtStats = $conn->query('SELECT statutModeration, COUNT(*) AS nb
                           FROM Avis
                           GROUP BY statutModeration');
foreach ($stmtStats->fetchAll() as $rowStat) {
    if (isset($compteurs[$rowStat['statutModeration']])) {
        $compteurs[$rowStat['statutModeration']] = (int) $rowStat['nb'];
    }
}
$totalAvis = array_sum($compteurs);

// Filtres GET
$search = trim($_GET['q'] ?? '');
$filterStatut = trim($_GET['statut'] ?? '');
$filterNote = (int) ($_GET['note'] ?? 0);

$sqlAvis = 'SELECT a.idAvis, a.commentaire, a.note, a.dateAvis, a.statutModeration, a.idUtilisateur, a.idProduit,u.nom, u.prenom, u.email, p.nomProduit
            FROM Avis a, Utilisateurs u, Produits p
            WHERE a.idUtilisateur = u.idUtilisateur
            AND a.idProduit = p.idProduit';
$params = [];

if ($search !== '') {
    $sqlAvis .= ' AND (p.nomProduit LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ? OR a.commentaire LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($filterStatut !== '' && in_array($filterStatut, $statutsAutorises, true)) {
    $sqlAvis .= ' AND a.statutModeration = ?';
    $params[] = $filterStatut;
}

if ($filterNote >= 1 && $filterNote <= 5) {
    $sqlAvis .= ' AND a.note = ?';
    $params[] = $filterNote;
}

$sqlAvis .= " ORDER BY FIELD(a.statutModeration, 'En attente', 'Validé', 'Refusé'), a.dateAvis DESC, a.idAvis DESC";

$stmtAvis = $conn->prepare($sqlAvis);
$stmtAvis->execute($params);
$avisList = $stmtAvis->fetchAll();

// Récupère les images associées aux avis affichés (regroupées par idAvis)
$imagesParAvis = [];
if (!empty($avisList)) {
    $idsAvis = [];
    foreach ($avisList as $a) {
        $idsAvis[] = (int) $a['idAvis'];
    }

    $placeholders = implode(', ', array_fill(0, count($idsAvis), '?'));
    $stmtImages = $conn->prepare("SELECT idImageAvis, urlImage, idAvis
                                  FROM ImagesAvis
                                  WHERE idAvis IN ($placeholders)
                                  ORDER BY idImageAvis ASC");
    $stmtImages->execute($idsAvis);

    foreach ($stmtImages->fetchAll() as $img) {
        $imagesParAvis[(int) $img['idAvis']][] = $img;
    }
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="admin-card" style="margin-bottom: 20px;">
    <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
        <a href="avis.php" class="btn <?= $filterStatut === '' ? '' : 'btn-secondary' ?>">
            Tous (<?= $totalAvis ?>)
        </a>
        <a href="avis.php?statut=<?= urlencode('En attente') ?>" class="btn <?= $filterStatut === 'En attente' ? '' : 'btn-secondary' ?>">
            En attente (<?= $compteurs['En attente'] ?>)
        </a>
        <a href="avis.php?statut=<?= urlencode('Validé') ?>" class="btn <?= $filterStatut === 'Validé' ? '' : 'btn-secondary' ?>">
            Validés (<?= $compteurs['Validé'] ?>)
        </a>
        <a href="avis.php?statut=<?= urlencode('Refusé') ?>" class="btn <?= $filterStatut === 'Refusé' ? '' : 'btn-secondary' ?>">
            Refusés (<?= $compteurs['Refusé'] ?>)
        </a>
    </div>
</section>

<section class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
        <h2 style="margin: 0;">Avis clients (<?= count($avisList) ?>)</h2>

        <form method="get" class="inline-form">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Produit, client ou mot-clé..."
            >
            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statutsAutorises as $st): ?>
                    <option value="<?= $st ?>" <?= $filterStatut === $st ? 'selected' : '' ?>>
                        <?= $st ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="note">
                <option value="0">Toutes les notes</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $filterNote === $i ? 'selected' : '' ?>>
                        <?= $i ?> étoile<?= $i > 1 ? 's' : '' ?>
                    </option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            <?php if ($search !== '' || $filterStatut !== '' || $filterNote > 0): ?>
                <a href="avis.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($avisList)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucun avis trouvé.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Produit &amp; Client</th>
                        <th>Note</th>
                        <th>Commentaire &amp; Photos</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($avisList as $avis): ?>
                        <?php
                            $idAvis = (int) $avis['idAvis'];
                            $note = (int) $avis['note'];
                            $photos = $imagesParAvis[$idAvis] ?? [];
                        ?>
                        <tr>
                            <td style="min-width: 200px;">
                                <strong><?= htmlspecialchars($avis['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div style="font-size: 0.84rem; color: #a1a1aa; margin-top: 4px;">
                                    Par
                                    <a href="utilisateurs.php?view=<?= (int) $avis['idUtilisateur'] ?>" style="color: #c4b5fd; text-decoration: none;">
                                        <?= htmlspecialchars($avis['prenom'] . ' ' . $avis['nom'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </div>
                                <div style="font-size: 0.78rem; color: #a1a1aa; margin-top: 2px;">
                                    #<?= $idAvis ?> • <?= date('d/m/Y à H:i', strtotime($avis['dateAvis'])) ?>
                                </div>
                            </td>

                            <td style="white-space: nowrap;">
                                <div style="color: #facc15; letter-spacing: 1px; font-size: 0.95rem;">
                                    <?= afficherEtoiles($note) ?>
                                </div>
                                <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                    <?= $note ?> / 5
                                </div>
                            </td>

                            <td style="max-width: 380px;">
                                <div style="line-height: 1.45;">
                                    <?= nl2br(htmlspecialchars($avis['commentaire'], ENT_QUOTES, 'UTF-8')) ?>
                                </div>

                                <?php if (!empty($photos)): ?>
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px;">
                                        <?php foreach ($photos as $photo): ?>
                                            <div style="position: relative; display: inline-block;">
                                                <a href="../<?= htmlspecialchars($photo['urlImage'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">
                                                    <img
                                                        src="../<?= htmlspecialchars($photo['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                                                        alt="Photo avis #<?= $idAvis ?>"
                                                        style="width: 54px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid #3f3f46; display: block;"
                                                    >
                                                </a>
                                                <form method="post" onsubmit="return confirm('Supprimer cette photo ?');" style="position: absolute; top: -6px; right: -6px; margin: 0;">
                                                    <input type="hidden" name="action" value="delete_image">
                                                    <input type="hidden" name="idImageAvis" value="<?= (int) $photo['idImageAvis'] ?>">
                                                    <button
                                                        type="submit"
                                                        title="Supprimer cette photo"
                                                        style="width: 20px; height: 20px; border-radius: 50%; border: none; background: #dc2626; color: #fff; font-size: 0.75rem; line-height: 1; cursor: pointer; padding: 0;"
                                                    >&times;</button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge <?= badgeStatutAvis($avis['statutModeration']) ?>">
                                    <?= htmlspecialchars($avis['statutModeration'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <?php if ($avis['statutModeration'] !== 'Validé'): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="update_statut">
                                            <input type="hidden" name="idAvis" value="<?= $idAvis ?>">
                                            <input type="hidden" name="statutModeration" value="Validé">
                                            <button type="submit" class="btn">Valider</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($avis['statutModeration'] !== 'Refusé'): ?>
                                        <form method="post">
                                            <input type="hidden" name="action" value="update_statut">
                                            <input type="hidden" name="idAvis" value="<?= $idAvis ?>">
                                            <input type="hidden" name="statutModeration" value="Refusé">
                                            <button type="submit" class="btn btn-secondary">Refuser</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="post" onsubmit="return confirm('Supprimer définitivement cet avis ?');">
                                        <input type="hidden" name="action" value="delete_avis">
                                        <input type="hidden" name="idAvis" value="<?= $idAvis ?>">
                                        <button type="submit" class="btn btn-danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>