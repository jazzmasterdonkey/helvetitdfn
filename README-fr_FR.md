# HelvetiTDFN

Module Dolibarr pour les entreprises suisses au **taux de la dette fiscale nette** (TDFN, *Saldosteuersatz*).
Il compte les ventes et les charges **TVA comprise**, sans TVA séparée, en comptabilité **simplifiée** ou en **partie double**. Il fonctionne seul. Aucun fichier du cœur de Dolibarr n'est modifié. Licence GPL-3.0-or-later.

*English: [README.md](README.md)*

## Comptabilité en partie double
La comptabilité de Dolibarr sépare toujours la TVA, comme l'exige la méthode effective. Au TDFN, l'impôt préalable n'est pas récupéré et l'impôt dû est un pourcentage du chiffre d'affaires : ces lignes n'ont pas lieu d'être.

Vente de 1 000.00 à 8,1 % (chiffres fictifs) :

| Compte | Dolibarr | Avec le module |
| --- | --- | --- |
| Clients (débit) | 1 081.00 | 1 081.00 |
| Ventes (crédit) | 1 000.00 | 1 081.00 |
| TVA due (crédit) | 81.00 | aucune ligne |

Il en va de même pour les avoirs clients et fournisseurs, les factures fournisseurs, les notes de frais, les escomptes (factures classées payées avec escompte) et les acomptes.
L'aperçu de chaque journal, le transfert au grand livre et l'export CSV montrent les mêmes écritures. Les factures, leur PDF et les écritures déjà transférées ne sont jamais modifiés.

## Comptabilité simplifiée
Ce module de Dolibarr n'a ni écritures ni grand livre : il n'y a donc rien à regrouper, et HelvetiTDFN agit sur les rapports.

Dans *Résultat / Exercice*, par année et par groupe, l'analyse des **documents enregistrés** compte les ventes, les achats et les notes de frais TVA comprise, puis déduit les paiements de TVA (date de fin de période). L'analyse des **paiements** est déjà TVA comprise dans Dolibarr et ne change pas.

## Ce qu'il ne fait pas
**Il ne calcule pas l'impôt dû** et ne prépare pas le décompte TVA. Utilisez un autre outil pour cela, puis comptabilisez l'impôt dû à chaque période, ou enregistrez son paiement en comptabilité simplifiée.

## Installation
1. Copier le dossier `helvetitdfn` dans `htdocs/custom/` (ou déployer `module_helvetitdfn-x.y.z.zip`).
2. Activer le module, puis ouvrir sa configuration, en partie double **avant le prochain transfert en comptabilité**.
3. Indiquer la date de début, de préférence le premier jour d'un exercice, et enregistrer.

### Réglages
- **Date de début** : les documents datés avant ce jour gardent les écritures standard, ou restent hors taxe dans les rapports. Un escompte suit la date de sa facture, un acompte utilisé plus tard suit la date de l'acompte. Vide : pas de limite.
- **Ventes, achats, notes de frais, escomptes** : chacun peut être désactivé. Les escomptes ne concernent que la partie double.
- Optionnel : créer la constante `HELVETITDFN_FAMILY` (exemple : `Swiss Corner`) pour ranger le module dans votre propre rubrique de la liste des modules.

Quand une période chevauche la date de début, les journaux des achats et des notes de frais ne prennent que les documents antérieurs et affichent un message. Transférez-les, puis choisissez une période qui commence à la date de début.

Pour revenir à la méthode effective, transférez tout ce qui appartient à la période TDFN, puis désactivez le module.

## Compatibilité
- Dolibarr 21 ou plus récent, PHP 7.4 ou plus récent. Dolibarr ne comptabilise les escomptes que depuis la version 23.
- Testé avec Dolibarr **21.0.4, 22.0.5, 23.0.4, 24.0.5 et 25.0.0-beta**, PHP 8.3 et MariaDB : `tests/` utilise les vraies pages des journaux et des rapports, avec des documents fictifs. Les autres versions de PHP ne sont pas testées.
- Dans Dolibarr, une facture à plusieurs taux de TVA soldée par un escompte est refusée comme doublon et l'escompte n'est pas transféré. Ce module évite ce problème.

## Limites
> **Préversion :** testée uniquement avec des documents fictifs, pas encore sur une comptabilité réelle.
>
> **Avertissement :** fourni tel quel, sans garantie. Essayez-le sur une copie de vos données et faites contrôler les premières écritures par votre fiduciaire.

- Un avoir suit sa propre date, pas celle de la facture d'origine.
- La vue « déjà transféré en comptabilité » d'un journal est recalculée par Dolibarr avec les réglages actuels. Sans date de début, d'anciens documents y apparaissent TVA comprise, mais le grand livre n'est pas modifié.
- Comptabilité simplifiée : les escomptes ne sont pas déduits par les rapports de Dolibarr. Les pages *Journal des ventes*, *Journal des achats* et le résultat par projet gardent la TVA séparée, car Dolibarr n'y offre pas de point d'extension adapté.
- Les factures de situation, la retenue de garantie et les multidevises ne sont pas testées.
- L'impôt sur les acquisitions (prestations de l'étranger) n'est pas géré.

## Développement
```
php tests/seed.php /chemin/vers/htdocs                          # remplit une base de test VIDE
php tests/journals.php http://127.0.0.1:8080 /chemin/vers/htdocs # VIDE le grand livre, puis contrôle les écritures
php tests/reports.php http://127.0.0.1:8080 /chemin/vers/htdocs  # comptabilité simplifiée ; SUPPRIME les tables du grand livre
./build.sh                                                      # construit module_helvetitdfn-<version>.zip
```

## Auteur
[jazzmasterdonkey](https://github.com/jazzmasterdonkey)

## Licence
GPL-3.0-or-later, voir [LICENSE](LICENSE).
