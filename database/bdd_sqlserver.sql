/* =========================================================
   SCHÉMA SQL Server — VERSION 2 (corrigée)  — pour SSMS
   =========================================================
   À exécuter dans la base cible :
       USE [lootverse]; GO

   Ordre d'import des fichiers :
     1. bdd_sqlserver.sql  (ce fichier : tables + vue user_product)
     2. bdd_seed.sql       (données de démonstration)
     3. bdd_procedures_triggers.sql (procédures, fonction,
                            curseur, triggers)
     4. bdd_logins.sql     (comptes de connexion SQL Server)

   ---------------------------------------------------------
   CE QUI CHANGE PAR RAPPORT À LA V1 (et pourquoi)
   ---------------------------------------------------------
   [1] dbo.[user_product] SUPPRIMÉE
       Sa clé primaire (id_product, id_user) interdisait à un
       client d'acheter DEUX FOIS le même produit (réachat,
       renouvellement de licence). Elle est remplacée par :
         - dbo.[orders]      : 1 commande = 1 client + 1 date
         - dbo.[order_item]  : les lignes de la commande
       Une VUE nommée dbo.[user_product] est conservée à la fin
       pour que les anciennes requêtes SELECT continuent de
       fonctionner (elle est en LECTURE SEULE : les écritures
       passent désormais par orders / order_item).

   [2] Prix figé : [order_item].[unit_price]
       En V1 aucun prix n'était conservé à l'achat. Changer
       product.prix rendait tout l'historique de ventes faux.
       Désormais chaque ligne garde le prix réellement payé.

   [3] Statut de commande au lieu du booléen [payer]
       orders.status ∈ pending / paid / refunded / cancelled
       + orders.paid_at (date du paiement) + orders.payment_ref.
       Un BIT ne dit ni QUAND ni COMBIEN.

   [4] [orders].[total] : montant de la commande (contrôlé par
       le trigger TR_order_item_total si
       bdd_procedures_triggers.sql est installé).

   [5] product.is_active BIT
       Permet de retirer un produit de la vente SANS le
       supprimer (la suppression est bloquée par les FK).

   [6] created_at sur product et review
       Tri « nouveautés », datation des avis.

   [7] UNIQUE sur user_.email et seller.email
       Deux comptes avec le même email rendaient le login
       ambigu.

   [8] UNIQUE (id_user, id_product) sur review
       Un avis par client et par produit.

   [9] IDENTITY(1,1) sur toutes les clés primaires
       Plus d'INSERT avec SELECT MAX(id)+1 : le serveur génère
       les identifiants.

   [10] CHECK sur user_.mdp
        Refuse tout ce qui n'est pas un hash bcrypt de 60
        caractères ($2a$/$2b$/$2y$ + cost 2 chiffres).
        Garde-fou : impossible d'écrire un mot de passe en clair.

   [11] ON DELETE CASCADE sur order_item -> orders
        Supprimer une commande supprime ses lignes ; supprimer
        un produit reste volontairement interdit (historique).

   Les noms d'origine ([user_], [date_], [desc_], [liscence])
   sont CONSERVÉS tels quels pour ne pas casser le code de
   l'application. La faute « liscence » reste donc en place :
   la corriger obligerait à modifier tout le code.
   ========================================================= */

SET NOCOUNT ON;
GO

/* ---------- Suppression (rejouable) : ordre inverse des FK ---------- */

/* La v2 = une VUE ; la v1 = une TABLE : on gère les deux cas. */
IF OBJECT_ID(N'dbo.[user_product]', N'V') IS NOT NULL DROP VIEW  dbo.[user_product];
IF OBJECT_ID(N'dbo.[user_product]', N'U') IS NOT NULL DROP TABLE dbo.[user_product];

IF OBJECT_ID(N'dbo.[order_item]', N'U')       IS NOT NULL DROP TABLE dbo.[order_item];
IF OBJECT_ID(N'dbo.[orders]', N'U')           IS NOT NULL DROP TABLE dbo.[orders];
IF OBJECT_ID(N'dbo.[product_liscence]', N'U') IS NOT NULL DROP TABLE dbo.[product_liscence];
IF OBJECT_ID(N'dbo.[product_seller]', N'U')   IS NOT NULL DROP TABLE dbo.[product_seller];
IF OBJECT_ID(N'dbo.[review]', N'U')           IS NOT NULL DROP TABLE dbo.[review];
IF OBJECT_ID(N'dbo.[user_]', N'U')            IS NOT NULL DROP TABLE dbo.[user_];
IF OBJECT_ID(N'dbo.[product]', N'U')          IS NOT NULL DROP TABLE dbo.[product];
IF OBJECT_ID(N'dbo.[seller]', N'U')           IS NOT NULL DROP TABLE dbo.[seller];
IF OBJECT_ID(N'dbo.[liscence]', N'U')         IS NOT NULL DROP TABLE dbo.[liscence];
IF OBJECT_ID(N'dbo.[role]', N'U')             IS NOT NULL DROP TABLE dbo.[role];
GO

/* ---------- 1. Tables de référence ---------- */

CREATE TABLE dbo.[role] (
   [id_role]   INT IDENTITY(1,1) NOT NULL,
   [role_name] NVARCHAR(255)     NOT NULL,
   CONSTRAINT [PK_role] PRIMARY KEY ([id_role]),
   CONSTRAINT [UQ_role_name] UNIQUE ([role_name])
);
GO

CREATE TABLE dbo.[seller] (
   [id_seller] INT IDENTITY(1,1) NOT NULL,
   [name]      NVARCHAR(255) NOT NULL,
   [email]     NVARCHAR(255) NOT NULL,
   [phone]     NVARCHAR(255) NOT NULL,
   [desc_]     NVARCHAR(255) NULL,
   CONSTRAINT [PK_seller] PRIMARY KEY ([id_seller]),
   CONSTRAINT [UQ_seller_email] UNIQUE ([email])
);
GO

CREATE TABLE dbo.[product] (
   [id_product] INT IDENTITY(1,1) NOT NULL,
   [name]       NVARCHAR(255) NOT NULL,
   [desc_]      NVARCHAR(255) NULL,
   [note]       DECIMAL(15,1) NULL,
   [prix]       DECIMAL(15,2) NOT NULL,
   [quantity]   INT           NOT NULL CONSTRAINT [DF_product_quantity] DEFAULT (0),
   [is_active]  BIT           NOT NULL CONSTRAINT [DF_product_is_active] DEFAULT (1),
   [created_at] DATETIME2(0)  NOT NULL CONSTRAINT [DF_product_created_at] DEFAULT (SYSDATETIME()),
   [image_url]  NVARCHAR(255) NOT NULL,
   CONSTRAINT [PK_product] PRIMARY KEY ([id_product]),
   CONSTRAINT [CK_product_prix]     CHECK ([prix] >= 0),
   CONSTRAINT [CK_product_note]     CHECK ([note] IS NULL OR ([note] >= 0 AND [note] <= 5)),
   CONSTRAINT [CK_product_quantity] CHECK ([quantity] >= 0)
);
GO

CREATE TABLE dbo.[liscence] (
   [id_lisence] INT IDENTITY(1,1) NOT NULL,
   [name]       NVARCHAR(255) NOT NULL,
   [desc_]      NVARCHAR(255) NULL,
   CONSTRAINT [PK_liscence] PRIMARY KEY ([id_lisence])
);
GO

/* ---------- 2. Utilisateurs ---------- */

CREATE TABLE dbo.[user_] (
   [id_user]    INT IDENTITY(1,1) NOT NULL,
   [last_name]  NVARCHAR(255) NOT NULL,
   [first_name] NVARCHAR(255) NOT NULL,
   [email]      NVARCHAR(255) NOT NULL,
   [mdp]        VARCHAR(255) NOT NULL,
   [id_role]    INT          NOT NULL,
   CONSTRAINT [PK_user_] PRIMARY KEY ([id_user]),
   CONSTRAINT [UQ_user_email] UNIQUE ([email]),
   CONSTRAINT [FK_user_role] FOREIGN KEY ([id_role]) REFERENCES dbo.[role] ([id_role]),
   /* bcrypt = exactement 60 caractères : $2a$ / $2b$ / $2y$ + cost 2 chiffres */
   CONSTRAINT [CK_user_mdp_bcrypt] CHECK (
        LEN([mdp]) = 60
        AND [mdp] LIKE '$2_$[0-9][0-9]$%'
   )
);
GO

/* ---------- 3. Avis ---------- */

CREATE TABLE dbo.[review] (
   [id_review]  INT IDENTITY(1,1) NOT NULL,
   [value_]     DECIMAL(15,1) NOT NULL,
   [id_user]    INT           NOT NULL,
   [id_product] INT           NOT NULL,
   [created_at] DATETIME2(0)  NOT NULL CONSTRAINT [DF_review_created_at] DEFAULT (SYSDATETIME()),
   CONSTRAINT [PK_review] PRIMARY KEY ([id_review]),
   CONSTRAINT [UQ_review_user_product] UNIQUE ([id_user], [id_product]),
   CONSTRAINT [CK_review_value] CHECK ([value_] >= 0 AND [value_] <= 5),
   CONSTRAINT [FK_review_user]    FOREIGN KEY ([id_user])    REFERENCES dbo.[user_]   ([id_user]),
   CONSTRAINT [FK_review_product] FOREIGN KEY ([id_product]) REFERENCES dbo.[product] ([id_product])
);
GO

/* ---------- 4. Tables de liaison N-N ---------- */

CREATE TABLE dbo.[product_seller] (
   [id_seller]  INT NOT NULL,
   [id_product] INT NOT NULL,
   CONSTRAINT [PK_product_seller] PRIMARY KEY ([id_seller], [id_product]),
   CONSTRAINT [FK_product_seller_seller]  FOREIGN KEY ([id_seller])  REFERENCES dbo.[seller]  ([id_seller]),
   CONSTRAINT [FK_product_seller_product] FOREIGN KEY ([id_product]) REFERENCES dbo.[product] ([id_product])
);
GO

CREATE TABLE dbo.[product_liscence] (
   [id_product] INT NOT NULL,
   [id_lisence] INT NOT NULL,
   CONSTRAINT [PK_product_liscence] PRIMARY KEY ([id_product], [id_lisence]),
   CONSTRAINT [FK_product_liscence_product]  FOREIGN KEY ([id_product]) REFERENCES dbo.[product]  ([id_product]),
   CONSTRAINT [FK_product_liscence_liscence] FOREIGN KEY ([id_lisence]) REFERENCES dbo.[liscence] ([id_lisence])
);
GO

/* ---------- 5. Commandes (remplace user_product) ---------- */

CREATE TABLE dbo.[orders] (
   [id_order]    INT IDENTITY(1,1) NOT NULL,
   [id_user]     INT           NOT NULL,
   [order_date]  DATETIME2(0)  NOT NULL CONSTRAINT [DF_orders_order_date] DEFAULT (SYSDATETIME()),
   [status]      VARCHAR(20)   NOT NULL CONSTRAINT [DF_orders_status] DEFAULT ('pending'),
   [total]       DECIMAL(15,2) NOT NULL CONSTRAINT [DF_orders_total] DEFAULT (0),
   [paid_at]     DATETIME2(0)  NULL,
   [payment_ref] NVARCHAR(100) NULL,
   CONSTRAINT [PK_orders] PRIMARY KEY ([id_order]),
   CONSTRAINT [FK_orders_user] FOREIGN KEY ([id_user]) REFERENCES dbo.[user_] ([id_user]),
   CONSTRAINT [CK_orders_status] CHECK ([status] IN ('pending', 'paid', 'refunded', 'cancelled')),
   CONSTRAINT [CK_orders_total]  CHECK ([total] >= 0),
   /* une commande payée doit avoir une date de paiement, et inversement */
   CONSTRAINT [CK_orders_paid_at] CHECK (
        ([status] = 'paid' AND [paid_at] IS NOT NULL)
        OR ([status] <> 'paid' AND [paid_at] IS NULL)
   )
);
GO

CREATE TABLE dbo.[order_item] (
   [id_order_item] INT IDENTITY(1,1) NOT NULL,
   [id_order]      INT           NOT NULL,
   [id_product]    INT           NOT NULL,
   [id_lisence]    INT           NULL,
   [quantity]      INT           NOT NULL CONSTRAINT [DF_order_item_quantity] DEFAULT (1),
   [unit_price]    DECIMAL(15,2) NOT NULL,
   CONSTRAINT [PK_order_item] PRIMARY KEY ([id_order_item]),
   CONSTRAINT [FK_order_item_order]    FOREIGN KEY ([id_order])    REFERENCES dbo.[orders]    ([id_order])  ON DELETE CASCADE,
   CONSTRAINT [FK_order_item_product]  FOREIGN KEY ([id_product])  REFERENCES dbo.[product]   ([id_product]),
   CONSTRAINT [FK_order_item_liscence] FOREIGN KEY ([id_lisence])  REFERENCES dbo.[liscence]  ([id_lisence]),
   CONSTRAINT [CK_order_item_quantity]  CHECK ([quantity] > 0),
   CONSTRAINT [CK_order_item_unit_price] CHECK ([unit_price] >= 0)
);
GO

/* ---------- 6. Vue de compatibilité : ancien nom « user_product » ---------- */
/* LECTURE SEULE. Reproduit exactement les 4 colonnes de la v1.
   Les écritures doivent passer par orders + order_item. */

CREATE VIEW dbo.[user_product] AS
SELECT oi.[id_product],
       o.[id_user],
       CAST(o.[order_date] AS DATE) AS [date_],
       CAST(CASE WHEN o.[status] = 'paid' THEN 1 ELSE 0 END AS BIT) AS [payer]
FROM dbo.[order_item] oi
JOIN dbo.[orders]     o ON o.[id_order] = oi.[id_order];
GO

/* ---------- 7. Contrôle ---------- */

SELECT t.name AS [table], 'table' AS [type] FROM sys.tables t WHERE t.name IN
       ('role','user_','seller','product','liscence','review',
        'product_seller','product_liscence','orders','order_item')
UNION ALL
SELECT v.name, 'vue' FROM sys.views v WHERE v.name = 'user_product'
ORDER BY [type], [table];
GO
