<?php
require_once __DIR__ . '/auth_admin.php';

$adminTitle = 'Produits & Stocks';
$adminActive = 'produits';

$success = '';
$error = '';

/**
 * Gère l'upload éventuel d'une image ou récupère le chemin saisi.
 */
function ajouterImage(array $file, string $manualUrl, string &$uploadError): string
{
    if (!empty($file['name']) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'Erreur lors de l\'envoi du fichier image.';
            return '';
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            $uploadError = 'Format d\'image non autorisé (jpg, png, webp, gif uniquement).';
            return '';
        }

        $targetDir = __DIR__ . '/../assets/images';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $fileName = 'prod_' . uniqid() . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $targetDir . '/' . $fileName)) {
            $uploadError = 'Impossible d\'enregistrer l\'image sur le serveur.';
            return '';
        }

        return 'assets/images/' . $fileName;
    }

    return trim($manualUrl);
}

/**
 * Enregistre plusieurs images secondaires (galerie) pour un produit.
 * Si le produit n'a pas encore d'image principale, la première devient principale.
 */
function ajouterImagesGalerie(array $files, int $idProduit, bool $hasMainImage, PDO $conn, string &$uploadError): void
{
    if (empty($files['name']) || !is_array($files['name'])) {
        return;
    }

    $nbFiles = count($files['name']);
    for ($i = 0; $i < $nbFiles; $i++) {
        if (empty($files['name'][$i]) || ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $singleFile = [
            'name'     => $files['name'][$i],
            'tmp_name' => $files['tmp_name'][$i],
            'error'    => $files['error'][$i],
        ];

        $fileError = '';
        $url = ajouterImage($singleFile, '', $fileError);

        if ($fileError !== '') {
            $uploadError = $fileError;
            return;
        }

        if ($url !== '') {
            $estPrincipale = $hasMainImage ? 0 : 1;
            $stmtImg = $conn->prepare('INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit)
                                       VALUES (?, ?, ?)');
            $stmtImg->execute([$url, $estPrincipale, $idProduit]);
            $hasMainImage = true;
        }
    }
}

/**
 * Supprime un fichier image local du disque s'il n'est plus référencé en base.
 */
function supprimerImageLocale(string $url, PDO $conn): void
{
    if ($url === '' || preg_match('#^https?://#i', $url) || strpos($url, '..') !== false) {
        return;
    }

    $stmtRef = $conn->prepare('SELECT COUNT(*) FROM ImagesProduits WHERE urlImage = ?');
    $stmtRef->execute([$url]);
    if ((int) $stmtRef->fetchColumn() > 0) {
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
            // 1. Ajouter un produit
            case 'add_prod':
                $nom = trim($_POST['nomProduit'] ?? '');
                $description = trim($_POST['descriptionProduit'] ?? '');
                $surfaceRaw = trim($_POST['surfaceProduit'] ?? '');
                $surface = $surfaceRaw === '' ? null : (float) $surfaceRaw;
                $prix = (float) ($_POST['prixProduit'] ?? -1);
                $stock = (int) ($_POST['stock'] ?? 0);
                $estDispo = isset($_POST['estDispo']) ? 1 : 0;
                $estPack = isset($_POST['estPack']) ? 1 : 0;
                $marqueRaw = trim($_POST['nomMarque'] ?? '');
                $marque = $marqueRaw === '' ? null : $marqueRaw;
                $idSousCat = (int) ($_POST['idSousCategorie'] ?? 0);
                $idPromoRaw = (int) ($_POST['idPromo'] ?? 0);
                $idPromo = $idPromoRaw > 0 ? $idPromoRaw : null;

                $uploadError = '';
                $imageUrl = ajouterImage($_FILES['imageFile'] ?? [], $_POST['urlImage'] ?? '', $uploadError);

                if ($uploadError !== '') {
                    $error = $uploadError;
                } elseif ($nom === '' || $prix < 0 || $stock < 0 || $idSousCat <= 0) {
                    $error = 'Veuillez remplir correctement le nom, le prix, le stock et la sous-catégorie.';
                } else {
                    $conn->beginTransaction();

                    $stmt = $conn->prepare('INSERT INTO Produits (nomProduit, descriptionProduit, surfaceProduit, prixProduit, estDispo, stock, estPack, dateAjout, nomMarque, idSousCategorie, idPromo)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)');
                    $stmt->execute([$nom, $description, $surface, $prix, $estDispo, $stock, $estPack, $marque, $idSousCat, $idPromo]);

                    $newId = (int) $conn->lastInsertId();
                    $hasMainImage = false;

                    if ($imageUrl !== '') {
                        $stmtImg = $conn->prepare('INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit)
                                                   VALUES (?, 1, ?)');
                        $stmtImg->execute([$imageUrl, $newId]);
                        $hasMainImage = true;
                    }

                    $galleryError = '';
                    ajouterImagesGalerie($_FILES['galleryFiles'] ?? [], $newId, $hasMainImage, $conn, $galleryError);

                    if ($galleryError !== '') {
                        $conn->rollBack();
                        $error = $galleryError;
                    } else {
                        $conn->commit();
                        $success = 'Produit « ' . $nom . ' » ajouté au catalogue.';
                    }
                }
                break;

            // 2. Modifier un produit existant
            case 'edit_prod':
                $id = (int) ($_POST['idProduit'] ?? 0);
                $nom = trim($_POST['nomProduit'] ?? '');
                $description = trim($_POST['descriptionProduit'] ?? '');
                $surfaceRaw = trim($_POST['surfaceProduit'] ?? '');
                $surface = $surfaceRaw === '' ? null : (float) $surfaceRaw;
                $prix = (float) ($_POST['prixProduit'] ?? -1);
                $stock = (int) ($_POST['stock'] ?? 0);
                $estDispo = isset($_POST['estDispo']) ? 1 : 0;
                $estPack = isset($_POST['estPack']) ? 1 : 0;
                $marqueRaw = trim($_POST['nomMarque'] ?? '');
                $marque = $marqueRaw === '' ? null : $marqueRaw;
                $idSousCat = (int) ($_POST['idSousCategorie'] ?? 0);
                $idPromoRaw = (int) ($_POST['idPromo'] ?? 0);
                $idPromo = $idPromoRaw > 0 ? $idPromoRaw : null;

                $uploadError = '';
                $imageUrl = ajouterImage($_FILES['imageFile'] ?? [], $_POST['urlImage'] ?? '', $uploadError);

                if ($uploadError !== '') {
                    $error = $uploadError;
                } elseif ($id <= 0 || $nom === '' || $prix < 0 || $stock < 0 || $idSousCat <= 0) {
                    $error = 'Données invalides pour la modification du produit.';
                } else {
                    $conn->beginTransaction();

                    $stmt = $conn->prepare('UPDATE Produits
                                            SET nomProduit = ?, descriptionProduit = ?, surfaceProduit = ?, prixProduit = ?, estDispo = ?, stock = ?, estPack = ?, nomMarque = ?, idSousCategorie = ?, idPromo = ?
                                            WHERE idProduit = ?');
                    $stmt->execute([$nom, $description, $surface, $prix, $estDispo, $stock, $estPack, $marque, $idSousCat, $idPromo, $id]);

                    // Si le produit n'est plus un pack, on vide sa composition
                    if ($estPack === 0) {
                        $stmtClearPack = $conn->prepare('DELETE FROM CompositionPack
                                                         WHERE idPack = ?');
                        $stmtClearPack->execute([$id]);
                    }

                    $stmtCheckImg = $conn->prepare('SELECT urlImage FROM ImagesProduits
                                                    WHERE idProduit = ?
                                                    AND estPrincipale = 1
                                                    LIMIT 1');
                    $stmtCheckImg->execute([$id]);
                    $oldMainUrl = $stmtCheckImg->fetchColumn();
                    $hasMainImage = $oldMainUrl !== false;

                    if ($imageUrl !== '') {
                        if ($hasMainImage) {
                            $stmtImg = $conn->prepare('UPDATE ImagesProduits
                                                       SET urlImage = ?
                                                       WHERE idProduit = ?
                                                       AND estPrincipale = 1');
                            $stmtImg->execute([$imageUrl, $id]);
                        } else {
                            $stmtImg = $conn->prepare('INSERT INTO ImagesProduits (urlImage, estPrincipale, idProduit)
                                                       VALUES (?, 1, ?)');
                            $stmtImg->execute([$imageUrl, $id]);
                            $hasMainImage = true;
                        }
                    }

                    $galleryError = '';
                    ajouterImagesGalerie($_FILES['galleryFiles'] ?? [], $id, $hasMainImage, $conn, $galleryError);

                    if ($galleryError !== '') {
                        $conn->rollBack();
                        $error = $galleryError;
                    } else {
                        $conn->commit();
                        if ($imageUrl !== '' && $oldMainUrl !== false && $oldMainUrl !== $imageUrl) {
                            supprimerImageLocale((string) $oldMainUrl, $conn);
                        }
                        $success = 'Produit « ' . $nom . ' » mis à jour.';
                    }
                }
                break;

            // 3. Définir une image comme principale
            case 'set_main_image':
                $idProd = (int) ($_POST['idProduit'] ?? 0);
                $idImg = (int) ($_POST['idImageProduit'] ?? 0);

                if ($idProd > 0 && $idImg > 0) {
                    $conn->beginTransaction();

                    $stmtReset = $conn->prepare('UPDATE ImagesProduits
                                                 SET estPrincipale = 0
                                                 WHERE idProduit = ?');
                    $stmtReset->execute([$idProd]);

                    $stmtMain = $conn->prepare('UPDATE ImagesProduits
                                                SET estPrincipale = 1
                                                WHERE idImageProduit = ?
                                                AND idProduit = ?');
                    $stmtMain->execute([$idImg, $idProd]);

                    $conn->commit();
                    $success = 'Image principale mise à jour.';
                }
                break;

            // 4. Supprimer une image de la galerie
            case 'delete_image':
                $idProd = (int) ($_POST['idProduit'] ?? 0);
                $idImg = (int) ($_POST['idImageProduit'] ?? 0);

                if ($idProd > 0 && $idImg > 0) {
                    $conn->beginTransaction();

                    $stmtCheck = $conn->prepare('SELECT estPrincipale, urlImage FROM ImagesProduits
                                                 WHERE idImageProduit = ?
                                                 AND idProduit = ?');
                    $stmtCheck->execute([$idImg, $idProd]);
                    $imgInfo = $stmtCheck->fetch();

                    if ($imgInfo) {
                        $wasMain = (int) $imgInfo['estPrincipale'] === 1;

                        $stmtDel = $conn->prepare('DELETE FROM ImagesProduits
                                                   WHERE idImageProduit = ?
                                                   AND idProduit = ?');
                        $stmtDel->execute([$idImg, $idProd]);

                        // Si on a supprimé l'image principale, la première image restante prend le relais
                        if ($wasMain) {
                            $stmtPromote = $conn->prepare('UPDATE ImagesProduits
                                                           SET estPrincipale = 1
                                                           WHERE idProduit = ?
                                                           ORDER BY idImageProduit ASC
                                                           LIMIT 1');
                            $stmtPromote->execute([$idProd]);
                        }

                        $conn->commit();
                        supprimerImageLocale((string) $imgInfo['urlImage'], $conn);
                        $success = 'Image supprimée.';
                    } else {
                        $conn->rollBack();
                        $error = 'Image introuvable.';
                    }
                }
                break;

            // 5. Mise à jour rapide du stock et de la disponibilité depuis le tableau
            case 'quick_stock':
                $id = (int) ($_POST['idProduit'] ?? 0);
                $stock = (int) ($_POST['stock'] ?? 0);
                $estDispo = isset($_POST['estDispo']) ? 1 : 0;

                if ($id <= 0 || $stock < 0) {
                    $error = 'Valeur de stock invalide.';
                } else {
                    $stmt = $conn->prepare('UPDATE Produits
                                            SET stock = ?, estDispo = ?
                                            WHERE idProduit = ?');
                    $stmt->execute([$stock, $estDispo, $id]);
                    $success = 'Stock et disponibilité mis à jour.';
                }
                break;

            // 6. Supprimer un produit
            case 'delete_prod':
                $id = (int) ($_POST['idProduit'] ?? 0);
                if ($id > 0) {
                    $conn->beginTransaction();

                    $stmtUrls = $conn->prepare('SELECT urlImage FROM ImagesProduits
                                                WHERE idProduit = ?');
                    $stmtUrls->execute([$id]);
                    $urlsASupprimer = $stmtUrls->fetchAll(PDO::FETCH_COLUMN);

                    $stmtImg = $conn->prepare('DELETE FROM ImagesProduits
                                               WHERE idProduit = ?');
                    $stmtImg->execute([$id]);

                    $stmt = $conn->prepare('DELETE FROM Produits
                                            WHERE idProduit = ?');
                    $stmt->execute([$id]);

                    if ($stmt->rowCount() === 0) {
                        $conn->rollBack();
                        $error = 'Produit introuvable.';
                    } else {
                        $conn->commit();
                        foreach ($urlsASupprimer as $url) {
                            supprimerImageLocale((string) $url, $conn);
                        }
                        $success = 'Produit supprimé du catalogue.';
                    }
                }
                break;

            // 7. Ajouter un produit dans un pack
            case 'add_pack_item':
                $idPack = (int) ($_POST['idPack'] ?? 0);
                $idProduit = (int) ($_POST['idProduit'] ?? 0);

                if ($idPack <= 0 || $idProduit <= 0 || $idPack === $idProduit) {
                    $error = 'Sélection invalide pour la composition du pack.';
                } else {
                    $stmtCheckPack = $conn->prepare('SELECT estPack FROM Produits WHERE idProduit = ?');
                    $stmtCheckPack->execute([$idPack]);

                    $stmtCheckProd = $conn->prepare('SELECT estPack FROM Produits WHERE idProduit = ?');
                    $stmtCheckProd->execute([$idProduit]);
                    $prodEstPack = $stmtCheckProd->fetchColumn();

                    if ((int) $stmtCheckPack->fetchColumn() !== 1) {
                        $error = 'Ce produit n\'est pas un pack.';
                    } elseif ($prodEstPack === false) {
                        $error = 'Produit à ajouter introuvable.';
                    } elseif ((int) $prodEstPack === 1) {
                        $error = 'Impossible d\'inclure un pack à l\'intérieur d\'un autre pack.';
                    } else {
                        $stmtAddPack = $conn->prepare('INSERT INTO CompositionPack (idPack, idProduit)
                                                       VALUES (?, ?)');
                        $stmtAddPack->execute([$idPack, $idProduit]);
                        $success = 'Produit #' . $idProduit . ' ajouté au pack.';
                    }
                }
                break;

            // 8. Retirer un produit d'un pack
            case 'remove_pack_item':
                $idPack = (int) ($_POST['idPack'] ?? 0);
                $idProduit = (int) ($_POST['idProduit'] ?? 0);

                if ($idPack > 0 && $idProduit > 0) {
                    $stmtRemPack = $conn->prepare('DELETE FROM CompositionPack
                                                   WHERE idPack = ?
                                                   AND idProduit = ?');
                    $stmtRemPack->execute([$idPack, $idProduit]);
                    $success = 'Produit #' . $idProduit . ' retiré du pack.';
                }
                break;
        }
    } catch (PDOException $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        if ($ex->getCode() === '23000') {
            if ($action === 'add_pack_item') {
                $error = 'Ce produit fait déjà partie de ce pack.';
            } else {
                $error = 'Suppression impossible : ce produit est déjà présent dans une commande, un panier ou un avis. Passez-le plutôt en indisponible.';
            }
        } else {
            $error = 'Erreur SQL : ' . $ex->getMessage();
        }
    }
}

// Listes de référence pour les menus déroulants
$sousCategories = $conn->query('SELECT sc.idSousCategorie, sc.nomSousCategorie, c.nomCategorie
                                FROM SousCategories sc, Categories c
                                WHERE sc.idCategorie = c.idCategorie
                                ORDER BY c.nomCategorie ASC, sc.nomSousCategorie ASC')->fetchAll();

$promotions = $conn->query('SELECT idPromo, nomPromo, pourcentage
                            FROM Promotions
                            ORDER BY nomPromo ASC')->fetchAll();

$promosById = [];
foreach ($promotions as $promo) {
    $promosById[$promo['idPromo']] = $promo;
}

// Mode édition si ?edit=<idProduit> est présent dans l'URL
$editProduit = null;
$editImages = [];
$packItems = [];
$produitsPourPack = [];
$editId = (int) ($_GET['edit'] ?? 0);

if ($editId > 0) {
    $stmtEdit = $conn->prepare('SELECT p.*, ip.urlImage
                                FROM Produits p
                                LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                                WHERE p.idProduit = ?');
    $stmtEdit->execute([$editId]);
    $editProduit = $stmtEdit->fetch() ?: null;

    if ($editProduit) {
        $stmtImgs = $conn->prepare('SELECT idImageProduit, urlImage, estPrincipale
                                    FROM ImagesProduits
                                    WHERE idProduit = ?
                                    ORDER BY estPrincipale DESC, idImageProduit ASC');
        $stmtImgs->execute([$editId]);
        $editImages = $stmtImgs->fetchAll();

        if ((int) $editProduit['estPack'] === 1) {
            $stmtPack = $conn->prepare('SELECT p.idProduit, p.nomProduit, p.prixProduit, p.stock
                                        FROM CompositionPack cp, Produits p
                                        WHERE cp.idProduit = p.idProduit
                                        AND cp.idPack = ?
                                        ORDER BY p.nomProduit ASC');
            $stmtPack->execute([$editId]);
            $packItems = $stmtPack->fetchAll();

            $idsDansPack = [];
            foreach ($packItems as $item) {
                $idsDansPack[] = (int) $item['idProduit'];
            }

            $stmtDispoPack = $conn->prepare('SELECT idProduit, nomProduit, prixProduit
                                             FROM Produits
                                             WHERE estPack = 0
                                             AND idProduit <> ?
                                             ORDER BY nomProduit ASC');
            $stmtDispoPack->execute([$editId]);
            foreach ($stmtDispoPack->fetchAll() as $pDispo) {
                if (!in_array((int) $pDispo['idProduit'], $idsDansPack, true)) {
                    $produitsPourPack[] = $pDispo;
                }
            }
        }
    }
}

// Filtre de recherche optionnel
$search = trim($_GET['q'] ?? '');
$filterSub = (int) ($_GET['sub'] ?? 0);

$sqlProduits = 'SELECT p.*, sc.nomSousCategorie, c.nomCategorie, ip.urlImage
                FROM Produits p
                LEFT JOIN ImagesProduits ip ON ip.idProduit = p.idProduit AND ip.estPrincipale = 1
                JOIN SousCategories sc ON p.idSousCategorie = sc.idSousCategorie
                JOIN Categories c ON sc.idCategorie = c.idCategorie
                WHERE 1 = 1';
$params = [];

if ($search !== '') {
    $sqlProduits .= ' AND (p.nomProduit LIKE ? OR p.nomMarque LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($filterSub > 0) {
    $sqlProduits .= ' AND p.idSousCategorie = ?';
    $params[] = $filterSub;
}

$sqlProduits .= ' ORDER BY p.idProduit DESC';

$stmtProds = $conn->prepare($sqlProduits);
$stmtProds->execute($params);
$produits = $stmtProds->fetchAll();

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<section class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h2 style="margin: 0;">
            <?= $editProduit ? 'Modifier le produit #' . (int) $editProduit['idProduit'] : 'Ajouter un nouveau produit' ?>
        </h2>
        <?php if ($editProduit): ?>
            <a href="produits.php" class="btn btn-secondary">Annuler la modification</a>
        <?php endif; ?>
    </div>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?= $editProduit ? 'edit_prod' : 'add_prod' ?>">
        <?php if ($editProduit): ?>
            <input type="hidden" name="idProduit" value="<?= (int) $editProduit['idProduit'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="nomProduit">Nom du produit *</label>
                <input
                    id="nomProduit"
                    type="text"
                    name="nomProduit"
                    value="<?= htmlspecialchars($editProduit['nomProduit'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : Parcelle Cráter Tycho, Combinaison EVA..."
                    required
                >
            </div>

            <div class="form-group">
                <label for="idSousCategorie">Catégorie / Sous-catégorie *</label>
                <select id="idSousCategorie" name="idSousCategorie" required>
                    <option value="">-- Choisir une sous-catégorie --</option>
                    <?php foreach ($sousCategories as $sc): ?>
                        <option
                            value="<?= (int) $sc['idSousCategorie'] ?>"
                            <?= (($editProduit['idSousCategorie'] ?? 0) == $sc['idSousCategorie']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($sc['nomCategorie'] . ' > ' . $sc['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="prixProduit">Prix (€) *</label>
                <input
                    id="prixProduit"
                    type="number"
                    step="0.01"
                    min="0"
                    name="prixProduit"
                    value="<?= htmlspecialchars((string) ($editProduit['prixProduit'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : 149.90"
                    required
                >
            </div>

            <div class="form-group">
                <label for="stock">Stock disponible *</label>
                <input
                    id="stock"
                    type="number"
                    min="0"
                    name="stock"
                    value="<?= htmlspecialchars((string) ($editProduit['stock'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="nomMarque">Marque (optionnel)</label>
                <input
                    id="nomMarque"
                    type="text"
                    name="nomMarque"
                    value="<?= htmlspecialchars($editProduit['nomMarque'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : The Star Land Co., AstroGear..."
                >
            </div>

            <div class="form-group">
                <label for="surfaceProduit">Surface en m² (optionnel — parcelles)</label>
                <input
                    id="surfaceProduit"
                    type="number"
                    step="0.01"
                    min="0"
                    name="surfaceProduit"
                    value="<?= htmlspecialchars((string) ($editProduit['surfaceProduit'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ex : 500"
                >
            </div>

            <div class="form-group">
                <label for="idPromo">Promotion (optionnel)</label>
                <select id="idPromo" name="idPromo">
                    <option value="0">-- Aucune promotion --</option>
                    <?php foreach ($promotions as $promo): ?>
                        <option
                            value="<?= (int) $promo['idPromo'] ?>"
                            <?= (($editProduit['idPromo'] ?? 0) == $promo['idPromo']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($promo['nomPromo'], ENT_QUOTES, 'UTF-8') ?> (-<?= number_format((float) $promo['pourcentage'], 2, ',', ' ') ?> %)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="imageFile">Image principale (fichier ou chemin)</label>
                <input id="imageFile" type="file" name="imageFile" accept="image/*">
                <input
                    type="text"
                    name="urlImage"
                    value="<?= htmlspecialchars($editProduit['urlImage'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ou chemin : assets/images/exemple.webp"
                >
            </div>

            <div class="form-group">
                <label for="galleryFiles">Images secondaires / galerie (plusieurs fichiers possibles)</label>
                <input id="galleryFiles" type="file" name="galleryFiles[]" accept="image/*" multiple>
            </div>
        </div>

        <div class="form-group">
            <label for="descriptionProduit">Description</label>
            <textarea
                id="descriptionProduit"
                name="descriptionProduit"
                rows="3"
                placeholder="Caractéristiques, localisation de la parcelle, contenu du pack..."
            ><?= htmlspecialchars($editProduit['descriptionProduit'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div style="display: flex; gap: 20px; align-items: center; flex-wrap: wrap; margin-bottom: 16px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input
                    type="checkbox"
                    name="estDispo"
                    <?= ($editProduit === null || (int) $editProduit['estDispo'] === 1) ? 'checked' : '' ?>
                >
                Produit disponible à la vente
            </label>

            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input
                    type="checkbox"
                    name="estPack"
                    <?= ($editProduit !== null && (int) $editProduit['estPack'] === 1) ? 'checked' : '' ?>
                >
                Ce produit est un pack
            </label>
        </div>

        <button type="submit" class="btn">
            <?= $editProduit ? 'Enregistrer les modifications' : 'Ajouter le produit' ?>
        </button>
    </form>

    <?php if ($editProduit && !empty($editImages)): ?>
        <hr style="border: 0; border-top: 1px solid #27272a; margin: 22px 0 16px;">
        <h3 style="margin: 0 0 12px; font-size: 1rem;">Galerie du produit (<?= count($editImages) ?>)</h3>
        <div style="display: flex; gap: 14px; flex-wrap: wrap;">
            <?php foreach ($editImages as $img): ?>
                <?php $isMain = (int) $img['estPrincipale'] === 1; ?>
                <div style="width: 150px; background: #18181b; border: 1px solid <?= $isMain ? '#7c3aed' : '#3f3f46' ?>; border-radius: 8px; padding: 8px; display: flex; flex-direction: column; gap: 8px;">
                    <img
                        src="../<?= htmlspecialchars($img['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        style="width: 100%; height: 100px; object-fit: cover; border-radius: 6px;"
                    >

                    <?php if ($isMain): ?>
                        <span class="badge badge-purple" style="text-align: center;">Principale</span>
                    <?php else: ?>
                        <form method="post" action="produits.php?edit=<?= (int) $editProduit['idProduit'] ?>">
                            <input type="hidden" name="action" value="set_main_image">
                            <input type="hidden" name="idProduit" value="<?= (int) $editProduit['idProduit'] ?>">
                            <input type="hidden" name="idImageProduit" value="<?= (int) $img['idImageProduit'] ?>">
                            <button type="submit" class="btn btn-secondary" style="width: 100%; padding: 5px 8px; font-size: 0.8rem;">
                                Mettre principale
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="produits.php?edit=<?= (int) $editProduit['idProduit'] ?>" onsubmit="return confirm('Supprimer cette image ?');">
                        <input type="hidden" name="action" value="delete_image">
                        <input type="hidden" name="idProduit" value="<?= (int) $editProduit['idProduit'] ?>">
                        <input type="hidden" name="idImageProduit" value="<?= (int) $img['idImageProduit'] ?>">
                        <button type="submit" class="btn btn-danger" style="width: 100%; padding: 5px 8px; font-size: 0.8rem;">
                            Supprimer
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($editProduit && (int) $editProduit['estPack'] === 1): ?>
        <?php
            $idPackEdit = (int) $editProduit['idProduit'];
            $sommeIndividuelle = 0.0;
            foreach ($packItems as $item) {
                $sommeIndividuelle += (float) $item['prixProduit'];
            }
        ?>
        <hr style="border: 0; border-top: 1px solid #27272a; margin: 22px 0 16px;">

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1rem;">
                Composition du pack (<?= count($packItems) ?> produit<?= count($packItems) > 1 ? 's' : '' ?>)
            </h3>

            <?php if (!empty($produitsPourPack)): ?>
                <form method="post" action="produits.php?edit=<?= $idPackEdit ?>" class="inline-form">
                    <input type="hidden" name="action" value="add_pack_item">
                    <input type="hidden" name="idPack" value="<?= $idPackEdit ?>">
                    <select name="idProduit" required style="max-width: 300px;">
                        <option value="">-- Ajouter un produit au pack --</option>
                        <?php foreach ($produitsPourPack as $pDispo): ?>
                            <option value="<?= (int) $pDispo['idProduit'] ?>">
                                <?= htmlspecialchars($pDispo['nomProduit'], ENT_QUOTES, 'UTF-8') ?>
                                (<?= number_format((float) $pDispo['prixProduit'], 2, ',', ' ') ?> €)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary">Ajouter</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($packItems)): ?>
            <p style="color: #a1a1aa; margin: 0;">Aucun produit n'est encore associé à ce pack.</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produit inclus</th>
                            <th>Prix unitaire</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($packItems as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= number_format((float) $item['prixProduit'], 2, ',', ' ') ?> €</td>
                                <td><?= (int) $item['stock'] ?></td>
                                <td>
                                    <form method="post" action="produits.php?edit=<?= $idPackEdit ?>">
                                        <input type="hidden" name="action" value="remove_pack_item">
                                        <input type="hidden" name="idPack" value="<?= $idPackEdit ?>">
                                        <input type="hidden" name="idProduit" value="<?= (int) $item['idProduit'] ?>">
                                        <button type="submit" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.82rem;">
                                            Retirer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 10px; font-size: 0.88rem; color: #a1a1aa;">
                Valeur cumulée hors pack : <strong><?= number_format($sommeIndividuelle, 2, ',', ' ') ?> €</strong>
                — Prix du pack : <strong><?= number_format((float) $editProduit['prixProduit'], 2, ',', ' ') ?> €</strong>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="admin-card" style="margin-top: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
        <h2 style="margin: 0;">Catalogue des produits (<?= count($produits) ?>)</h2>

        <form method="get" class="inline-form">
            <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Rechercher un nom ou une marque..."
            >
            <select name="sub">
                <option value="0">Toutes les sous-catégories</option>
                <?php foreach ($sousCategories as $sc): ?>
                    <option value="<?= (int) $sc['idSousCategorie'] ?>" <?= $filterSub === (int) $sc['idSousCategorie'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sc['nomCategorie'] . ' > ' . $sc['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Filtrer</button>
            <?php if ($search !== '' || $filterSub > 0): ?>
                <a href="produits.php" class="btn btn-secondary">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($produits)): ?>
        <p style="color: #a1a1aa; margin: 0;">Aucun produit trouvé.</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock &amp; Dispo</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $prod): ?>
                        <?php
                            $idProd = (int) $prod['idProduit'];
                            $stock = (int) $prod['stock'];
                            $dispo = (int) $prod['estDispo'] === 1;
                            $promo = $prod['idPromo'] ? ($promosById[$prod['idPromo']] ?? null) : null;
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <?php if (!empty($prod['urlImage'])): ?>
                                        <img
                                            src="../<?= htmlspecialchars($prod['urlImage'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt=""
                                            style="width: 46px; height: 46px; object-fit: cover; border-radius: 6px; border: 1px solid #3f3f46;"
                                        >
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= htmlspecialchars($prod['nomProduit'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <div style="font-size: 0.82rem; color: #a1a1aa; margin-top: 3px;">
                                            #<?= $idProd ?>
                                            <?php if (!empty($prod['nomMarque'])): ?>
                                                • <?= htmlspecialchars($prod['nomMarque'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php endif; ?>
                                            <?php if ($prod['surfaceProduit'] !== null): ?>
                                                • <?= number_format((float) $prod['surfaceProduit'], 0, ',', ' ') ?> m²
                                            <?php endif; ?>
                                            <?php if ((int) $prod['estPack'] === 1): ?>
                                                <span class="badge badge-purple" style="margin-left: 4px;">Pack</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div style="font-size: 0.88rem;">
                                    <?= htmlspecialchars($prod['nomCategorie'], ENT_QUOTES, 'UTF-8') ?><br>
                                    <span style="color: #a1a1aa;"><?= htmlspecialchars($prod['nomSousCategorie'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </td>

                            <td>
                                <strong><?= number_format((float) $prod['prixProduit'], 2, ',', ' ') ?> €</strong>
                                <?php if ($promo): ?>
                                    <div style="margin-top: 4px;">
                                        <span class="badge badge-orange">
                                            <?= htmlspecialchars($promo['nomPromo'], ENT_QUOTES, 'UTF-8') ?> (-<?= number_format((float) $promo['pourcentage'], 2, ',', ' ') ?> %)
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <form method="post" class="inline-form" style="gap: 6px;">
                                    <input type="hidden" name="action" value="quick_stock">
                                    <input type="hidden" name="idProduit" value="<?= $idProd ?>">
                                    <input
                                        type="number"
                                        name="stock"
                                        min="0"
                                        value="<?= $stock ?>"
                                        style="width: 72px; min-width: 72px;"
                                        aria-label="Stock"
                                    >
                                    <label style="display: flex; align-items: center; gap: 4px; font-size: 0.85rem; cursor: pointer;">
                                        <input type="checkbox" name="estDispo" <?= $dispo ? 'checked' : '' ?>>
                                        Dispo
                                    </label>
                                    <button type="submit" class="btn btn-secondary" style="padding: 6px 10px;">OK</button>
                                </form>

                                <div style="margin-top: 6px;">
                                    <?php if (!$dispo): ?>
                                        <span class="badge badge-red">Indisponible</span>
                                    <?php elseif ($stock === 0): ?>
                                        <span class="badge badge-red">Rupture (0)</span>
                                    <?php else: ?>
                                        <span class="badge badge-green">En stock (<?= $stock ?>)</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <a href="produits.php?edit=<?= $idProd ?>" class="btn btn-secondary">Modifier</a>

                                    <form method="post" onsubmit="return confirm('Supprimer ce produit du catalogue ?');">
                                        <input type="hidden" name="action" value="delete_prod">
                                        <input type="hidden" name="idProduit" value="<?= $idProd ?>">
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