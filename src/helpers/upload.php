<?php
function uploadProductImage($file) {
    $targetDir = __DIR__ . '/../../public/assets/images/produits/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => "Erreur lors de l'envoi du fichier."];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['success' => false, 'error' => 'Format non autorisé (JPG, PNG, WEBP uniquement).'];
    }

    $fileName = uniqid('goodie_') . '.' . $ext;
    $targetPath = $targetDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName];
    }
    return ['success' => false, 'error' => "Erreur lors de l'envoi du fichier."];
}
