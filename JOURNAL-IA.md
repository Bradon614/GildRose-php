# Journal d'utilisation de l'IA — Gilded Rose

Projet : `GildedRose_php` — kata Gilded Rose, version PHP 8.6, PHPUnit 9.6.
Cours : PROG5 — Clean Code.

---

## 1. Objectif du travail

L'exercice consistait à reprendre une implémentation volontairement illisible du kata
Gilded Rose et à la transformer en code propre, testable et modifiable, sans casser
le comportement existant — puis à ajouter une règle métier nouvelle (les objets
« Conjured ») et à documenter la démarche.

L'IA a servi d'**assistant technique et pédagogique** : elle a inspecté le code,
proposé les étapes, écrit les tests et le code de production, exécuté les
vérifications et rédigé les rapports. L'étudiant est resté le **décideur** : il a
fixé les contraintes, validé ou refusé chaque proposition, approuvé les fichiers de
référence, créé les branches, géré les fusions et les push pendant les phases
interactives, et autorisé explicitement l'intégration finale ainsi que la rédaction
de ce journal.

Ce document distingue systématiquement ce qui a été **proposé**, ce qui a été
**retenu** et ce qui a été **écarté**.

---

## 2. Méthodologie

La démarche a suivi une règle d'or : **on ne refactorise jamais ce qu'on n'a pas
d'abord figé par des tests**.

| Phase | Contenu | Résultat |
|---|---|---|
| 0. Inspection | Lecture seule du dossier PHP : structure, versions, dépendances, tests, état Git | Rapport d'inspection, aucune modification |
| 1. Caractérisation | Tests qui enregistrent le comportement **réel** de départ + deux *golden masters* (1 article, 30 jours) | 39 tests, filet de sécurité |
| 2. Refactorisation | Six micro-étapes (M1 → M6), comportement strictement constant | `updateQuality()` : 50 → 6 lignes |
| 3. Règle Conjured | 3.1 tests d'abord, 3.2 implémentation, 3.3 mise à jour du *golden master* après validation | 49 tests |
| 4. Cas limites | Cinq cas de bord réellement manquants (pas de doublons) | 54 tests |
| 5. Qualité du code | Comparaisons strictes, constantes de seuils, style ECS | ECS entièrement propre |
| 6. Audit | Relecture selon les six principes du cours | Ce document |

Chaque micro-étape a donné **un commit unique**, avec un protocole de vérification
identique : `php -l`, suite PHPUnit complète, empreintes des *golden masters*,
empreintes du fixture sur 30, 100 et 365 jours, PHPStan, ECS en lecture seule
(jamais `--fix` automatique).

Le fixture sur 30, 100 et 365 jours a servi d'**oracle comportemental gratuit** : il
étend la vérification bien au-delà de ce que couvrent les tests unitaires, sans
écrire une ligne de test supplémentaire.

---

## 3. Utilisation de l'IA

Les consignes ont été fournies sous forme de cahier des charges structuré (objectif,
contraintes, résultats attendus, format de rapport). Les messages exacts ne sont pas
reproduits ici : ce qui suit résume les **décisions réellement prises** et les
**vérifications réellement effectuées**, telles qu'elles ressortent de l'historique
Git et des résultats d'exécution.

### 3.1 Inspection initiale (phase 0)

- **Demandé** : examiner uniquement le dossier PHP, en lecture seule, et ne rien
  supposer des problèmes connus de la version Java.
- **Proposé** : inventaire de la structure, des versions, des dépendances, des tests
  existants, comparaison avec la spécification du kata, état Git.
- **Constat honnête** : contrairement à l'hypothèse de départ, la version PHP était
  **fidèle à la spécification sauf pour Conjured**. Aucun bug n'a été trouvé sur les
  articles normaux, Aged Brie, Backstage passes ou Sulfuras.
- **Vérifications** : les tests ont été exécutés dans une **copie isolée** hors du
  dépôt, parce qu'ApprovalTests crée des fichiers lors d'un premier passage.

### 3.2 Tests de caractérisation (phase 1)

- **Demandé** : protéger le comportement existant avant toute refactorisation ;
  remplacer les tests factices ; conserver les deux tests d'approbation.
- **Retenu** : un `dataProvider` décrivant chaque catégorie avant/après une journée ;
  deux tests dédiés documentant les comportements inhabituels (Conjured traité comme
  un article normal, noms inconnus traités silencieusement comme des articles
  normaux) ; remplacement de l'assertion factice `'fixme'`.
- **Écarté** : l'approbation automatique des *golden masters*. L'étudiant a exigé de
  voir la sortie complète avant d'approuver, et l'a validée explicitement.
- **Point de vigilance soulevé** : le premier passage d'ApprovalTests crée des
  fichiers `.approved.txt` **vides** puis échoue. Une approbation réflexe aurait
  produit un faux filet de sécurité.

### 3.3 Refactorisation progressive (phase 2)

Huit micro-étapes, chacune proposée avec bénéfice, risque de régression et tests de
vérification, puis validée séparément :

| Étape | Contenu | Décision de l'étudiant |
|---|---|---|
| M0 | Verrouiller les qualités hors bornes avant de toucher au code | Acceptée |
| M1 | Constantes pour les noms d'articles et le plafond | Acceptée |
| M2 | Helpers de qualité bornés | Acceptée |
| M3 | Prédicats de type et d'expiration | Acceptée |
| M4a | Dispatch + articles normaux et Aged Brie | Acceptée, scindée en deux |
| M4b | Backstage passes | Acceptée |
| M5 | Bonus Backstage en un seul incrément | Acceptée |
| M6 | Reset explicite à zéro | Acceptée |

Décisions imposées par l'étudiant : pas de polymorphisme ni de *design pattern*,
pas de changement de l'API publique, comparaisons strictes reportées à l'étape 5,
commentaires du code en anglais.

### 3.4 Règle Conjured (phase 3)

- **Demandé** : écrire d'abord les tests, puis implémenter ; valider le *golden
  master* séparément.
- **Ambiguïté détectée et signalée** : la spécification ne dit pas ce qui se passe le
  jour où l'objet expire. Trois lectures étaient possibles (perte 2 puis 4 ; perte 2
  puis 2 ; perte 2 seulement). L'étudiant a tranché pour la deuxième, cohérente avec
  les articles normaux.
- **Retenu** : méthode paramétrée `updateDegradingItem(Item $item, int $dailyLoss)`
  plutôt qu'une méthode dédiée ; reconnaissance par préfixe avec `str_starts_with()`.
- **Écarté** : les noms combinant plusieurs catégories (par exemple « Conjured Aged
  Brie »), déclarés hors périmètre.
- **Golden master** : les quatre lignes modifiées ont été affichées avant
  approbation ; aucune ré-approbation à l'aveugle.

### 3.5 Cas limites et qualité (phases 4 et 5, mission finale)

- **Demandé** : compléter les cas limites **sans doublons**, puis améliorer la
  qualité du code.
- **Retenu (phase 4)** : cinq cas réellement manquants, après sondage préalable du
  comportement réel — plancher atteint exactement, plafond sur la branche
  d'expiration d'Aged Brie, gains depuis une qualité nulle, et un nom contenant
  « Conjured » sans commencer par lui.
- **Retenu (phase 5)** : comparaisons strictes, constantes de seuils Backstage,
  style du test d'approbation, commentaire de classe expliquant la mutation en
  place.
- **Écarté volontairement** : introduire une constante `MIN_QUALITY`. Le code ne
  normalise **pas** une qualité négative (un article à −5 reste à −5) : l'appeler
  « qualité minimale » aurait annoncé un invariant que le programme ne garantit pas.
- **Écarté volontairement** : nommer les taux de dégradation (1 et 2). Ils
  apparaissent une seule fois chacun, juste à côté d'un prédicat qui nomme déjà la
  catégorie, et la constante aurait fait doublon avec le nom de la méthode.

---

## 4. Décisions techniques

### Pourquoi des tests de caractérisation

Le code de départ n'a pas été écrit avec une spécification fiable sous la main : sa
seule vérité est son comportement. Les tests de caractérisation enregistrent donc ce
que le programme **fait**, et non ce qu'il **devrait** faire. C'est ce qui a permis
de refactoriser six fois de suite en prouvant à chaque fois que rien n'avait bougé.

Ils ont aussi mis au jour des comportements non documentés, conservés tels quels :

- une qualité initiale supérieure à 50 n'est **pas** ramenée à 50 ;
- une qualité initiale négative n'est **pas** corrigée ;
- un nom inconnu est traité comme un article normal, sans erreur.

### Pourquoi préserver le comportement historique

Une refactorisation qui change le comportement n'est pas une refactorisation, c'est
une modification fonctionnelle non annoncée. Les écarts par rapport à la
spécification ont donc été **conservés puis corrigés séparément**, quand une règle
métier l'exigeait explicitement — et dans ce cas, les tests de caractérisation
concernés ont été **réécrits**, pas ré-approuvés en silence.

### Pourquoi des méthodes dédiées par catégorie

L'original enchaînait des conditions imbriquées sur sept niveaux, mêlant
classification, dégradation, progression, expiration et bornage. Le dispatch par
catégorie (`updateItem()`) place chaque règle dans une méthode qui tient en une
phrase, avec une imbrication maximale de 1. Un lecteur peut désormais lire une règle
sans reconstituer les autres.

### Pourquoi partager la logique de dégradation entre normal et Conjured

Les deux catégories ne diffèrent que par **un chiffre** : leur perte quotidienne. Le
corps commun, y compris la règle « après expiration, la même perte s'applique une
seconde fois », est écrit **une seule fois** dans `updateDegradingItem()`. Dupliquer
la méthode aurait recréé exactement le défaut que le refactoring venait de supprimer.

### Pourquoi `str_starts_with()`

La spécification parle de « les éléments Conjured », c'est-à-dire d'une **catégorie**
et non d'un article unique. Une comparaison d'égalité aurait lié la règle au nom
exact du fixture. La reconnaissance par préfixe est testée dans les deux sens : le
test positif (`Conjured Sword`) et le test négatif (un nom qui contient le mot sans
commencer par lui, et qui reste donc un article inconnu).

### Pourquoi le Golden Master n'a été mis à jour que pour Conjured

Parce que c'était la **seule** modification de comportement voulue. La comparaison
ligne à ligne a montré exactement quatre lignes modifiées sur 361 : la colonne
`Conjured Mana Cake` des jours 1 à 4. Toutes les autres catégories étaient identiques
au caractère près, ce qui constitue la meilleure preuve disponible que la
refactorisation n'a rien cassé. Un *golden master* modifié sans règle métier
associée aurait été un masquage de régression.

---

## 5. Résultats des tests

### État final

```
PHPUnit 9.6.39 — OK (54 tests, 108 assertions), 0 échec
```

| Fichier de test | Tests | Assertions | Rôle |
|---|---|---|---|
| `GildedRoseCharacterizationTest` | 38 | 76 | Comportement historique, toutes catégories et bornes |
| `ConjuredItemTest` | 12 | 24 | Règle Conjured et portée de sa reconnaissance |
| `GildedRoseTest` | 2 | 6 | Contrat de base : noms conservés, un seul passage par article |
| `ApprovalTest` | 2 | 2 | *Golden masters* 1 article et 30 jours |

### Analyse statique et style

| Outil | Résultat |
|---|---|
| `php -l` (tous les fichiers) | Aucune erreur |
| PHPStan, niveau `max` | Aucune erreur sur `src/` et `tests/` |
| PHPStan, `fixtures/texttest_fixture.php:28` | **2 erreurs préexistantes**, non corrigées volontairement |
| ECS | `[OK] No errors found` — projet entièrement conforme |

Les deux erreurs PHPStan signalent une condition ternaire toujours vraie et un
`$argv` potentiellement non défini dans le **fixture fourni par le kata** ; il a été
laissé intact pour ne pas modifier un fichier dont la sortie sert de référence
comportementale.

### Complexité avant / après

| Indicateur | Avant | Après |
|---|---|---|
| `updateQuality()` | 50 lignes, McCabe 18, imbrication 7 | **6 lignes, McCabe 2, imbrication 1** |
| Méthode la plus complexe | `updateQuality` (McCabe 18) | `updateItem` (McCabe 5) |
| Imbrication maximale | 7 | **1** |
| Duplication de règles | Oui (dégradation écrite deux fois, bornes recopiées 5 fois) | Non |
| Méthodes dans la classe | 2 | 16 (dont 11 de 4 à 8 lignes) |

La classe est passée de 67 à 181 lignes. **C'est assumé** : le code est plus long
mais chaque règle n'existe qu'une fois et chaque méthode tient en une phrase. Le
cours demande du code lisible, pas du code court.

### Preuves de non-régression

- *Golden masters* : empreintes identiques après chaque micro-étape, sauf lors de la
  modification Conjured — voulue, vérifiée ligne à ligne et approuvée.
- **Oracle fixture** : sorties de 30, 100 et 365 jours figées par empreinte SHA-256,
  identiques avant et après chaque refactorisation.
- **Tests de mutation** : des fautes volontaires ont été injectées dans une copie
  isolée du projet pour vérifier que la suite les détecte réellement.

| Mutation injectée | Détectée par |
|---|---|
| Seuil Backstage 5 jours → 4 jours | 3 datasets, dont « cinq jours restants », + *golden master* |
| Seuil Backstage 10 jours → 9 jours | Le dataset « dix jours restants » + *golden master* |
| Taux Conjured 2 → 1 | `ConjuredItemTest` + *golden master* |
| Préfixe `Conjured` → recherche « contient » | **Le test négatif uniquement** |
| Bornes de qualité supprimées (garde + plafond) | 7 datasets, dont « aged brie expired at maximum quality stays capped » |
| Plancher de qualité supprimé | 4 suites, dont `ConjuredItemTest` |
| Sulfuras traité comme un article normal | 5 datasets Sulfuras |
| Reset après concert supprimé | 3 datasets Backstage + *golden master* |

La quatrième ligne est la plus instructive : **seul** le test négatif ajouté à
l'étape 4 détecte un passage de `str_starts_with` à `str_contains`. Sans lui, ce
changement de comportement serait passé inaperçu.

### Contexte d'exécution

- PHP 8.6.0, PHPUnit 9.6.39, ECS 11.5, PHPStan 1.12 — versions non modifiées.
- PHPUnit 9.6 et ECS 11.5 émettent de nombreux avertissements `Deprecated` sous
  PHP 8.6 : bruit de sortie, sans effet fonctionnel.
- Aucune couverture de code mesurable : l'extension xdebug n'est pas installée.

---

## 6. Bilan personnel

### Acquis

- **Ne jamais refactoriser sans filet.** Les tests de caractérisation ont permis six
  refactorisations successives sans une seule régression silencieuse.
- **Un *golden master* est un contrat, pas un formulaire.** Le modifier est un acte
  grave qui doit correspondre à une règle métier explicite et se lire ligne à ligne.
- **La valeur d'un test se mesure à ce qu'il détecte**, pas à son nombre. Les tests
  de mutation ont montré qu'un seul test parmi cinq nouveaux détectait un changement
  précis de la reconnaissance Conjured.
- **Les métriques servent à guider, pas à juger.** Supprimer sept niveaux
  d'imbrication et la duplication valait bien 114 lignes supplémentaires.
- **Nommer, c'est décider.** Écrire `< 11` obligeait le lecteur à traduire
  « dix jours ou moins » ; la constante nommée dit la règle directement.

### Limites assumées

- `Item` reste une classe à propriétés **publiques et mutables**. Le kata interdit de
  la modifier, donc `updateQuality()` continue de modifier les objets de l'appelant
  en place. L'effet de bord est désormais **documenté**, mais il n'est pas supprimé.
- Un nom inconnu reste **silencieusement** traité comme un article normal. Aucune
  exception n'a été ajoutée : ce comportement est celui du kata et il est figé par
  les tests. Dans un vrai projet, une catégorie explicite ou une erreur serait
  préférable.
- Les qualités hors bornes ne sont pas normalisées. C'est cohérent avec le
  comportement historique, mais cela signifie que la classe n'établit pas
  strictement l'invariant « 0 ≤ qualité ≤ 50 » annoncé par la spécification.
- Les seuils Backstage restent exprimés en jours restants (10 et 5) alors que la
  spécification raisonne en « jours ou moins » : le code est plus lisible, mais il
  faut encore connaître le sens du paramètre `sellIn`.
- Les objets combinant plusieurs catégories (« Conjured Aged Brie ») sont hors
  périmètre et ne sont couverts par aucun test.
- Deux erreurs PHPStan subsistent dans le fixture du kata, et la couverture de code
  ne peut pas être mesurée sans xdebug.

### Pistes d'amélioration

1. Écrire une vraie couverture de code en installant xdebug, pour vérifier qu'aucune
   branche de `updateItem()` n'est oubliée.
2. Remplacer le dispatch par chaînes de caractères par une catégorie explicite
   calculée une seule fois, avec une erreur claire sur un nom inconnu — sans toucher
   à `Item`, qui reste protégé par le kata.
3. Introduire une méthode qui renvoie un nouvel état au lieu de muter les objets,
   mais seulement si le contrat du fixture peut être adapté.

### Ce qui doit rester compréhensible et défendable

Chaque commit de ce projet correspond à **une** intention, son message dit pourquoi
et pas seulement quoi, et le comportement est protégé par des tests qui échouent
réellement quand on le casse. C'est le point sur lequel ce travail doit être jugé,
bien plus que sur le nombre de commits ou de tests.
