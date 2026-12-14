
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
        $this->db->beginTransaction();

        try {
            $sql = "INSERT INTO dbo.[product]
                    ([name], [desc_], [note], [prix],
                     [quantity], [image_url])
                    VALUES
                    (:name, :desc, NULL, :prix, :qty, :image)";

            $stmt = $this->db->prepare($sql);

            $stmt->execute([
                ':name'  => $name,
                ':desc'  => $desc,
                ':prix'  => $prix,
                ':qty'   => $quantity,
                ':image' => $image ? basename($image) : null
            ]);

            $nextId = (int)$this->db->lastInsertId();

            if ($nextId <= 0) {
                throw new RuntimeException(
                    "Impossible de récupérer l'identifiant du produit."
                );
            }

            $stmtL = $this->db->prepare(
                "INSERT INTO dbo.[product_liscence]
                ([id_product], [id_lisence])
                VALUES (:pid, :lid)"
            );

            foreach ($lisenceIds as $lid) {
                $stmtL->execute([
                    ':pid' => $nextId,
                    ':lid' => (int)$lid
                ]);
            }

            $stmtS = $this->db->prepare(
                "INSERT INTO dbo.[product_seller]
                ([id_seller], [id_product])
                VALUES (:sid, :pid)"
            );

            foreach ($sellerIds as $sid) {
                $stmtS->execute([
                    ':sid' => (int)$sid,
                    ':pid' => $nextId
                ]);
            }

            $this->db->commit();

            return $nextId;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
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
