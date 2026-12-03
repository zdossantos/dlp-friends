# PRD — DLP Friends

## Statut et usage du document

Ce document est la source de vérité du produit DLP Friends. Il définit la
vision, la cible du MVP, les règles métier, les critères de succès et les
évolutions envisagées. Il distingue volontairement le produit attendu de ce
qui est déjà livré.

La matrice d’implémentation est mise à jour au fil des capacités livrées. Elle
doit être mise à jour dès qu’une capacité change de statut. Les détails de
stockage, d’architecture, de sécurité et d’interface appartiennent aux
références spécialisées liées en fin de document.

## Vision et proposition de valeur

DLP Friends est une application de rencontres strictement **amicales** pour les
fans majeurs de Disneyland Paris et de ses univers associés. Elle aide des
personnes partageant des intérêts à se découvrir, à exprimer réciproquement
leur envie d’échanger, puis à discuter en privé.

Le produit évite de chercher des contacts dans des communautés généralistes :
il présente d’abord les administrateurs éligibles, puis privilégie les intérêts
en commun, tout en laissant chaque membre contrôler sa visibilité et ses
interactions.

DLP Friends est un projet indépendant, non affilié à Disney ni à Disneyland
Paris.

## Public et principes non négociables

- Le service est réservé aux personnes âgées de 18 ans ou plus.
- L’âge vérifie la majorité et apparaît sur le profil. Il peut filtrer les
  suggestions selon les préférences privées du membre, sans participer au classement.
- Le swipe est une interaction de découverte amicale, jamais une mécanique de
  rencontre romantique.
- Un match exige deux likes réciproques, à l’exception explicite d’un échange
  d’assistance initié par un administrateur depuis la gestion des membres.
- La vie privée prime : aucune ville ou région n’est demandée, la photo
  personnelle n’est pas obligatoire et le membre garde le contrôle de son
  profil et de son compte.
- L’expérience est mobile first, accessible et disponible en français et en
  anglais.
- Aucun personnage, logo ou visuel Disney ne peut être livré sans droit
  d’utilisation démontré.

## Critères de succès du MVP

- Un nouveau membre majeur peut créer un compte vérifié, compléter son profil,
  sélectionner ses intérêts et comprendre l’application grâce au tutoriel.
- Les suggestions favorisent des affinités explicables sans critère
  géographique ou romantique ; le membre peut filtrer par âge, minimum
  d’intérêts communs ou statut Cast Member autodéclaré.
- Deux likes réciproques créent un match et une conversation sans intervention
  manuelle.
- Les membres d’un match peuvent échanger des messages texte en temps réel.
- Un membre peut bloquer une personne et reprendre immédiatement le contrôle
  de son expérience.
- Un membre peut modifier ou masquer son profil et supprimer son compte.
- Le projet peut être déployé de manière reproductible sur Coolify et toutes
  les pull requests vers `main` sont contrôlées automatiquement.

## Cible fonctionnelle du MVP

### Compte et accès

- Inscription et connexion par e-mail et mot de passe, vérification de
  l’adresse, réinitialisation du mot de passe, protection contre les tentatives
  abusives et gestion des sessions.
- Date de naissance obligatoire et refus de l’inscription avant 18 ans.
- Connexion simplifiée via Google.
- Après vérification, profil obligatoire puis tutoriel produit obligatoire
  avant l’accès à l’espace membre.
- Le tutoriel enseigne successivement le refus d’une carte, le like, le match,
  puis l’ouverture et l’usage d’une conversation. Ses interactions restent
  locales et ne créent aucune donnée sociale.

### Profil, intérêts et représentation

- Nom d’affichage public non unique, âge calculé depuis le compte, bio courte,
  fréquence de visite et visibilité. Aucun prénom n’est stocké.
- Jusqu’à trois liens facultatifs, un par réseau : Instagram, Facebook, TikTok,
  YouTube et X. Visibilité indépendante `hidden`, `matches` (par défaut) ou
  `members`. Le propriétaire voit toujours ses liens ; les autres membres
  autorisés les voient seulement dans les profils détaillés, y compris depuis
  les événements. Aucun lien sur les cartes de découverte ni dans les listes.
  Le blocage dans les deux sens et l’indisponibilité du profil priment.
  Les liens s’ouvrent dans un nouvel onglet avec une indication de service
  externe ; « Tous les membres » avertit du contact possible avant un match.
- Disneyland Pass facultatif : Bronze One, Bronze Max, Silver, Gold ou Bronze
  (ancienne gamme, conservé distinctement). Cast Member est une case indépendante
  cumulable avec tout pass. Ces informations autodéclarées, sans vérification ni
  droit applicatif, se modifient et se retirent dans le profil. Le pass apparaît
  comme une petite carte SVG originale dans la zone avatar des profils détaillés
  et des cartes de découverte, y compris depuis les événements, trajets et profils
  passés ; Cast Member a son propre tag dans la même zone avatar. Le blocage dans les deux sens
  et l’indisponibilité du profil empêchent leur diffusion à l’autre membre.
- Avatar actif obligatoire, choisi dans un catalogue administrable. Chaque
  avatar associe une image à un fond dégradé défini par deux couleurs.
- Photo personnelle facultative, distincte de l’avatar obligatoire. Les images
  sont validées, redimensionnées, privées et débarrassées de leurs métadonnées
  EXIF.
- Sélection multiple d’intérêts actifs. La limite par défaut est de cinq et un
  administrateur peut la régler entre 1 et 100.
- Les catégories d’intérêts restent un regroupement technique interne, ni
  visible ni administrable dans le MVP.
- Un intérêt archivé disparaît des sélecteurs, profils publics et calculs
  d’affinité. Son historique est suspendu sans consommer de capacité ; une
  réactivation ne restaure que les sélections disposant encore de capacité.
- Masquer son profil le retire des nouvelles suggestions et des listes de
  conversations des autres membres. Les conversations existantes restent
  accessibles par leur URL directe, continuent d’accepter les messages et
  réapparaissent dans les listes dès que le profil redevient visible.

### Découverte et matching

- Les cartes de découverte permettent le like ou le refus.
- Le membre peut régler ses filtres privés dès la création du profil, puis les
  modifier via les paramètres accessibles depuis Découvrir. La plage d’âge,
  le minimum d’univers favoris actifs en commun et l’option Cast Members
  uniquement se combinent avant le classement.
- Les administrateurs éligibles apparaissent toujours avant les autres profils,
  y compris lorsque la pile contient déjà des cartes chargées. Dans chaque
  groupe, le classement favorise le nombre d’intérêts actifs communs, puis la
  fréquence de visite commune lorsque ce bonus est activé.
- Une cible sociale doit conserver le rôle `user` et une adresse vérifiée.
- Les profils déjà évalués, bloqués, masqués, incomplets ou indisponibles sont
  exclus.
- Un profil passé ou liké n’est plus reproposé au même membre. Depuis Explorer,
  le membre peut consulter ses profils passés disponibles dans une liste
  paginée, du refus le plus récent au plus ancien, puis choisir « Découvrir ».
  Un bouton à icône ouvre cet historique. Les profils s’y consultent dans un
  panneau coulissant, en conservant la page et le défilement de la liste.
  La conversion retire le profil de cet historique. Les profils masqués,
  incomplets, indisponibles ou bloqués dans un sens ou dans l’autre sont exclus.
- Il n’existe ni limite quotidienne ni annulation libre de swipe dans le MVP.
  Depuis une surface membre qui propose le like, un refus antérieur peut
  toutefois être remplacé une seule fois par un like ; un like reste
  irréversible.
- Le détail du score et les contraintes de paire sont définis dans
  [`data-model.md`](data-model.md).

### Messagerie et blocage

- Chaque match possède une conversation privée textuelle.
- Les messages sont limités à 2 000 caractères. Chaque membre peut ajouter ou
  retirer un unique « J’aime » par message ; le total est synchronisé en temps
  réel et l’auteur reçoit une notification dédiée lorsque l’autre membre aime
  son message. Pièces jointes, GIF, autres réactions, édition et suppression de
  message sont hors MVP.
- Une conversation vide propose trois amorces aléatoires parmi un catalogue
  bilingue actif stocké en base. Leur sélection préremplit un brouillon qui
  reste modifiable avant un envoi explicite.
- Le fil identifie visiblement l’expéditeur, sépare les jours dans le fuseau de
  l’application et utilise un fond décoratif Lucide adapté au thème saisonnier.
- L’avatar et le nom de l’en-tête privé, ainsi que les noms d’auteurs des
  conversations privées, d’assistance et de groupe (événements et trajets),
  ouvrent le profil dans un drawer sans quitter le fil. La fermeture conserve
  brouillon, historique chargé et position de lecture, puis rend le focus au
  déclencheur. Un profil masqué, incomplet, inactif ou bloqué dans un sens ou
  l’autre est indisponible ; les réseaux sociaux suivent leurs règles de visibilité.
- Seuls les deux membres du match peuvent lire et envoyer des messages.
- Les compteurs associés à une liste de conversations ignorent les échanges
  dont l’autre profil est masqué. Le masquage ne désactive ni l’accès direct,
  ni l’envoi, ni les notifications d’une conversation existante.
- Le blocage est disponible depuis un profil ou une conversation. Il retire les
  suggestions et interdit les nouveaux contacts, messages, réactions et signaux
  privés. Les deux participants conservent l’historique en lecture seule par
  URL directe, ainsi que le signalement, sans notification explicite du blocage.
- Un administrateur ne peut pas être bloqué.
- Le signalement des échanges privés et leur examen administratif sont livrés ; le signalement de profils et les outils avancés restent différés.

### Événements amicaux et notifications

- Tout membre peut créer un événement amical avec une date, un lieu général,
  un lieu précis, une capacité et une inscription automatique ou validée par
  l’organisateur.
- L’organisateur occupe une place. Le lieu précis et l’identité des
  participants restent privés jusqu’à l’acceptation.
- L’espace événements ne comporte que deux écrans principaux : Découvrir et
  Mes événements. Les événements complets disparaissent de Découvrir mais
  restent accessibles à leur organisateur et aux membres acceptés depuis Mes
  événements, où les rôles d’organisateur et de participant sont séparés.
- Les détails, la création, la modification, les participants, leur profil et
  les demandes d’inscription s’ouvrent dans un drawer sur mobile et une modale
  sur ordinateur. Les URL directes et les notifications reconstruisent le même
  écran principal et le même panneau que la navigation manuelle.
- La liste privée des participants utilise leurs avatars et nomme le membre
  connecté « Moi ». Elle propose le like, y compris après un refus antérieur,
  ou l’accès à la conversation lorsque le match existe. Un membre bloqué est
  neutralisé visuellement et seul l’auteur du blocage peut le débloquer. Le
  profil reste consultable dans le panneau sans quitter l’événement. Les refus,
  retraits, désinscriptions et annulations décrivent leur conséquence dans une
  confirmation explicite.
- La date, les lieux et la capacité peuvent être modifiés jusqu’à 24 heures
  avant le début ; la capacité ne peut jamais passer sous les places occupées.
  Le mode est verrouillé dès la première demande.
- Les changements de date ou de lieu, décisions d’inscription, retraits et
  annulations produisent des notifications persistantes dans l’application.
  Leur ouverture mène à l’événement concerné.
- Chaque événement possède une discussion de groupe réservée à l’organisateur
  et aux participants acceptés. La messagerie commune distingue les onglets
  Privées et Groupes ; un groupe ouvre le même historique et le même formulaire
  d’envoi, avec les mêmes droits et non-lus. L’accès depuis l’événement reste
  disponible dans le panneau adaptatif. La discussion
  affiche un compteur de messages non lus et reçoit les messages en temps réel.
  Les sélecteurs Privés et Groupes de la messagerie affichent chacun le total
  de leurs messages reçus non lus. Un message de groupe produit une notification
  persistante et une alerte Push sur les appareils autorisés, avec accès direct
  à la discussion. La préférence « Messages de groupe », activée par défaut,
  coupe ces alertes indépendamment des messages privés sans masquer les non-lus.
  La lecture acquitte les notifications jusqu’au message consulté ; leur
  suppression reste disponible dans le centre de notifications.
  Chaque inscription acceptée, immédiate ou validée par l’organisateur, ajoute
  une annonce système au fil, sans saisie du participant. La désinscription
  ajoute une annonce de départ ; le retrait par l’organisateur a son propre
  libellé. Les demandes en attente ou refusées ne sont pas annoncées. Ces lignes
  centrées, traduites en français et anglais et sans réaction, restent dans
  l’historique, sont diffusées après commit et participent aux non-lus habituels,
  sans notification persistante ni Push supplémentaire. Aucun historique des
  inscriptions antérieures au déploiement n’est reconstruit.
  Un retrait, une exclusion ou un blocage révoque définitivement l’accès. Une
  annulation la rend immédiatement consultable uniquement ; elle est également
  archivée sept jours après le début de l’événement.
- Le centre de notifications réunit aussi les matches et messages existants,
  avec filtres par catégorie et état non lu ; une notification de conversation
  ouvre la conversation correspondante.

### Annonces de l’application (issue 317)

- Un administrateur prépare manuellement un titre et un texte brut FR/EN,
  avec lien HTTPS facultatif, pour tous les comptes éligibles ou une sélection
  nominative (500 comptes maximum). Tous les rôles sont éligibles si le compte
  est actif, vérifié et sans demande de suppression.
- L’aperçu fige le contenu et l’audience avant confirmation. La catégorie
  « Annonces de l’application », activée par défaut, se désactive dans les
  réglages pour les notifications persistantes et leurs éventuels Push.
- La case « Envoyer aussi une notification Push » est décochée par défaut.
  Le Push respecte également l’abonnement de l’appareil. Aucun e-mail n’est envoyé.
- Les exclusions et préférences sont revérifiées à la livraison. L’administration
  consulte les compteurs de notifications persistantes en attente, livrées,
  exclues et en échec, puis peut reprendre la diffusion sans doublon, même après
  suppression individuelle d’une notification. Le contenu envoyé est immuable.
- Le panneau existant permet lecture et suppression. Pour une annonce de version,
  le lien ouvre `/fr/nouveautes` ou `/en/whats-new` selon la langue du destinataire.
  Cet envoi n’active pas un service worker et ne force aucun rechargement PWA.

### Récapitulatif hebdomadaire par e-mail

- Désactivé par défaut pour les comptes existants et les nouvelles inscriptions,
  activable et désactivable dans Réglages → Notifications, indépendamment du
  Web Push. « Tout désactiver » désactive également les e-mails.
- Le dimanche à 15 h, heure de Paris, un membre actif, vérifié et disposant d’une
  adresse utilisable reçoit un rappel uniquement si une conversation visible et
  non archivée contient un message reçu non lu depuis strictement plus de trois
  jours. Les blocages et interlocuteurs masqués ou inactifs sont exclus.
- L’e-mail FR/EN contient le nombre de conversations avec des messages reçus
  non lus et, selon un second réglage désactivé par défaut, le nombre de nouveaux
  univers croisés depuis le dimanche précédent à 15 h. Les univers croisés seuls
  ne déclenchent aucun envoi. Aucun nom ni contenu privé n’est repris.
- La livraison est réservée une seule fois par membre et échéance. Le worker
  vérifie à nouveau les non-lus, préférences et disponibilités avant l’envoi,
  abandonne une période expirée et reprend les erreurs temporaires de transport.

### Administration

- Le rôle `admin` donne accès à un tableau de bord et aux catalogues d’intérêts
  et d’avatars, ainsi qu’à la lecture des échanges explicitement signalés.
- Le tableau de bord présente des courbes quotidiennes et comparaisons de périodes,
  l’activation actuelle des nouveaux inscrits, les premiers messages des matchs,
  la communauté et les intérêts sélectionnés. Il utilise les données conservées
  sans collecte supplémentaire ; [définitions et limites](admin-usage-statistics.md).
- À la première complétion d’un profil après vérification de l’e-mail, une
  inscription autonome par e-mail ou Google produit une alerte persistante
  « Administration » pour chaque administrateur actif ayant activé ce réglage.
  Le réglage individuel est activé par défaut et ne supprime pas l’historique
  ni les alertes de modération partenaire. Les comptes créés administrativement
  et les attributions ultérieures de rôle ne déclenchent aucune arrivée.
  L’alerte ouvre la fiche administrative du membre, avec repli vers le centre
  de notifications si la cible devient indisponible. Le Web Push reste
  générique et dépend du consentement de l’appareil et de la préférence
  « Administration » ; une arrivée ne se rejoue pas après une modification.
- Le catalogue d’intérêts permet création, traduction, renommage,
  réordonnancement, archivage, réactivation et suppression selon les règles
  d’usage historique.
- Le catalogue d’avatars permet création, modification, réordonnancement,
  archivage et suppression selon les contraintes de sélection.
- L’administration choisit deux avatars actifs et distincts pour le tutoriel,
  puis consulte ses statistiques et la progression des membres éligibles.
- La gestion des membres recherche par nom d’affichage ou e-mail et présente,
  par compte, les likes et refus envoyés/reçus, matches, messages envoyés,
  personnes bloquées et blocages reçus. Le contenu des messages est accessible uniquement dans la fiche d’un échange signalé.
- Un administrateur peut supprimer immédiatement un compte membre après une
  confirmation explicite. Il ne peut jamais supprimer un autre administrateur.
- Un administrateur peut créer ou rouvrir un échange privé classique avec un
  membre. La paire reste unique, limitée à ces deux participants et ne crée
  aucun swipe artificiel. Le dialogue existant « Vos univers se croisent » est
  présenté lors de la première création.
- Les profils administrateurs sont identifiés dans l’application par le badge
  « Administrateur » et une bordure dorée sur leurs cartes et pages profil.

### Espace partenaire (issue 199)

- Les rôles `user`, `partner` et `admin` sont cumulables. L’administration peut
  attribuer ou retirer `user` et `partner` depuis la liste des membres après
  confirmation, avec audit ; `admin` reste attribué par la console. Un compte
  partenaire seul n’accède ni aux fonctions sociales ni à l’administration et
  arrive directement dans son espace après authentification. Un compte admin
  sans rôle membre arrive directement dans l’administration.
- Un compte cumulant les rôles membre et partenaire peut changer d’espace
  depuis un bouton dédié ajouté à la navigation basse, sans remplacer l’accès
  direct au profil membre. Le sélecteur indique l’espace courant, sans modifier
  ni mémoriser les rôles du compte.
- L’administration regroupe les fiches, les annonces et les statistiques dans
  un sous-menu « Partenaires » distinct de l’espace de travail du partenaire.
  Les soumissions de fiche et d’annonce créent aussi une notification persistante
  pour chaque administrateur actif, dans la catégorie « Administration », avec
  un accès direct à la file de validation concernée.
- Le partenaire enregistre une fiche avec noms et descriptions obligatoires
  français/anglais et une image contrôlée. L’enregistrement modifie le brouillon,
  pas la version publique ; la soumission fige une révision. L’administrateur
  approuve ou refuse avec motif. Seule la version approuvée est publiée.
- Les accueils SSR `/fr` et `/en` affichent au plus six fiches publiées, dans
  l’ordre manuel administrateur. La section disparaît lorsqu’il n’y en a aucune.
- Les annonces suivent une modération distincte : brouillon, attente,
  approbation ou refus, puis envoi et état envoyé ; une annulation est possible
  avant le début de l’envoi. Le texte et le lien HTTPS sont validés côté serveur.
  Une annonce soumise n’est plus éditable ; après un refus, sa nouvelle version
  repart en brouillon et doit être approuvée.
- L’approbation administrative lance immédiatement l’envoi de l’annonce. La
  relance manuelle reste disponible pour reprendre un traitement interrompu.
  Le délai entre deux envois d’un même partenaire vaut 30 jours par défaut et
  est configurable. La reprise d’une livraison échouée ne renvoie pas les
  notifications déjà livrées ou ignorées.
- Les annonces créent une notification durable dans l’application et, lorsque
  le membre l’a explicitement autorisé sur un appareil, une alerte Web Push
  générique. Leur réception est activée par défaut et le membre peut se désinscrire à tout moment,
  lire le contenu figé reçu dans un drawer sur mobile ou un dialogue sur bureau,
  ouvrir explicitement le lien et retirer une annonce avec confirmation.
  L’ouverture du message compte une lecture ; seul le lien compte un clic.
  Le partenaire ne choisit aucun segment ni destinataire.
- Les statistiques exposent uniquement les volumes et taux agrégés : livraisons,
  lectures, retraits, clics uniques et totaux ; l’administrateur dispose en plus
  des compteurs opérationnels et de la relance. Aucune liste de destinataires
  ni histoire individuelle n’est accessible au partenaire ou à l’administrateur.
- Export, suppression, historique reçu et conservation de deux ans des données
  historiques, avec suspension des purges pour les propriétaires bannis, sont décrits dans [`security-privacy.md`](security-privacy.md).
  Aucun e-mail partenaire, paiement ou système publicitaire n’est livré.

### Contrôle des données

- Le membre peut modifier son profil et ses intérêts actifs.
- Il peut masquer temporairement son profil des suggestions.
- Un membre actif peut demander la suppression définitive de son compte. L’accès et la
  visibilité cessent immédiatement ; une purge asynchrone idempotente supprime
  les données associées 30 jours après la demande.
- Chaque rôle accède aux réglages personnels (compte, sécurité, apparence,
  notifications, export et suppression) sans profil social ni tutoriel terminé.
  Les préférences de découverte restent réservées aux membres éligibles.
- Il peut exporter ses données de profil, intérêts, matches et tous ses messages
  propres encore conservés, même si le pair est masqué, bloqué ou inactif.
- Les exigences détaillées de suppression, conservation et sauvegarde sont
  définies dans [`security-privacy.md`](security-privacy.md).

### Langues et interface

- Le français est la langue par défaut et de repli ; l’anglais est également
  pris en charge.
- Les thèmes clair, sombre et système sont persistés.
- Les ambiances saisonnières `halloween` et `christmas` complètent cette
  préférence sans la remplacer. Un administrateur peut les planifier ou les
  activer manuellement ; l’activation manuelle reste prioritaire jusqu’à sa
  désactivation explicite.
- Les parcours sont responsive, utilisables au clavier et compréhensibles sans
  dépendre uniquement de la couleur.
- Le langage visuel et les règles de composants sont définis dans
  [`design-system.md`](design-system.md).

## Retours privés des membres (issue 328)

Depuis Mon profil, « Proposer une idée » ouvre un drawer avec nature, zone et
explication (5 000 caractères maximum). Les problèmes techniques passent par ce
formulaire ; les signalements de comportements et conversations gardent leur
parcours dédié. L’envoi est limité à cinq tentatives par heure et par compte.
Une confirmation locale suit l’envoi, sans mail, notification ni push.

L’administration dispose d’une liste paginée filtrable (nature, zone, statut),
d’un détail avec auteur et lien vers sa fiche existante, et d’une note interne.
Les statuts sont À traiter, En cours d’étude, Retenu, Non retenu, Réalisé.
« Retenu » ne promet ni réalisation ni délai. Aucun suivi membre, vote,
catalogue public ou réponse intégrée n’est proposé.

## État d’implémentation

| Capacité                                                                         | Statut                                 | État observé                                                                                                                                                                                                                                                                                                                 |
| -------------------------------------------------------------------------------- | -------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Inscription e-mail, vérification et récupération                                 | **Implémenté**                         | Fortify, pages et tests couvrent le parcours. L’inscription e-mail est suspendue lorsque le quota journalier ou mensuel Resend atteint 100 % ou ne peut pas être vérifié ; Google reste disponible (issue 272).                                                                                                              |
| Majorité, compte actif et contrôle d’accès social                                | **Implémenté**                         | Stockage, middlewares et tests sont présents.                                                                                                                                                                                                                                                                                |
| Liens de réseaux sociaux facultatifs                                             | **Implémenté**                         | Cinq réseaux, trois liens maximum, visibilité serveur, export et purge, bulles accessibles FR/EN.                                                                                                                                                                                                                            |
| Profil, avatar obligatoire et intérêts                                           | **Implémenté**                         | Parcours membre et catalogues administrables sont livrés.                                                                                                                                                                                                                                                                    |
| Filtres personnels des suggestions (issue 271)                                   | **Implémenté**                         | Création du profil et paramètres du compte, plage d’âge −5/+5 ans et minimum d’univers actifs communs à zéro par défaut, Cast Members uniquement sur activation, export et tests FR/EN.                                                                                                                                                                          |
| Découverte, swipes et match réciproque                                           | **Implémenté**                         | Service de classement, historique personnel paginé des profils passés, conversion en like, actions et tests sont présents.                                                                                                                                                                                                   |
| Conversations, amorces, messages, réactions, saisie, présence et état de lecture | **Implémenté**                         | Trois amorces aléatoires issues d’un catalogue bilingue en base facilitent le premier message. Le stockage, la diffusion privée, les J’aime uniques synchronisés en temps réel, leurs notifications in-app/PWA, l’indicateur de saisie éphémère, la présence confidentielle, la recherche locale et les tests sont présents. |
| Blocage et déblocage                                                             | **Implémenté**                         | Effet immédiat sur découverte et conversation.                                                                                                                                                                                                                                                                               |
| Événements amicaux, inscriptions et discussion de groupe                         | **Implémenté**                         | Deux écrans principaux, panneaux adaptatifs, rôles distincts, participants avec profils intégrés, deux modes d’inscription, confidentialité, cycle de vie, notifications et chat temps réel avec non-lus sont couverts.                                                                                                      |
| Récapitulatif hebdomadaire par e-mail (issue 180)                                | **Implémenté**                         | Dimanche 15 h Paris, réglages désactivés par défaut et activables volontairement, messages anciens non lus, compteurs bilingues sans contenu privé et livraison unique en file sont couverts.                                                                                                                                |
| Centre de notifications persistant                                               | **Implémenté**                         | Matches, messages et événements sont regroupés, filtrables et ouvrent leur élément cible.                                                                                                                                                                                                                                    |
| Alertes administratives de nouveaux membres (issue 245)                          | **Implémenté**                         | Première complétion vérifiée e-mail/Google, réglage individuel, notification persistante unique, cible administrative protégée et Push générique bilingue sont couverts.                                                                                                                                                     |
| Lien de bio Instagram (issue 283)                                                | **Partiel — recette appareil requise** | `/open`, `/fr/open` et `/en/open` proposent une aide bilingue, la copie du lien et une continuation sans boucle ; les ouvertures et secours restent à vérifier dans Instagram sur iPhone et Android. Voir [`instagram-browser.md`](instagram-browser.md).                                                                    |
| PWA mobile et Web Push (issues 182 et 203)                                       | **Implémenté**                         | Installation Android/iOS, fonctionnement hors ligne sûr, mise à jour contrôlée, consentement explicite, révocation par appareil et alertes génériques pour toutes les catégories sont couverts.                                                                                                                              |
| Tutoriel produit obligatoire                                                     | **Implémenté**                         | Progression persistée et statistiques admin sont livrées.                                                                                                                                                                                                                                                                    |
| Gestion administrative des membres                                               | **Implémenté**                         | Recherche et compteurs, suppression confirmée, échange privé admin/membre et identification visuelle des admins sont livrés ; les échanges signalés disposent d’une consultation dédiée.                                                                                                                                     |
| Espace partenaire et annonces modérées (issue 199)                               | **Implémenté**                         | Rôles cumulables et audités, fiches bilingues révisées, six cartes SSR au maximum, envoi automatique après approbation, préférence membre révocable activée par défaut, interactions et statistiques agrégées, export/suppression/rétention et tests sont livrés.                                                            |
| Français et anglais                                                              | **Implémenté**                         | Résolution de locale et catalogues backend/frontend sont présents.                                                                                                                                                                                                                                                           |
| Univers éditorial                                                                | **Implémenté**                         | Tutoiement, vocabulaire canonique et catalogues par feature sont contrôlés automatiquement.                                                                                                                                                                                                                                  |
| Thèmes clair, sombre et système                                                  | **Implémenté**                         | Préférence persistée et interface correspondante sont présentes.                                                                                                                                                                                                                                                             |
| Ambiances saisonnières Halloween et Noël (issue 189)                             | **Implémenté**                         | Planification administrative, priorité manuelle, palettes claire/sombre, décorations Lucide et célébrations de match dédiées sont livrées.                                                                                                                                                                                   |
| Ambiance enrichie des conversations (issue 185)                                  | **Implémenté**                         | Expéditeurs, séparateurs de jour locaux, bulles distinctes et fonds Lucide standard/Halloween/Noël sont couverts à partir de 320 px.                                                                                                                                                                                         |
| Logo coloré et favicon multi-support (issue 209)                                 | **Implémenté**                         | Variantes de logo clair/sombre et favicon arrondi SVG, ICO 16/32/48 px et Apple Touch Icon 180 px sont harmonisés sur les surfaces publiques, membres et légales.                                                                                                                                                            |
| Accueil public et référencement bilingue                                         | **Implémenté**                         | Landing pages françaises et anglaises, métadonnées SEO, données structurées, sitemap public et exclusion des parcours privés sont livrés.                                                                                                                                                                                    |
| Contributions au projet                                                         | **Implémenté**                         | Page publique FR/EN accessible depuis le pied de page de l’accueil ; contribution par fork et PR GitHub, validation et fusion réservées à zdossantos. |
| FAQ publique bilingue                                                            | **Implémenté**                         | Pages françaises et anglaises indexables, réponses visibles, métadonnées localisées, liens depuis l’accueil et présence dans le sitemap sont livrés.                                                                                                                                                                         |
| Nouveautés publiques bilingues                                                   | **Implémenté**                         | Seules les versions comportant des fonctionnalités sont affichées, de la plus récente à la plus ancienne, avec une couverture française et anglaise contrôlée en CI.                                                                                                                                                         |
| Page introuvable personnalisée                                                   | **Implémenté**                         | La réponse conserve le statut 404 et propose un retour localisé vers l’accueil public ou l’espace autorisé de la session, sans indexation.                                                                                                                                                                                   |
| Explication publique du classement et du matching                                | **Implémenté**                         | Pages françaises et anglaises indexables, liées depuis l’accueil, décrivant l’éligibilité, les priorités, le bonus de fréquence, le départage et la réciprocité.                                                                                                                                                             |
| Mesure d’audience et suivi d’indexation                                          | **Implémenté**                         | GA4 ne charge qu’après consentement explicite, avec refus et retrait accessibles, choix conservé six mois, Consent Mode basic et chemins normalisés ; Search Console s’appuie sur une validation configurable, le sitemap et robots.txt.                                                                                     |
| Retours privés des membres | **Implémenté** | Drawer de profil, traitement administratif privé, export et purge à deux ans (issue 328). |
| Retours d’interaction et mouvement accessible                                    | **Implémenté**                         | Décisions de carte optimistes avec rollback, célébration de match, états occupés, feedback de messagerie, navigation et réduction des animations sont couverts.                                                                                                                                                              |
| Connexion Google                                                                 | **Implémenté**                         | Socialite fournit le parcours Google, avec liens uniques sans stockage de jetons, contrôle de majorité et tests automatisés.                                                                                                                                                                                                 |
| Photo personnelle facultative                                                    | **Planifié**                           | Aucun flux de téléversement membre n’existe.                                                                                                                                                                                                                                                                                 |
| Export des données                                                               | **Implémenté**                         | Les réglages génèrent à la demande un export JSON authentifié, téléchargé directement sans fichier conservé côté serveur.                                                                                                                                                                                                    |
| Suppression différée sous 30 jours                                               | **Implémenté**                         | La confirmation exige le mot de passe lorsqu’il est utilisable et une acceptation explicite pour un compte exclusivement social. L’accès, les sessions et les liens sociaux sont révoqués immédiatement ; un job gardé purge les données après 30 jours et le scheduler récupère les échéances manquées.                     |
| Signalement des échanges et bannissement (issue 256)                             | **Implémenté**                         | Confirmation, blocage facultatif présélectionné, revue intégrale en lecture seule, clôture auditée, bannissement sans expiration et conservation protégée. Le signalement de profils reste différé.                                                                                                                          |

Les preuves détaillées de cet instantané sont consignées dans
[`documentation-inventory.md`](documentation-inventory.md).

## Décision produit — filtres personnels (issue 271, 20 octobre 2026)

Décision validée : les paramètres du compte permettent de choisir deux bornes
inclusives d’âge avec un curseur à deux poignées et un minimum d’univers favoris
actifs en commun. « Activités communes » désigne ces centres d’intérêt, pas la
participation aux événements ni l’activité récente.

Sans personnalisation, la plage suit l’âge courant du membre moins cinq et plus
cinq ans, bornée à 18–120 ans ; le minimum commun vaut zéro. Les bornes choisies
sont ensuite persistées comme âges absolus. Le minimum commun accepte 0–100,
indépendamment du nombre de sélections courant : un seuil devenu impossible
produit simplement une liste vide. Les conditions se combinent par ET.

Le 3 décembre 2026, l’option « Je souhaite voir uniquement des Cast Members »
complète ces filtres. Elle est réservée aux membres qui déclarent ce statut
sur leur profil et reste désactivée par défaut.
Le parcours initial enregistre les valeurs modifiées. Sans modification de
la plage d’âge, celle-ci continue de suivre l’âge courant.

Ces préférences privées filtrent uniquement les nouvelles suggestions reçues,
y compris les cartes précédemment chargées et les administrateurs. Elles ne
changent ni la visibilité du membre chez les autres, ni le classement, ni les
profils passés, ni les fiches accessibles, ni les matches ou échanges existants.
Les exclusions de sécurité restent prioritaires. Un état vide invite à ajuster
les filtres depuis les paramètres du compte.

## Hors périmètre du MVP

- Compagnons pour une date de visite précise.
- Groupes, fil communautaire et collections publiques.
- Recherche par ville ou distance.
- Limites quotidiennes, annulation de swipe et filtres supplémentaires.
- Signalement de profils, équipe de modération et outils avancés.
- Paiement, abonnement et moteur publicitaire ; les annonces partenaires
  modérées avec désinscription membre constituent le seul parcours partenaire livré.

## Évolutions envisagées

### V2 — Compagnons de visite

Permettre de trouver des amis pour une prochaine visite sans transformer le
produit en réseau social généraliste : intention ou fenêtre de visite,
découverte de membres compatibles sur une période proche, contrôle fin de la
visibilité avant le match, puis extension du traitement par une équipe de modération.

### Après V2 — À évaluer sur usage réel

- Options de matching plus fines, sans critère romantique.
- Administration enrichie au-delà des catalogues et du tutoriel.
- Fonctions communautaires uniquement si un besoin réel est validé.

## Références spécialisées

- [`data-model.md`](data-model.md) : modèle métier, stockage et matching ;
- [`technical-architecture.md`](technical-architecture.md) : architecture
  réellement implémentée ;
- [`design-system.md`](design-system.md) : langage visuel, composants et
  accessibilité ;
- [`editorial-guidelines.md`](editorial-guidelines.md) : voix, vocabulaire et
  règles de rédaction ;
- [`security-privacy.md`](security-privacy.md) : sécurité, confidentialité et
  contrôle des données ;
- [`operations.md`](operations.md) : exploitation et fiabilité ;
- [`quality-ci-cd.md`](quality-ci-cd.md) : qualité, CI et livraison ;
- [`engineering-principles.md`](engineering-principles.md) : principes de
  développement.

## Pages légales publiques livrées

Les issues 42 et 43 sont implémentées par quatre documents SSR indexables :
`/fr/conditions-generales-utilisation`, `/en/terms-of-use`,
`/fr/politique-confidentialite` et `/en/privacy-policy`. L’inscription exige une
case non précochée et conserve la version `2026-10-04` avec l’heure serveur.
Les comptes existants de tous les rôles doivent accepter explicitement cette version avant de retrouver les routes privées ; la case est initialement décochée.

## Signalement des échanges et sanction (issue 256)

Un participant actif, majeur et vérifié peut signaler un échange, même archivé,
bloqué ou masqué. Il confirme l’accès administratif à toute la conversation,
y compris ses messages anciens et ultérieurs. Le blocage est proposé avec
« Oui » sélectionné ; un administrateur reste signalable sans pouvoir être
bloqué. Sept motifs sont proposés, dont la drague ; précision et décision sont
limitées à 1 000 caractères. Un seul signalement ouvert par auteur et échange
est permis, et un nouveau peut être envoyé après clôture.

Les administrateurs actifs consultent une file et les messages originaux paginés
en lecture seule. La file distingue les éléments à traiter des éléments clôturés,
avec compteurs et retour au filtre et à la page d’origine. L’historique reçu par
un membre est accessible aux administrateurs depuis sa fiche administrative et
son profil dans l’application, y compris le profil consulté depuis un événement.
Il regroupe tous les signalements conservés qui ciblent ce membre, ouverts ou
clôturés, avec pagination ; les signalements émis par ce membre en sont exclus.
Le détail donne accès à la fiche administrative des deux personnes et à leur
profil public lorsque les autorisations de visibilité le permettent.
Les listes n’exposent pas les messages privés. Consultation et clôture sont
auditées sans copier les messages ni modifier leur lecture. L’accès subsiste après clôture, blocage, masquage ou
bannissement. Un administrateur peut bannir ou réactiver tout compte non admin,
quel que soit son rôle, avec motif et confirmation ; aucun terme n’est prévu.

Le bannissement révoque les accès privés, sessions, Push et temps réel, annule
les événements futurs organisés, retire les inscriptions futures et dépublie
les contenus partenaires. La levée ne restaure pas ces états. Les données et
identifiants du compte banni sont conservés sans échéance : les purges sont
suspendues et la suppression d’un autre compte ne détruit pas ses données.
La demande de suppression en application est interdite au compte banni ;
la suppression administrative explicite reste disponible. Le contact légal
reste accessible et les textes ne restreignent pas les droits légaux.

## Visites personnelles — évolution hors MVP (issue 305)

L’espace Sorties réunit Événements et Visites. Les visites personnelles sont
désormais implémentées : calendrier mensuel par défaut, agenda mobile alternatif, journées
ou séjours de 1 à 30 jours inclusifs, dont la fin se situe au plus tard dans les
12 prochains mois calendaires (Europe/Paris). Les chevauchements sont autorisés ;
un membre n’est compté qu’une fois par jour, hors propriétaire. Le filtre de
consultation cible les matchs par défaut. Les séjours
terminés disparaissent des surfaces.

L’audience globale est initialement « Moi uniquement ». Elle peut être limitée
aux matchs actuels ou ouverte aux membres éligibles ; chaque transition réelle
vers tous les membres exige une confirmation. Le réglage s’applique aux visites
actuelles et futures, indépendamment des liens sociaux et des trajets.

La recherche par nom ignore casse et accents et traite les caractères spéciaux
littéralement. Le filtre matchs et la sélection d’un membre portent uniquement
sur les visites autorisées. Les aperçus montrent trois personnes ; la liste
complète indique le total exact et est paginée par 30. Les propres visites
restent consultables et modifiables quel que soit le filtre ou leur audience.
Les blocages dans les deux sens, le masquage du profil et la perte d’éligibilité
retirent immédiatement les visites des autres membres.

Les visites ne créent aucun événement, groupe, message ou contact. Les trajets
forment un domaine distinct, décrit ci-dessous. Les autres ambitions de
« Compagnons de visite » restent envisagées.

## Trajets entre membres — évolution hors MVP (issue 304)

Sorties propose Événements, Visites et Trajets. Un trajet est un aller ou un
retour distinct en voiture, train, RER ou bus, futur dans les douze prochains
mois calendaires à Paris. Il ne gère ni paiement ni réservation de transport.
L’audience initiale est Mes matchs ; tout élargissement réel à tous les membres
exige une confirmation rouge, vérifiée côté serveur. L’organisateur choisit les
participants par demande puis acceptation. Les places voiture excluent le
conducteur ; les autres transports acceptent au maximum 49 passagers.

Le rendez-vous précis, la liste des participants et la discussion sont réservés
à l’organisateur et aux participants acceptés. Les autres membres autorisés
voient seulement la proposition générale et leur propre demande. La première
acceptation verrouille définitivement transport, sens, origine, destination et
horaires ; le rendez-vous reste modifiable avec notification, les places sans
passer sous l’occupation. Refus, sortie acceptée, exclusion et annulation ont
un motif obligatoire de 1 000 caractères au plus, limité aux personnes concernées.
Le retrait d’une demande en attente ne demande aucun motif.

Une arrivée estimée facultative complète le départ ; elle doit lui être
strictement postérieure. La durée estimée correspond au temps écoulé entre
ces deux horaires, y compris lors des changements d’heure. Sans arrivée connue,
aucune durée n’est affichée. Les horaires sont verrouillés après acceptation.

Les lieux de départ et d’arrivée proposent des suggestions Photon/OpenStreetMap
après trois caractères, via le serveur et après une courte pause de saisie.
Seuls le texte recherché et la langue sont transmis au fournisseur ; le champ
privé du rendez-vous n’utilise pas ce service. La saisie libre reste possible,
y compris en cas de panne, sans obliger le membre à choisir une suggestion.

L’organisateur peut exclure avant le départ. Une sortie volontaire d’un
participant accepté entre douze heures avant le départ incluses et le départ
exclu peut être signalée avec explication. La preuve de sortie survit à une
nouvelle demande. L’administration consulte seulement le dossier minimal ;
elle ne reçoit pas accès à la discussion. Aucune sanction automatique n’en
découle. Clôturer le dossier et bannir un compte restent deux actions distinctes.

La messagerie Groupes réunit événements et trajets. Une discussion trajet est
en lecture seule à l’annulation ou 24 heures après le départ ; sortie,
exclusion et blocage retirent l’accès privé immédiatement. Mes trajets conserve
l’historique minimal propre jusqu’à la purge à trente jours. Notifications dans
l’application et Push selon les préférences Trajets ou Messages de groupe,
sans nouvel e-mail. Les règles de rétention et de gel des comptes bannis
s’appliquent aux nouvelles relations.

## Filtres des événements (issue 319)

Découvrir et Mes événements proposent une recherche textuelle sur le titre et
la description, combinée à deux bornes de date de début facultatives et
inclusives (« Du » / « Au »), en heure de Paris. La recherche est littérale,
insensible à la casse et aux accents ; elle ne porte sur aucune donnée privée.
Le formulaire applique les filtres explicitement et permet de les effacer.

Les filtres sont conservés dans l’URL au rechargement, au retour navigateur,
au changement d’onglet et lors de l’ouverture ou de la fermeture des panneaux.
Ils ne sont pas enregistrés comme préférence de compte. Mes événements filtre
les organisations et les inscriptions, y compris passées ; Découvrir garde
uniquement les événements futurs, disponibles et autorisés. Les exclusions
de visibilité, de blocage et de capacité restent prioritaires.
