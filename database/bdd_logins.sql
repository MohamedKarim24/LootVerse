    /* =========================================================
    Création des comptes de connexion SQL Server (SSMS)
    ---------------------------------------------------------
    Deux comptes, tous deux en authentification SQL Server :

        1. shop_admin          -> db_owner sur la base : tout faire
                                (DDL, DML, droits, objets...)
        2. shop_seller_admin   -> DROIT LIMITÉ : lecture + écriture
                                uniquement sur dbo.[product]
                                et dbo.[seller]. Aucun accès aux
                                autres tables (user_, role, review,
                                orders, order_item, et la vue
                                user_product...).

    NOTE v2 : les nouvelles tables dbo.[orders] et dbo.[order_item]
    ne sont VOLONTAIREMENT pas accessibles à shop_seller_admin :
    une commande contient des données clients (montants, paiements).
    shop_admin, lui, est db_owner : il accède à tout.

    PRÉ-REQUIS : le serveur doit accepter l'authentification SQL
    (mode mixte). Vérifier avec :
        SELECT SERVERPROPERTY('IsIntegratedSecurityOnly');  -- 0 = mixte

    UTILISATION : base cible = lootverse (voir les lignes USE et
    DEFAULT_DATABASE : remplace le nom si ta base change),
    puis exécuter le script entier (F5).
    ⚠️ Changez les 2 mots de passe avant toute mise en production.
    ========================================================= */

    USE [master];
    GO

    /* ---------- 1. Logins au niveau du serveur ---------- */

    /* 1.a Administrateur de la base */
    IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'shop_admin')
        CREATE LOGIN [shop_admin]
            WITH PASSWORD = N'Adm1n!Str0ng#2026',
                DEFAULT_DATABASE = [lootverse],
                CHECK_POLICY = ON,
                CHECK_EXPIRATION = OFF;
    ELSE
        ALTER LOGIN [shop_admin] WITH PASSWORD = N'Adm1n!Str0ng#2026';

    /* 1.b Gestion produits / vendeurs */
    IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'shop_seller_admin')
        CREATE LOGIN [shop_seller_admin]
            WITH PASSWORD = N'Seller!Str0ng#2026',
                DEFAULT_DATABASE = [lootverse],
                CHECK_POLICY = ON,
                CHECK_EXPIRATION = OFF;
    ELSE
        ALTER LOGIN [shop_seller_admin] WITH PASSWORD = N'Seller!Str0ng#2026';

    ALTER LOGIN [shop_admin]        ENABLE;
    ALTER LOGIN [shop_seller_admin] ENABLE;
    GO

    /* ---------- 2. Utilisateurs dans la base ---------- */

    USE [lootverse];
    GO

    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'shop_admin')
        CREATE USER [shop_admin] FOR LOGIN [shop_admin] WITH DEFAULT_SCHEMA = dbo;
    GO

    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'shop_seller_admin')
        CREATE USER [shop_seller_admin] FOR LOGIN [shop_seller_admin] WITH DEFAULT_SCHEMA = dbo;
    GO

    /* ---------- 3. Compte administrateur : db_owner ---------- */

    IF NOT EXISTS (
        SELECT 1
        FROM sys.database_role_members rm
        JOIN sys.database_principals r ON r.principal_id = rm.role_principal_id
        JOIN sys.database_principals m ON m.principal_id = rm.member_principal_id
        WHERE r.name = N'db_owner' AND m.name = N'shop_admin')
        ALTER ROLE [db_owner] ADD MEMBER [shop_admin];
    GO

    /* ---------- 4. Compte seller-admin : rôle dédié ---------- */

    IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'role_seller_admin' AND type = 'R')
        CREATE ROLE [role_seller_admin] AUTHORIZATION [dbo];
    GO

    /* Droits sur les DEUX tables autorisées uniquement */
    GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.[product] TO [role_seller_admin];
    GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.[seller]  TO [role_seller_admin];
    GO

    /* Tables de liaison (et, en v2, la vue dbo.[user_product], qui lit
    order_item + orders : sans droit sur les tables de base, la vue
    est donc inaccessible à ce compte, c'est voulu).
    À décommenter UNIQUEMENT si le compte doit
    associer des vendeurs/licences aux produits (relations N-N).
    Sans elles, il peut modifier un produit mais pas ses associations. */
    -- GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.[product_seller]   TO [role_seller_admin];
    -- GRANT SELECT, INSERT, UPDATE, DELETE ON dbo.[product_liscence] TO [role_seller_admin];
    -- GRANT SELECT ON dbo.[liscence]                                 TO [role_seller_admin];
    GO

    IF NOT EXISTS (
        SELECT 1
        FROM sys.database_role_members rm
        JOIN sys.database_principals r ON r.principal_id = rm.role_principal_id
        JOIN sys.database_principals m ON m.principal_id = rm.member_principal_id
        WHERE r.name = N'role_seller_admin' AND m.name = N'shop_seller_admin')
        ALTER ROLE [role_seller_admin] ADD MEMBER [shop_seller_admin];
    GO

    /* ---------- 5. Vérification des droits ---------- */

    PRINT '--- Droits effectifs de shop_seller_admin ---';
    SELECT princ.name AS [compte],
        perm.permission_name AS [droit],
        perm.state_desc AS [etat],
        OBJECT_SCHEMA_NAME(perm.major_id) + '.' + OBJECT_NAME(perm.major_id) AS [objet]
    FROM sys.database_permissions perm
    JOIN sys.database_principals princ ON princ.principal_id = perm.grantee_principal_id
    WHERE princ.name IN (N'role_seller_admin', N'shop_seller_admin')
    ORDER BY [objet], [droit];

    PRINT '--- Rôles ---';
    SELECT r.name AS [role], m.name AS [membre]
    FROM sys.database_role_members rm
    JOIN sys.database_principals r ON r.principal_id = rm.role_principal_id
    JOIN sys.database_principals m ON m.principal_id = rm.member_principal_id
    WHERE m.name IN (N'shop_admin', N'shop_seller_admin');
    GO
