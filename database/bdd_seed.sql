/* =========================================================
   Jeu de données de démonstration — VERSION 2 (SQL Server / SSMS)
   À exécuter APRÈS bdd_sqlserver.sql, dans la même base :
       USE [lootverse]; GO

   ⚠️ À exécuter AVANT bdd_procedures_triggers.sql. Les lignes de commande
   ci-dessous sont HISTORIQUES (elles ont déjà consommé du stock
   à leur date d'achat). Si les triggers de stock étaient déjà
   installés, ce script serait refusé : le produit 8 est vendu
   dans la commande 8 alors qu'il est aujourd'hui à stock 0.

   ATTENTION : ce script VIDE les tables avant de les remplir
   (suppression en ordre inverse des dépendances).

   Comptes utilisateurs (mots de passe en clair, pour les tests) :
     admin@exemple.fr          -> Admin123!   (rôle 1 - Administrateur)
     nathan.leroy@exemple.fr   -> User1234!   (rôle 2 - Vendeur)
     sophie.martin@exemple.fr  -> User1234!   (rôle 3 - Client)
     luc.bernard@exemple.fr    -> User1234!   (rôle 3 - Client)
     emma.petit@exemple.fr     -> User1234!   (rôle 3 - Client)
     hugo.moreau@exemple.fr    -> User1234!   (rôle 3 - Client)

   La colonne [mdp] contient un hash bcrypt ($2b$, cost 10, 60 car.).
   Vérifié avec password_verify() — compatible BCrypt.Net, node-bcrypt,
   python-bcrypt et passlib. La contrainte CK_user_mdp_bcrypt refuse
   désormais tout mot de passe en clair : c'est voulu.

   Nouveautés v2 dans les données :
     - les identifiants sont écrits en dur (SET IDENTITY_INSERT) pour
       que la démo reste reproductible, mais les colonnes sont bien
       en IDENTITY : si vous omettez l'id, le serveur le génère ;
     - 10 commandes dont UNE COMMANDE MULTI-PRODUITS (n°10) et UN
       RÉACHAT du même produit par le même client (n°6 puis n°9) —
       deux cas impossibles à stocker en v1 ;
     - un prix figé différent entre deux achats du même produit
       (199,00 € puis 249,00 €) pour montrer l'historique de prix ;
     - product n°8 retiré de la vente (is_active = 0, stock 0).

   Ordre d'import complet :
     1. bdd_sqlserver.sql   2. bdd_seed.sql
     3. bdd_procedures_triggers.sql   4. bdd_logins.sql
   ========================================================= */

SET NOCOUNT ON;
SET XACT_ABORT ON;
GO

BEGIN TRY
    BEGIN TRANSACTION;

    /* ---------- 1. Nettoyage (ordre inverse des FK) ---------- */
    DELETE FROM dbo.[order_item];
    DELETE FROM dbo.[orders];
    DELETE FROM dbo.[product_liscence];
    DELETE FROM dbo.[product_seller];
    DELETE FROM dbo.[review];
    DELETE FROM dbo.[user_];
    DELETE FROM dbo.[product];
    DELETE FROM dbo.[seller];
    DELETE FROM dbo.[liscence];
    DELETE FROM dbo.[role];

    /* ---------- 2. Rôles ---------- */
    SET IDENTITY_INSERT dbo.[role] ON;
    INSERT INTO dbo.[role] ([id_role], [role_name]) VALUES
        (1, 'Administrateur'),
        (2, 'Vendeur'),
        (3, 'Client');
    SET IDENTITY_INSERT dbo.[role] OFF;

    /* ---------- 3. Utilisateurs (mdp = bcrypt) ---------- */
    SET IDENTITY_INSERT dbo.[user_] ON;
    INSERT INTO dbo.[user_] ([id_user], [last_name], [first_name], [email], [mdp], [id_role]) VALUES
        (1, 'Dupont',  'Jean',   'admin@exemple.fr',         '$2b$10$7ySu7.Nn0Hn5asZVQH7O.u7LUi05bMpYrlSVlA.61zJoKtn9mWpcy', 1),
        (2, 'Martin',  'Sophie', 'sophie.martin@exemple.fr', '$2b$10$Zx8HMpbvoLXpy0PqNHjYbutrs0FBeh4LlHIeUXC.8NFovoz/3CzvW', 3),
        (3, 'Bernard', 'Luc',    'luc.bernard@exemple.fr',   '$2b$10$um1FMLX.wnZwD6aY4SX.G.Um1/cPIV27wwBrjnBf3VkAujRgsVc..', 3),
        (4, 'Petit',   'Emma',   'emma.petit@exemple.fr',    '$2b$10$Luw4eriBLbe.uWLxZU1DWuwkqP3vnRCsva32km.Ol1eJPUChZGDO6', 3),
        (5, 'Moreau',  'Hugo',   'hugo.moreau@exemple.fr',   '$2b$10$oKhmtNcUTHBHaI75jNi2fem5uakGjwLwpu1b5cRSekxNRXf/6sdve', 3),
        (6, 'Leroy',   'Nathan', 'nathan.leroy@exemple.fr',  '$2b$10$R03TqffZLHZlxRgxWTcUoePpWrKKQlM8Y32qsvgejbn9oFupABidS', 2);
    SET IDENTITY_INSERT dbo.[user_] OFF;

    /* ---------- 4. Vendeurs ---------- */
    SET IDENTITY_INSERT dbo.[seller] ON;
    INSERT INTO dbo.[seller] ([id_seller], [name], [email], [phone], [desc_]) VALUES
        (1, N'TechShop France',        'contact@techshop.fr',   '0142589637', N'Revendeur de logiciels grand public depuis 2010.'),
        (2, N'DigitalStore',           'vente@digitalstore.fr', '0197531246', N'Boutique en ligne spécialisée en licences dématérialisées.'),
        (3, N'OfficeSoft Distribution', 'pro@officesoft.fr',    '0475123698', N'Distributeur B2B : licences en volume et support dédié.');
    SET IDENTITY_INSERT dbo.[seller] OFF;

    /* ---------- 5. Produits ---------- */
    /* created_at : dates volontairement différentes pour tester un tri « nouveautés » */
    SET IDENTITY_INSERT dbo.[product] ON;
    INSERT INTO dbo.[product] ([id_product], [name], [desc_], [note], [prix], [quantity], [is_active], [created_at], [image_url]) VALUES
        (1, N'Suite Bureautique Pro 2026',    N'Traitement de texte, tableur et présentation.',        4.5,  89.90, 120, 1, '20260105 09:00:00', 'mug-dragon.jpg'),
        (2, N'Antivirus Total Security',      N'Protection temps réel, 3 postes, 1 an.',               4.0,  39.99, 300, 1, '20260110 09:00:00', 'figurine-cyberpunk.jpg'),
        (3, N'IDE CodeStudio Enterprise',     N'Environnement de développement complet.',              4.8, 199.00,  45, 1, '20260201 09:00:00', 'poster-neon.jpg'),
        (4, N'Gestionnaire de mots de passe', N'Coffre-fort chiffré, synchronisation multi-appareils.', 4.7,  24.50, 500, 1, '20260215 09:00:00', 'porte-cles-epee.jpg'),
        (5, N'Retouche Photo Studio',         N'Édition d''images et création graphique.',            4.2,  59.00,  80, 1, '20260301 09:00:00', 'poster-cosmos.jpg'),
        (6, N'Suite Comptabilité PME',        N'Comptabilité, facturation et déclarations.',           3.9, 349.00,  25, 1, '20260401 09:00:00', 'mug-lune.jpg'),
        (7, N'VPN Protect 1 an',              N'Navigation chiffrée, 5 appareils.',                    4.1,  29.99, 999, 1, '20260501 09:00:00', 'figurine-guerrier.jpg'),
        (8, N'Sauvegarde Cloud 500 Go',       N'Sauvegarde automatique et restauration.',              4.3,  49.00,   0, 0, '20260601 09:00:00', 'tote-bag.jpg');
    SET IDENTITY_INSERT dbo.[product] OFF;

    /* ---------- 6. Licences ---------- */
    SET IDENTITY_INSERT dbo.[liscence] ON;
    INSERT INTO dbo.[liscence] ([id_lisence], [name], [desc_]) VALUES
        (1, N'Naruto',          N'Goodies inspirés de l''univers ninja de Konoha.'),
        (2, N'One Piece',       N'L''équipage du Chapeau de Paille et sa chasse au trésor.'),
        (3, N'Blade Runner',    N'Ambiance cyberpunk et dystopie futuriste.'),
        (4, N'Cyberpunk 2077',  N'Night City : high-tech et low-life.'),
        (5, N'Dragon Ball',     N'Saiyans, Dragon Balls et combats légendaires.'),
        (6, N'Harry Potter',    N'Magie, Poudlard et créatures fantastiques.'),
        (7, N'Star Wars',       N'Jedi, Sith et galaxie lointaine.'),
        (8, N'Marvel',          N'Super-héros de l''univers Marvel.');
    SET IDENTITY_INSERT dbo.[liscence] OFF;

    /* ---------- 7. Avis ---------- */
    SET IDENTITY_INSERT dbo.[review] ON;
    INSERT INTO dbo.[review] ([id_review], [value_], [id_user], [id_product], [created_at]) VALUES
        ( 1, 5.0, 2, 1, '20260120 10:12:00'),
        ( 2, 4.0, 3, 1, '20260122 16:40:00'),
        ( 3, 4.5, 4, 2, '20260315 08:05:00'),
        ( 4, 3.5, 5, 2, '20260318 19:31:00'),
        ( 5, 5.0, 3, 3, '20260212 11:00:00'),
        ( 6, 4.5, 6, 3, '20260219 14:22:00'),
        ( 7, 4.0, 2, 4, '20260228 09:45:00'),
        ( 8, 5.0, 5, 4, '20260302 21:10:00'),
        ( 9, 4.0, 4, 5, '20260615 12:00:00'),
        (10, 3.0, 2, 6, '20260410 10:00:00'),
        (11, 4.5, 6, 7, '20260520 17:35:00'),
        (12, 4.0, 3, 8, '20260610 13:15:00');
    SET IDENTITY_INSERT dbo.[review] OFF;

    /* ---------- 8. Produits / vendeurs ---------- */
    INSERT INTO dbo.[product_seller] ([id_seller], [id_product]) VALUES
        (1, 1), (1, 2), (1, 3), (1, 4),
        (2, 4), (2, 5), (2, 7), (2, 8),
        (3, 1), (3, 6), (3, 2);

    /* ---------- 9. Produits / licences ---------- */
    INSERT INTO dbo.[product_liscence] ([id_product], [id_lisence]) VALUES
        (1, 1), (1, 5),
        (2, 2), (2, 6),
        (3, 3), (3, 4),
        (4, 7), (4, 8),
        (5, 5), (5, 8),
        (6, 1), (6, 4),
        (7, 2), (7, 3), (7, 7),
        (8, 6), (8, 8);

    /* ---------- 10. Commandes ---------- */
    /* total = somme des lignes (le trigger TR_order_item_total le contrôle
       si bdd_procedures_triggers.sql est installé). */
    SET IDENTITY_INSERT dbo.[orders] ON;
    INSERT INTO dbo.[orders] ([id_order], [id_user], [order_date], [status], [total], [paid_at], [payment_ref]) VALUES
        ( 1, 2, '20260115 10:24:00', 'paid',       89.90, '20260115 10:26:00', 'PAY-2026-0001'),
        ( 2, 3, '20260203 15:02:00', 'paid',      199.00, '20260203 15:04:00', 'PAY-2026-0002'),
        ( 3, 2, '20260220 09:41:00', 'paid',       24.50, '20260220 09:42:00', 'PAY-2026-0003'),
        ( 4, 4, '20260311 18:30:00', 'paid',       79.98, '20260311 18:33:00', 'PAY-2026-0004'),
        ( 5, 5, '20260402 11:15:00', 'pending',    29.99, NULL,                NULL),
        ( 6, 3, '20260519 14:00:00', 'paid',       89.90, '20260519 14:01:00', 'PAY-2026-0006'),
        ( 7, 4, '20260607 20:45:00', 'cancelled',  59.00, NULL,                NULL),
        ( 8, 6, '20260724 08:12:00', 'paid',       49.00, '20260724 08:14:00', 'PAY-2026-0008'),
        ( 9, 3, '20260830 16:20:00', 'paid',      249.00, '20260830 16:22:00', 'PAY-2026-0009'),
        (10, 2, '20260914 12:05:00', 'paid',      144.39, '20260914 12:07:00', 'PAY-2026-0010');
    SET IDENTITY_INSERT dbo.[orders] OFF;

    /* ---------- 11. Lignes de commande (prix figé à la date d'achat) ---------- */
    SET IDENTITY_INSERT dbo.[order_item] ON;
    INSERT INTO dbo.[order_item] ([id_order_item], [id_order], [id_product], [id_lisence], [quantity], [unit_price]) VALUES
        ( 1,  1, 1, 1, 1,  89.90),
        ( 2,  2, 3, 3, 1, 199.00),
        ( 3,  3, 4, 7, 1,  24.50),
        ( 4,  4, 2, 2, 2,  39.99),   -- quantité 2
        ( 5,  5, 7, 2, 1,  29.99),
        ( 6,  6, 1, 5, 1,  89.90),
        ( 7,  7, 5, 8, 1,  59.00),
        ( 8,  8, 8, 6, 1,  49.00),
        ( 9,  9, 3, 4, 1, 249.00),   -- RÉACHAT du produit 3 par le client 3 : impossible en v1
        (10, 10, 1, 1, 1,  89.90),   -- commande multi-produits
        (11, 10, 4, 8, 1,  24.50),
        (12, 10, 7, 3, 1,  29.99);
    SET IDENTITY_INSERT dbo.[order_item] OFF;

    COMMIT TRANSACTION;
    PRINT 'Jeu de données v2 inséré avec succès.';
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
    PRINT 'ERREUR - aucune donnée insérée (rollback).';
    THROW;
END CATCH
GO

/* ---------- 12. Contrôle ---------- */
SELECT 'role' AS table_, COUNT(*) AS nb FROM dbo.[role]
UNION ALL SELECT 'user_',            COUNT(*) FROM dbo.[user_]
UNION ALL SELECT 'seller',           COUNT(*) FROM dbo.[seller]
UNION ALL SELECT 'product',          COUNT(*) FROM dbo.[product]
UNION ALL SELECT 'liscence',         COUNT(*) FROM dbo.[liscence]
UNION ALL SELECT 'review',           COUNT(*) FROM dbo.[review]
UNION ALL SELECT 'product_seller',   COUNT(*) FROM dbo.[product_seller]
UNION ALL SELECT 'product_liscence', COUNT(*) FROM dbo.[product_liscence]
UNION ALL SELECT 'orders',           COUNT(*) FROM dbo.[orders]
UNION ALL SELECT 'order_item',       COUNT(*) FROM dbo.[order_item];
GO

/* La vue de compatibilité renvoie une ligne par ligne de commande (12 ici) */
SELECT 'vue user_product' AS table_, COUNT(*) AS nb FROM dbo.[user_product];
GO

/* Contrôle : aucune commande dont le total diffère de la somme de ses lignes */
SELECT o.[id_order], o.[total] AS total_commande, SUM(oi.[quantity] * oi.[unit_price]) AS somme_lignes
FROM dbo.[orders] o
JOIN dbo.[order_item] oi ON oi.[id_order] = o.[id_order]
GROUP BY o.[id_order], o.[total]
HAVING o.[total] <> SUM(oi.[quantity] * oi.[unit_price]);
GO
