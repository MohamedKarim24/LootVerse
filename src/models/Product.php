
<?php
require_once __DIR__ . '/../../config/database.php';

class Product
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getAll(?int $idLisence = null, ?int $idSeller = null, ?string $search = null, ?string $type = null): array
    {
        /* Filtre licence seul -> procédure stockée (curseur) */
        if ($idLisence !== null && $idSeller === null && $search === null && $type === null) {
            $stmt = $this->db->prepare("EXEC dbo.sp_produits_par_liscence ?");
            $stmt->execute([$idLisence]);
            $products = $stmt->fetchAll();

            foreach ($products as &$product) {
                $product['liscences'] = $this->getProductLisences((int)$product['id_product']);
                $product['image_url'] = $this->resolveImagePath($product['image_url'] ?? null);
            }
            unset($product);

            return $products;
        }

        $sql = "SELECT DISTINCT p.[id_product], p.[name], p.[desc_],
                p.[note], p.[prix], p.[quantity], p.[image_url]
                FROM dbo.[product] p";

        $joins = [];
        $wheres = ["p.[is_active] = 1"];
        $params = [];

        if (!empty($idLisence)) {
            $joins[] = "INNER JOIN dbo.[product_liscence] pl
                        ON p.[id_product] = pl.[id_product]";
            $wheres[] = "pl.[id_lisence] = :id_lisence";
            $params[':id_lisence'] = $idLisence;
        }

        if (!empty($idSeller)) {
            $joins[] = "INNER JOIN dbo.[product_seller] ps
                        ON p.[id_product] = ps.[id_product]";
            $wheres[] = "ps.[id_seller] = :id_seller";
            $params[':id_seller'] = $idSeller;
        }

        if (!empty($search)) {
            $wheres[] = "(p.[name] LIKE :search_name OR p.[desc_] LIKE :search_desc)";
            $params[':search_name'] = '%' . $search . '%';
            $params[':search_desc'] = '%' . $search . '%';
        }

        if (!empty($type)) {
            $wheres[] = "(p.[name] LIKE :type_name OR p.[desc_] LIKE :type_desc)";
            $params[':type_name'] = '%' . $type . '%';
            $params[':type_desc'] = '%' . $type . '%';
        }

        $sql .= " " . implode(" ", $joins)
              . " WHERE " . implode(" AND ", $wheres)
              . " ORDER BY p.[id_product] DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $product['liscences'] = $this->getProductLisences(
                (int)$product['id_product']
            );

            $product['image_url'] = $this->resolveImagePath(
                $product['image_url'] ?? null
            );
        }

        unset($product);

        return $products;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT [id_product], [name], [desc_], [note],
                    [prix], [quantity], [image_url]
             FROM dbo.[product]
             WHERE [id_product] = :id"
        );

        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch();

        if (!$product) {
            return null;
        }

        $product['liscences'] = $this->getProductLisences($id);
        $product['sellers'] = $this->getProductSellers($id);

        $product['image_url'] = $this->resolveImagePath(
            $product['image_url'] ?? null
        );

        return $product;
    }

    public function getProductLisences(int $idProduct): array
    {
        $sql = "SELECT l.[id_lisence], l.[name], l.[desc_]
                FROM dbo.[liscence] l
                INNER JOIN dbo.[product_liscence] pl
                ON l.[id_lisence] = pl.[id_lisence]
                WHERE pl.[id_product] = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idProduct]);

        return $stmt->fetchAll();
    }

    public function getProductSellers(int $idProduct): array
    {
        $sql = "SELECT s.[id_seller], s.[name], s.[email],
                       s.[phone], s.[desc_]
                FROM dbo.[seller] s
                INNER JOIN dbo.[product_seller] ps
                ON s.[id_seller] = ps.[id_seller]
                WHERE ps.[id_product] = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idProduct]);

        return $stmt->fetchAll();
    }

    public function create(
        string $name,
        ?string $desc,
        float $prix,
        int $quantity,
        array $lisenceIds = [],
        array $sellerIds = [],
        ?string $image = null
    ): int
    {
        $imageName = $image ? basename($image) : null;

        if ($imageName !== null) {
            $baseDir = __DIR__ . '/../../public/assets/images/produits/';
            if (!is_file($baseDir . $imageName)) {
                throw new RuntimeException("Image introuvable : $imageName");
            }
        }

        $stmt = $this->db->prepare(
            "DECLARE @id INT;
             EXEC dbo.sp_ajouter_produit
                @name = ?, @prix = ?, @quantity = ?, @desc_ = ?,
                @id_seller = ?, @id_lisence = ?, @image_url = ?,
                @id_product = @id OUTPUT;
             SELECT @id;"
        );
        $stmt->execute([
            $name,
            $prix,
            $quantity,
            $desc,
            $sellerIds ? (int)$sellerIds[0] : null,
            $lisenceIds ? (int)$lisenceIds[0] : null,
            $imageName
        ]);

        $nextId = (int)$stmt->fetchColumn();
        $stmt->closeCursor();

        if ($nextId <= 0) {
            throw new RuntimeException(
                "Impossible de récupérer l'identifiant du produit."
            );
        }

        /* la procédure a déjà lié le premier vendeur et la première licence */
        $stmtL = $this->db->prepare(
            "INSERT INTO dbo.[product_liscence] ([id_product], [id_lisence]) VALUES (?, ?)"
        );
        foreach (array_slice($lisenceIds, 1) as $lid) {
            $stmtL->execute([$nextId, (int)$lid]);
        }

        $stmtS = $this->db->prepare(
            "INSERT INTO dbo.[product_seller] ([id_seller], [id_product]) VALUES (?, ?)"
        );
        foreach (array_slice($sellerIds, 1) as $sid) {
            $stmtS->execute([(int)$sid, $nextId]);
        }

        return $nextId;
    }

    public function update(
        int $id,
        string $name,
        ?string $desc,
        float $prix,
        int $quantity,
        array $lisenceIds = [],
        array $sellerIds = [],
        ?string $image = null
    ): bool {
        $imageName = $image ? basename($image) : null;

        $this->db->beginTransaction();
        try {
            if ($imageName !== null) {
                $this->db->prepare(
                    "UPDATE dbo.[product] SET [name]=?, [desc_]=?, [prix]=?, [quantity]=?, [image_url]=? WHERE [id_product]=?"
                )->execute([$name, $desc, $prix, $quantity, $imageName, $id]);
            } else {
                $this->db->prepare(
                    "UPDATE dbo.[product] SET [name]=?, [desc_]=?, [prix]=?, [quantity]=? WHERE [id_product]=?"
                )->execute([$name, $desc, $prix, $quantity, $id]);
            }

            $this->db->prepare("DELETE FROM dbo.[product_liscence] WHERE [id_product] = ?")->execute([$id]);
            foreach ($lisenceIds as $lid) {
                $this->db->prepare("INSERT INTO dbo.[product_liscence] ([id_product], [id_lisence]) VALUES (?, ?)")
                    ->execute([$id, (int)$lid]);
            }

            $this->db->prepare("DELETE FROM dbo.[product_seller] WHERE [id_product] = ?")->execute([$id]);
            foreach ($sellerIds as $sid) {
                $this->db->prepare("INSERT INTO dbo.[product_seller] ([id_seller], [id_product]) VALUES (?, ?)")
                    ->execute([(int)$sid, $id]);
            }

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return true;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM dbo.[order_item] WHERE [id_product] = :id");
        $stmt->execute([':id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException("Impossible de supprimer : ce produit figure dans des commandes.");
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM dbo.[product_liscence] WHERE [id_product] = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM dbo.[product_seller] WHERE [id_product] = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM dbo.[review] WHERE [id_product] = :id")->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM dbo.[product] WHERE [id_product] = :id")->execute([':id' => $id]);
            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
        return true;
    }

    private function resolveImagePath(?string $image): string
    {
        $baseDir = __DIR__ . '/../../public/assets/images/produits/';

        $baseUrl = rtrim(BASE_URL, '/') . '/assets/images/produits/';

        if (!empty($image)) {
            $filename = basename($image);

            if (is_file($baseDir . $filename)) {
                return $baseUrl . rawurlencode($filename);
            }
        }

        return $baseUrl . 'default-product.jpg';
    }
}
