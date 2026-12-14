/* =========================================================
   PROCÉDURES STOCKÉES + TRIGGERS  —  SQL Server / SSMS
   =========================================================
   À exécuter APRÈS bdd_sqlserver.sql et APRÈS bdd_seed.sql
   (les triggers de stock refusent les vieilles commandes
    du seed : lance-le donc avant).

   Dans SSMS : ouvre ta base dans le sélecteur en haut à
   gauche, puis F5. Si tu préfères, décommente la ligne USE
   ci-dessous et mets le nom de ta base.

   Contenu :
     1. dbo.fn_total_commande        -> totalCommande()
     2. dbo.sp_ajouter_produit       -> ajouterProduit()
     3. dbo.sp_passer_commande       -> passerCommande()
     4. dbo.sp_payer_commande
     5. dbo.sp_annuler_commande
     6. dbo.sp_export_commandes_csv  -> export CSV
     7. dbo.sp_produits_par_liscence -> CURSEUR (catégorie = licence)
     8. TR_order_item_stock_insert   -> stock décrémenté
     9. TR_order_item_stock_delete   -> stock rendu
    10. TR_order_item_total          -> orders.total toujours juste
   ========================================================= */

-- USE [lootverse];
-- GO

SET NOCOUNT ON;
GO

/* =========================================================
   0. Type « liste de lignes » pour passer un panier entier
      à la procédure passerCommande (SQL Server n'a pas de
      paramètre tableau : on passe une table en paramètre).
   ========================================================= */
IF TYPE_ID(N'dbo.OrderLineList') IS NULL
    CREATE TYPE dbo.OrderLineList AS TABLE (
        id_product INT NOT NULL,
        quantity   INT NOT NULL,
        id_lisence INT NULL
    );
GO

/* =========================================================
   1. FONCTION totalCommande(id_order)
      Renvoie la somme des lignes (prix figé × quantité).
   ========================================================= */
IF OBJECT_ID(N'dbo.fn_total_commande', N'FN') IS NOT NULL
    DROP FUNCTION dbo.fn_total_commande;
GO
CREATE FUNCTION dbo.fn_total_commande (@id_order INT)
RETURNS DECIMAL(15,2)
AS
BEGIN
    RETURN (
        SELECT ISNULL(SUM(oi.[quantity] * oi.[unit_price]), 0)
        FROM dbo.[order_item] oi
        WHERE oi.[id_order] = @id_order
    );
END;
GO

/* =========================================================
   2. ajouterProduit()
      Crée un produit et ses liaisons vendeur / licence.
      @id_product renvoie l'identifiant créé.
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_ajouter_produit', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_ajouter_produit;
GO
CREATE PROCEDURE dbo.sp_ajouter_produit
    @name       VARCHAR(255),
    @prix       DECIMAL(15,2),
    @quantity   INT          = 0,
    @desc_      VARCHAR(255) = NULL,
    @id_seller  INT          = NULL,
    @id_lisence INT          = NULL,
    @id_product INT          = NULL OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    IF @name IS NULL OR LTRIM(RTRIM(@name)) = ''
    BEGIN
        RAISERROR(N'Le nom du produit est obligatoire.', 16, 1);
        RETURN;
    END

    IF @prix IS NULL OR @prix < 0
    BEGIN
        RAISERROR(N'Le prix doit être supérieur ou égal à 0.', 16, 1);
        RETURN;
    END

    IF @quantity IS NULL OR @quantity < 0
    BEGIN
        RAISERROR(N'La quantité doit être supérieure ou égale à 0.', 16, 1);
        RETURN;
    END

    IF @id_seller IS NOT NULL AND NOT EXISTS (SELECT 1 FROM dbo.[seller] WHERE [id_seller] = @id_seller)
    BEGIN
        RAISERROR(N'Vendeur inconnu.', 16, 1);
        RETURN;
    END

    IF @id_lisence IS NOT NULL AND NOT EXISTS (SELECT 1 FROM dbo.[liscence] WHERE [id_lisence] = @id_lisence)
    BEGIN
        RAISERROR(N'Licence inconnue.', 16, 1);
        RETURN;
    END

    BEGIN TRY
        BEGIN TRANSACTION;

        INSERT INTO dbo.[product] ([name], [desc_], [prix], [quantity])
        VALUES (@name, @desc_, @prix, @quantity);

        SET @id_product = CAST(SCOPE_IDENTITY() AS INT);

        IF @id_seller IS NOT NULL
            INSERT INTO dbo.[product_seller] ([id_seller], [id_product])
            VALUES (@id_seller, @id_product);

        IF @id_lisence IS NOT NULL
            INSERT INTO dbo.[product_liscence] ([id_product], [id_lisence])
            VALUES (@id_product, @id_lisence);

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* =========================================================
   3. passerCommande()
      Crée une commande « pending » à partir d'un panier.
      Le prix est recopié dans order_item.unit_price (figé),
      le total est calculé par le trigger TR_order_item_total,
      et le stock est décrémenté par TR_order_item_stock_insert.

      Exemple d'appel :
        DECLARE @panier dbo.OrderLineList, @id INT;
        INSERT INTO @panier VALUES (1, 2, NULL), (5, 1, 3);
        EXEC dbo.sp_passer_commande @id_user = 4,
                                    @lignes = @panier,
                                    @id_order = @id OUTPUT;
        SELECT @id AS nouvelle_commande, dbo.fn_total_commande(@id) AS total;
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_passer_commande', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_passer_commande;
GO
CREATE PROCEDURE dbo.sp_passer_commande
    @id_user  INT,
    @lignes   dbo.OrderLineList READONLY,
    @id_order INT = NULL OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.[user_] WHERE [id_user] = @id_user)
    BEGIN
        RAISERROR(N'Client inconnu (id_user inexistant).', 16, 1);
        RETURN;
    END

    IF NOT EXISTS (SELECT 1 FROM @lignes)
    BEGIN
        RAISERROR(N'Le panier est vide.', 16, 1);
        RETURN;
    END

    IF EXISTS (SELECT 1 FROM @lignes WHERE [quantity] IS NULL OR [quantity] <= 0)
    BEGIN
        RAISERROR(N'Chaque ligne doit avoir une quantité strictement positive.', 16, 1);
        RETURN;
    END

    IF EXISTS (
        SELECT 1 FROM @lignes l
        WHERE NOT EXISTS (SELECT 1 FROM dbo.[product] p WHERE p.[id_product] = l.[id_product])
    )
    BEGIN
        RAISERROR(N'Un des produits du panier n''existe pas.', 16, 1);
        RETURN;
    END

    IF EXISTS (
        SELECT 1 FROM @lignes l
        JOIN dbo.[product] p ON p.[id_product] = l.[id_product]
        WHERE p.[is_active] = 0
    )
    BEGIN
        RAISERROR(N'Un des produits du panier n''est plus en vente.', 16, 1);
        RETURN;
    END

    /* stock suffisant ? on cumule les lignes d'un même produit */
    IF EXISTS (
        SELECT 1
        FROM (SELECT [id_product], SUM([quantity]) AS qte FROM @lignes GROUP BY [id_product]) l
        JOIN dbo.[product] p ON p.[id_product] = l.[id_product]
        WHERE l.qte > p.[quantity]
    )
    BEGIN
        RAISERROR(N'Stock insuffisant pour un des produits du panier.', 16, 1);
        RETURN;
    END

    IF EXISTS (
        SELECT 1 FROM @lignes l
        WHERE l.[id_lisence] IS NOT NULL
          AND NOT EXISTS (SELECT 1 FROM dbo.[liscence] k WHERE k.[id_lisence] = l.[id_lisence])
    )
    BEGIN
        RAISERROR(N'Licence inconnue dans le panier.', 16, 1);
        RETURN;
    END

    BEGIN TRY
        BEGIN TRANSACTION;

        INSERT INTO dbo.[orders] ([id_user], [status], [total])
        VALUES (@id_user, 'pending', 0);

        SET @id_order = CAST(SCOPE_IDENTITY() AS INT);

        INSERT INTO dbo.[order_item] ([id_order], [id_product], [id_lisence], [quantity], [unit_price])
        SELECT @id_order, l.[id_product], l.[id_lisence], l.[quantity], p.[prix]
        FROM @lignes l
        JOIN dbo.[product] p ON p.[id_product] = l.[id_product];

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* =========================================================
   4. payerCommande()
      Seule une commande « pending » peut être payée.
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_payer_commande', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_payer_commande;
GO
CREATE PROCEDURE dbo.sp_payer_commande
    @id_order    INT,
    @payment_ref VARCHAR(100) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @status VARCHAR(20), @total DECIMAL(15,2);

    SELECT @status = [status], @total = [total]
    FROM dbo.[orders] WHERE [id_order] = @id_order;

    IF @status IS NULL
    BEGIN
        RAISERROR(N'Commande inconnue.', 16, 1);
        RETURN;
    END

    IF @status <> 'pending'
    BEGIN
        RAISERROR(N'Seule une commande en attente peut être payée.', 16, 1);
        RETURN;
    END

    IF @total <= 0
    BEGIN
        RAISERROR(N'Impossible de payer une commande vide (total = 0).', 16, 1);
        RETURN;
    END

    UPDATE dbo.[orders]
    SET [status]      = 'paid',
        [paid_at]     = SYSDATETIME(),
        [payment_ref] = @payment_ref
    WHERE [id_order] = @id_order;
END;
GO

/* =========================================================
   5. annulerCommande()
      Annule une commande en attente ou payée et REMET le
      stock. Les lignes sont conservées (historique).
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_annuler_commande', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_annuler_commande;
GO
CREATE PROCEDURE dbo.sp_annuler_commande
    @id_order INT
AS
BEGIN
    SET NOCOUNT ON;

    DECLARE @status VARCHAR(20);

    SELECT @status = [status] FROM dbo.[orders] WHERE [id_order] = @id_order;

    IF @status IS NULL
    BEGIN
        RAISERROR(N'Commande inconnue.', 16, 1);
        RETURN;
    END

    IF @status NOT IN ('pending', 'paid')
    BEGIN
        RAISERROR(N'Cette commande ne peut plus être annulée.', 16, 1);
        RETURN;
    END

    BEGIN TRY
        BEGIN TRANSACTION;

        /* remise en stock */
        UPDATE p
        SET p.[quantity] = p.[quantity] + x.qte
        FROM dbo.[product] p
        JOIN (SELECT [id_product], SUM([quantity]) AS qte
              FROM dbo.[order_item]
              WHERE [id_order] = @id_order
              GROUP BY [id_product]) x ON x.[id_product] = p.[id_product];

        /* le trigger de suppression ne doit pas re-créditer le stock :
           le statut 'cancelled' le lui interdit */
        UPDATE dbo.[orders]
        SET [status] = 'cancelled', [paid_at] = NULL
        WHERE [id_order] = @id_order;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* =========================================================
   6. export CSV
      Renvoie une seule colonne : le contenu du fichier.
      En SSMS : clic droit sur le résultat > « Enregistrer
      les résultats sous… » avec l'extension .csv.
      @date_debut / @date_fin sont optionnelles.
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_export_commandes_csv', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_export_commandes_csv;
GO
CREATE PROCEDURE dbo.sp_export_commandes_csv
    @date_debut DATE = NULL,
    @date_fin   DATE = NULL
AS
BEGIN
    SET NOCOUNT ON;

    SELECT [csv] FROM (
        SELECT 0 AS [tri],
               'id_order;date;client;email;statut;paye_le;montant' AS [csv]
        UNION ALL
        SELECT o.[id_order],
               CONVERT(VARCHAR(10), o.[order_date], 103) + ';'
             + ISNULL(u.[last_name], '') + ' ' + ISNULL(u.[first_name], '') + ';'
             + ISNULL(u.[email], '') + ';'
             + o.[status] + ';'
             + ISNULL(CONVERT(VARCHAR(10), o.[paid_at], 103), '') + ';'
             + REPLACE(CONVERT(VARCHAR(20), o.[total]), '.', ',')
        FROM dbo.[orders] o
        JOIN dbo.[user_] u ON u.[id_user] = o.[id_user]
        WHERE (@date_debut IS NULL OR o.[order_date] >= @date_debut)
          AND (@date_fin   IS NULL OR o.[order_date] <  DATEADD(DAY, 1, @date_fin))
    ) t
    ORDER BY [tri];
END;
GO

/* =========================================================
   7. CURSEUR : produits d'une « catégorie »
      Ici la catégorie = la licence (seule classification
      produit du modèle). Parcourt les produits un par un
      et les rend triés par nom.
   ========================================================= */
IF OBJECT_ID(N'dbo.sp_produits_par_liscence', N'P') IS NOT NULL
    DROP PROCEDURE dbo.sp_produits_par_liscence;
GO
CREATE PROCEDURE dbo.sp_produits_par_liscence
    @id_lisence INT
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.[liscence] WHERE [id_lisence] = @id_lisence)
    BEGIN
        RAISERROR(N'Licence inconnue.', 16, 1);
        RETURN;
    END

    DECLARE @res TABLE (
        [num]        INT IDENTITY(1,1),
        [id_product] INT,
        [name]       VARCHAR(255),
        [prix]       DECIMAL(15,2),
        [quantity]   INT
    );

    DECLARE @id_product INT, @name VARCHAR(255), @prix DECIMAL(15,2), @quantity INT;

    DECLARE cur_produits CURSOR LOCAL FAST_FORWARD FOR
        SELECT p.[id_product], p.[name], p.[prix], p.[quantity]
        FROM dbo.[product] p
        JOIN dbo.[product_liscence] pl ON pl.[id_product] = p.[id_product]
        WHERE pl.[id_lisence] = @id_lisence
        ORDER BY p.[name];

    OPEN cur_produits;

    FETCH NEXT FROM cur_produits INTO @id_product, @name, @prix, @quantity;
    WHILE @@FETCH_STATUS = 0
    BEGIN
        INSERT INTO @res ([id_product], [name], [prix], [quantity])
        VALUES (@id_product, @name, @prix, @quantity);

        FETCH NEXT FROM cur_produits INTO @id_product, @name, @prix, @quantity;
    END

    CLOSE cur_produits;
    DEALLOCATE cur_produits;

    SELECT [id_product], [name], [prix], [quantity] FROM @res ORDER BY [num];
END;
GO

/* =========================================================
   8. TRIGGER stock : à chaque ligne insérée, on décrémente
      product.quantity. Refus si produit inactif ou stock
      insuffisant (toute la transaction est annulée).
   ========================================================= */
IF OBJECT_ID(N'dbo.TR_order_item_stock_insert', N'TR') IS NOT NULL
    DROP TRIGGER dbo.TR_order_item_stock_insert;
GO
CREATE TRIGGER dbo.TR_order_item_stock_insert
ON dbo.[order_item]
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (
        SELECT 1 FROM inserted i
        JOIN dbo.[product] p ON p.[id_product] = i.[id_product]
        WHERE p.[is_active] = 0
    )
    BEGIN
        RAISERROR(N'Produit retiré de la vente : commande refusée.', 16, 1);
        ROLLBACK TRANSACTION;
        RETURN;
    END

    IF EXISTS (
        SELECT 1 FROM inserted i
        JOIN dbo.[product] p ON p.[id_product] = i.[id_product]
        GROUP BY p.[id_product], p.[quantity]
        HAVING SUM(i.[quantity]) > p.[quantity]
    )
    BEGIN
        RAISERROR(N'Stock insuffisant : commande refusée.', 16, 1);
        ROLLBACK TRANSACTION;
        RETURN;
    END

    UPDATE p
    SET p.[quantity] = p.[quantity] - x.qte
    FROM dbo.[product] p
    JOIN (SELECT [id_product], SUM([quantity]) AS qte
          FROM inserted GROUP BY [id_product]) x
      ON x.[id_product] = p.[id_product];
END;
GO

/* =========================================================
   9. TRIGGER stock : une ligne supprimée rend le stock.
      Exception : commande déjà annulée (le stock a été rendu
      par sp_annuler_commande).
   ========================================================= */
IF OBJECT_ID(N'dbo.TR_order_item_stock_delete', N'TR') IS NOT NULL
    DROP TRIGGER dbo.TR_order_item_stock_delete;
GO
CREATE TRIGGER dbo.TR_order_item_stock_delete
ON dbo.[order_item]
AFTER DELETE
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE p
    SET p.[quantity] = p.[quantity] + x.qte
    FROM dbo.[product] p
    JOIN (
        SELECT d.[id_product], SUM(d.[quantity]) AS qte
        FROM deleted d
        LEFT JOIN dbo.[orders] o ON o.[id_order] = d.[id_order]
        WHERE o.[status] IS NULL OR o.[status] <> 'cancelled'
        GROUP BY d.[id_product]
    ) x ON x.[id_product] = p.[id_product];
END;
GO

/* =========================================================
  10. TRIGGER total : orders.total est recalculé à chaque
      ajout / modification / suppression de ligne.
   ========================================================= */
IF OBJECT_ID(N'dbo.TR_order_item_total', N'TR') IS NOT NULL
    DROP TRIGGER dbo.TR_order_item_total;
GO
CREATE TRIGGER dbo.TR_order_item_total
ON dbo.[order_item]
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE o
    SET o.[total] = ISNULL(
            (SELECT SUM(oi.[quantity] * oi.[unit_price])
             FROM dbo.[order_item] oi
             WHERE oi.[id_order] = o.[id_order]), 0)
    FROM dbo.[orders] o
    WHERE o.[id_order] IN (SELECT [id_order] FROM inserted
                           UNION
                           SELECT [id_order] FROM deleted);
END;
GO

/* ---------- Contrôle : la liste des objets créés ---------- */
SELECT o.[name], o.[type_desc]
FROM sys.objects o
WHERE o.[name] IN ('fn_total_commande', 'sp_ajouter_produit', 'sp_passer_commande',
                   'sp_payer_commande', 'sp_annuler_commande', 'sp_export_commandes_csv',
                   'sp_produits_par_liscence', 'TR_order_item_stock_insert',
                   'TR_order_item_stock_delete', 'TR_order_item_total')
ORDER BY o.[type_desc], o.[name];
GO
