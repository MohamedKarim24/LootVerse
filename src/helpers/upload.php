<?php
function uploadProductImage($file) {
    $targetDir = __DIR__ . '/../../public/assets/img/produits/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'Format non autorisé (JPG, PNG, WEBP uniquement).'];
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('goodie_') . '.' . $ext;
    $targetPath = $targetDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName];
    }
    return ['success' => false, 'error' => 'Erreur lors de l'envoi du fichier.'];
}
