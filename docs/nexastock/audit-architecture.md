# NexaStock : audit et architecture cible

Base auditée : `AboubacrineBah/nexastock`, commit `603289b`. Lecture statique ; les tests PHP n’ont pas été exécutés.

## 1. Constats

| Priorité | Constat | Correction |
|---|---|---|
| P0 | Dépôt **public** avec le mot de passe administrateur en clair (`README.md`, `DatabaseSeeder.php`) | Changer ce mot de passe partout où le seeder a tourné ; le lire depuis `.env` ; l’historique Git le conserve |
| P0 | Aucun rôle : tout compte connecté voit les coûts et ajuste le stock | Policies (Lot 1) |
| P0 | Aucune notion de boutique | `tenant_id` + FK composites (Lot 1) |
| P0 | Connexion sans limitation de tentatives | `throttle` par e-mail + IP sur `login.attempt` |
| P1 | CI en échec sur les 3 derniers runs (cause non lue) | Repasser au vert avant le Lot 1 |
| P1 | `composer.json` annonce PHP `^8.3`, le lock exige `>=8.4.1` (Symfony 8.1) | PHP 8.4 sur le VPS et `"php": "^8.4"` |
| P1 | Un ajustement à 0 est impossible (`min:1`) et l’historique ne garde pas l’écart | Saisir le compté, enregistrer le delta |
| P1 | `ProductController::store` : article et mouvement initial hors transaction | `DB::transaction` |
| P1 | Bootstrap, icônes et polices chargés par CDN | Assets locaux via Vite |

Point sain à conserver : transaction + `lockForUpdate()` sur les mouvements.

## 2. Décisions proposées

- **Stock** : unité pivot = demi-pièce. Les balles fermées sont comptées par taille (`bale_stocks`), le détail dans `products.loose_half_pieces`. Vendre une balle exige une balle fermée. Vendre au détail ouvre une balle par un mouvement `bale_opening` tracé.
- **Pourquoi** : `pieces_par_balle` variant selon le lot, un stock unique en demi-pièces ne dit pas combien de balles fermées restent.
- **Coût** : entiers XOF. On stocke la valeur totale du stock, pas un CMP arrondi. Sortie = `round(valeur × q / stock)` ; la dernière sortie prend le reste.
- **Frais d’approche** : prorata par balle (par défaut) ou par valeur, méthode du plus fort reste pour que la somme soit exacte. Ils entrent dans le coût, **pas** dans la dette fournisseur.
- **RBAC** : colonne `users.role` + Policies. Pas de `spatie/laravel-permission` pour 3 rôles fixes.
- **Soldes** : calculés (total − paiements non annulés). Aucune suppression physique.

| Action | owner | stock_manager | seller |
|---|---|---|---|
| Vendre, encaisser | oui | non | oui |
| Saisir une réception (quantités et prix) | oui | non | non |
| Voir coûts et marges | oui | non | non |
| Ajuster le stock | oui | oui | non |
| Annuler une vente ou un paiement, gérer les comptes | oui | non | non |

## 3. Risques à traiter dans le code

1. **Fuite inter-boutiques** : un Global Scope ne couvre ni `DB::table`, ni les règles `exists:` / `unique:`. Utiliser `Rule::exists(...)->where('tenant_id', ...)`. Le scope doit échouer fermé (aucun tenant = aucune ligne). `tenant_id` n’est jamais `fillable`.
2. **Concurrence** : verrouiller les produits dans l’ordre des `id` (évite les interblocages), puis `bale_stocks` ; `DB::transaction($fn, 3)`.
3. **Hors ligne** : une vente en file reste un brouillon sans numéro. Le serveur revalide stock et prix à la synchro ; `client_uuid` empêche les doublons ; prévoir le jeton CSRF expiré (419). Le service worker ne met pas en cache les pages authentifiées.
4. **PDF et WhatsApp** : `wa.me` ne joint pas de fichier. Utiliser le partage natif du téléphone (Web Share API), sinon un lien signé à durée courte, lisible par quiconque le détient. `isRemoteEnabled = false` dans DomPDF.
5. **Tests** : SQLite en mémoire ne reproduit ni les verrous ni les types MySQL. Ajouter un job CI MariaDB/MySQL.
6. **Production** : `APP_DEBUG=false`, HTTPS, sauvegarde quotidienne chiffrée hors du VPS avec restauration testée.

## 4. Ordre des migrations (Lot 1, puis 2 et 3)

1. `tenants` ; `users.tenant_id`, `role`, `is_active`
2. `brands`, `products` (refonte), `bale_stocks`, `suppliers`, `customers`
3. `receptions`, `reception_lines`, `stock_movements`, `document_sequences`
4. `sales`, `sale_lines`, `customer_payments`, `supplier_payments`

La refonte suppose qu’aucune donnée réelle n’est en production. Sinon, il faut une migration de reprise.

## 5. Décisions validées (28/12/2026)

Ouverture automatique des balles avec trace ; frais d’approche répartis par balle ; réceptions saisies par l’owner seul ; aucune donnée en production.
