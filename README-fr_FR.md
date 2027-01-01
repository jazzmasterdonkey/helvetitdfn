# HelvetiTDFN

[English](README.md) · **Français** · [Deutsch](README-de_DE.md) · [Italiano](README-it_IT.md)

Module gratuit pour [Dolibarr](https://www.dolibarr.org), destiné aux entreprises suisses au **taux de la dette fiscale nette (TDFN)**.
Il comptabilise les ventes et les charges **TVA comprise**, sans lignes de TVA séparées.

> ### ⚠️ À lire avant d'installer
> - **Version de test.** Le module n'a été testé qu'avec des documents fictifs, pas encore sur une comptabilité réelle.
> - **Essayez-le d'abord sur une copie de vos données**, jamais directement sur votre Dolibarr de production.
> - **Vous l'utilisez à vos propres risques.** L'auteur n'offre aucune garantie et décline toute responsabilité : voir [Responsabilité](#responsabilité).

## Est-ce pour vous ?

**Oui**, si votre entreprise est au TDFN et si vous voulez une comptabilité TVA comprise dans Dolibarr.

**Non**, si vous êtes à la **méthode effective** : vos comptes de TVA seraient faux. N'activez pas ce module.

## Ce que le module change

Dolibarr sépare toujours la TVA. Au TDFN, vous ne récupérez pas l'impôt préalable et l'impôt dû est un pourcentage du chiffre d'affaires : ces lignes séparées sont inutiles.

### Avec « Comptabilité (partie double) »

Vente de 1 000.00 hors taxe à 8,1 % (exemple fictif) :

| Compte | Dolibarr seul | Avec HelvetiTDFN |
| --- | ---: | ---: |
| Clients (débit) | 1 081.00 | 1 081.00 |
| Ventes (crédit) | 1 000.00 | **1 081.00** |
| TVA due (crédit) | 81.00 | aucune ligne |

Achat de 500.00 hors taxe à 8,1 % (exemple fictif) :

| Compte | Dolibarr seul | Avec HelvetiTDFN |
| --- | ---: | ---: |
| Achats (débit) | 500.00 | **540.50** |
| Impôt préalable (débit) | 40.50 | aucune ligne |
| Fournisseurs (crédit) | 540.50 | 540.50 |

Il en va de même pour les avoirs, les notes de frais, les acomptes et les escomptes.

### Avec « Comptabilité (simplifié) »

Il n'y a pas d'écritures dans ce mode : le module agit sur le rapport *Résultat / Exercice*. L'analyse des **documents enregistrés** compte les ventes et les charges TVA comprise, puis déduit les paiements de TVA enregistrés. L'analyse des **paiements** est déjà TVA comprise dans Dolibarr et ne change pas.

### Ce qui ne change jamais

Vos factures, leurs PDF et les écritures déjà transférées en comptabilité. Aucun fichier de Dolibarr n'est modifié.

## Ce que le module ne fait pas

- Il **ne calcule pas l'impôt dû** et ne prépare pas le décompte TVA.
- Il ne comptabilise pas l'impôt dû : saisissez-le vous-même à chaque période.
- Il ne gère pas l'impôt sur les acquisitions (prestations de l'étranger).

## Installation

1. **Sauvegardez** votre base de données et vos documents.
2. Téléchargez `module_helvetitdfn-x.y.z.zip`, puis déployez-le depuis la liste des modules de Dolibarr, onglet de déploiement d'un module externe. Vous pouvez aussi copier le dossier `helvetitdfn` dans `htdocs/custom/`.
3. Activez **HelvetiTDFN**.
4. Ouvrez sa configuration et indiquez la **date de début**, de préférence le premier jour d'un exercice. Faites-le **avant le prochain transfert en comptabilité**.
5. Enregistrez.

> Sans date de début, **tous** les documents pas encore transférés passent TVA comprise, même les anciens.

Mises à jour : la recherche de mises à jour dans la liste des modules de Dolibarr annonce les nouvelles versions (depuis la 1.2.1). Elle lit seulement le numéro de version sur GitHub et n'envoie aucune de vos données. Pour mettre à jour, déployez le nouveau fichier ZIP de la même façon.

## Contrôler le premier transfert

1. Ouvrez l'aperçu du journal des ventes et du journal des achats, sans transférer.
2. Vérifiez qu'il n'y a plus de ligne de TVA et que la vente ou la charge est au montant TVA comprise.
3. Vérifiez que le total des débits est égal au total des crédits.
4. Transférez une courte période, puis comparez les soldes des clients et des fournisseurs avec vos factures ouvertes.

Si un chiffre ne colle pas, ne transférez pas et désactivez le module.

## Réglages

| Réglage | Effet |
| --- | --- |
| Date de début | Les documents datés avant ce jour restent traités comme dans Dolibarr seul. |
| Ventes, Achats, Notes de frais | Chaque type de document peut être désactivé. |
| Escomptes | Partie double uniquement. |

- Un escompte ou une perte sur un client douteux suit la date de sa facture. Un avoir suit sa propre date. Un acompte utilisé plus tard suit la date de l'acompte.
- Si une période chevauche la date de début, les journaux des achats et des notes de frais ne prennent que les documents antérieurs et affichent un message. Transférez-les, puis choisissez une période qui commence à la date de début.
- Facultatif : la constante `HELVETITDFN_FAMILY` range le module dans une rubrique de votre choix.

## Revenir en arrière

Désactivez le module : les prochains transferts redeviennent ceux de Dolibarr seul. Les écritures déjà transférées restent TVA comprise. Pour les refaire, supprimez-les du grand livre et transférez à nouveau, ou restaurez votre sauvegarde.

## Limites connues

- Dolibarr ne comptabilise les escomptes que depuis la version 23.
- Pertes sur clients douteux : Dolibarr ne les comptabilise pas jusqu'à la version 24. Saisissez-les vous-même, TVA comprise. Si une version ultérieure de Dolibarr les comptabilise, le module inclut la TVA dans la perte quand *Ventes* est activé.
- Comptabilité simplifiée : les escomptes ne sont pas déduits des rapports. Le *Journal des ventes*, le *Journal des achats* et le résultat par projet montrent encore la TVA séparée.
- La vue « déjà transféré » d'un journal est recalculée avec les réglages actuels. Le grand livre, lui, ne change pas.
- Non testés : factures de situation, retenue de garantie, multidevises.

## Compatibilité

Dolibarr 21 ou plus récent, PHP 7.4 ou plus récent. Testé avec Dolibarr 21.0.4, 22.0.5, 23.0.4, 24.0.5 et 25.0.0-beta, sous PHP 8.3 et MariaDB.

## Donner votre avis

Signalez un problème ou une idée dans les [issues GitHub](https://github.com/jazzmasterdonkey/helvetitdfn/issues). Indiquez vos versions de Dolibarr et de PHP, le type de comptabilité, l'écriture obtenue et l'écriture attendue.
**Ne publiez jamais de données réelles** : remplacez les noms et les montants.

## Responsabilité

Ce module est un logiciel libre, fourni gratuitement et **en l'état, sans aucune garantie**, expresse ou implicite, notamment d'exactitude, de conformité aux règles fiscales ou comptables, ou d'adéquation à un usage particulier.

**Dans toute la mesure permise par la loi, l'auteur et les contributeurs déclinent toute responsabilité** pour tout dommage direct ou indirect lié à l'utilisation du module ou à l'impossibilité de l'utiliser. Cela comprend notamment les écritures erronées, les décomptes TVA inexacts, les reprises d'impôt, les intérêts moratoires, les amendes, les pertes de données et les pertes financières.

- Vous restez **seul responsable** de votre comptabilité, de vos décomptes TVA, de vos sauvegardes et du contrôle des résultats.
- Ce module et sa documentation ne sont **pas un conseil** fiscal, comptable ou juridique. En cas de doute, consultez un spécialiste ou l'AFC.
- L'auteur ne s'engage à fournir ni assistance, ni correction, ni mise à jour.
- Ce projet est indépendant. Il n'est ni approuvé ni soutenu par l'Administration fédérale des contributions (AFC) ou par l'association Dolibarr.

Les articles 15 et 16 de la [licence GPL v3](LICENSE) s'appliquent. Si vous n'acceptez pas ces conditions, n'utilisez pas ce module.

## Licence et auteur

GPL-3.0-or-later, voir [LICENSE](LICENSE). Auteur : [jazzmasterdonkey](https://github.com/jazzmasterdonkey).
