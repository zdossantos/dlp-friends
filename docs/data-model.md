# Modèle métier et logique de matching

Ce document décrit le modèle réellement implémenté. Le périmètre fonctionnel
et son état de livraison sont définis dans le [`PRD.md`](PRD.md).

## Annonces de l’application

`application_announcements` conserve le contenu bilingue, le lien, le type
nouvelle version, l’audience et le choix Push. L’auteur est nullable après
suppression de son compte. La confirmation `sent_at` déclenche les jobs.
`application_announcement_deliveries` réserve une seule livraison par annonce
et utilisateur, avec statut et horodatages. L’identifiant de notification reste
conservé après suppression individuelle pour empêcher toute recréation.
L’export personnel inclut cet historique de livraison propre au destinataire.
Les livraisons sont supprimées en cascade avec le compte destinataire ; la
notification contient seulement son contenu localisé et son lien, jamais l’audience.

## Entités principales

| Entité                                                   | Rôle                                                                                       |
| -------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| `users`                                                  | Identité, authentification, date de naissance et statut de compte                          |
| `social_accounts`                                        | Lien unique entre un utilisateur et Google                                                 |
| `profiles`                                               | Données publiques : nom d'affichage, bio, fréquence de visite, image et visibilité         |
| `interest_categories`                                    | Regroupement technique interne des intérêts ; non administrable dans le MVP                |
| `interests`                                              | Entrées administrables du catalogue, actives ou archivées                                  |
| `interest_profile`                                       | Association multiple entre profil et intérêt, avec l’état de sélection courant ou suspendu |
| `interest_settings`                                      | Réglage unique de la limite de sélections, à 5 par défaut et configurable de 1 à 100       |
| `swipes`                                                 | Décision d'un membre sur un autre : like ou refus                                          |
| `matches`                                                | Paire unique créée après deux likes                                                        |
| `conversations`                                          | Conversation liée à un match                                                               |
| `messages`                                               | Messages d'une conversation                                                                |
| `message_reactions`                                      | J’aime uniques ajoutés par les membres aux messages                                        |
| `conversation_starters`                                  | Catalogue bilingue actif des amorces de premier message                                    |
| `seasonal_themes`                                        | Plages administrables et activation manuelle des ambiances Halloween et Noël               |
| `events`                                                 | Événement amical organisé par un membre, avec horaire, lieux, capacité, mode et annulation |
| `event_registrations`                                    | Demande et état d’inscription d’un membre à un événement                                   |
| `weekly_email_recap_deliveries`                          | Réservation et état de livraison du rappel hebdomadaire, sans contenu privé                |
| `notifications`                                          | Notification persistante catégorisée, localisée et reliée à une cible applicative          |
| `blocks`                                                 | Blocage unidirectionnel entre deux membres                                                 |
| `avatars`                                                | Catalogue administrable : nom, image privée, deux couleurs de dégradé, activation et ordre |
| `roles` / `user_roles`                                   | Rôles cumulables `user`, `partner`, `admin`, distincts des profils                         |
| `partner_profiles` / `partner_profile_revisions`         | Fiche partenaire, version publique et historique modéré bilingue                           |
| `partner_announcements` / `partner_announcement_metrics` | Contenu d'annonce et statistiques agrégées sans identité de destinataire                   |
| `partner_announcement_deliveries`                        | Historique individuel du destinataire avec instantané immuable du contenu reçu             |
| `partner_notification_preferences`                       | Consentement explicite et révocable aux annonces partenaires                               |
| `partner_settings`                                       | Délai global entre deux envois d’un même partenaire, 30 jours par défaut                   |
| `role_audits`                                            | Trace minimale et temporaire des changements de rôle                                       |

## États et contraintes de stockage

- `users.status` vaut `active`, `pending_deletion` ou `banned`. Un compte en suppression n'est jamais découvrable ni connectable.
- `users` contient l'identité de connexion et la date de naissance, mais aucun `username` ni `first_name`.
- `users.self_registered_at` marque les nouvelles inscriptions autonomes e-mail
  et Google ; les comptes antérieurs ou créés administrativement restent sans
  marqueur. `new_member_announced_at` clôt définitivement la première arrivée,
  même sans destinataire, dans la transaction de complétion du profil.
  `admin_new_member_alerts` est un booléen individuel activé par défaut,
  indépendant des préférences Web Push et réservé aux administrateurs.
- `users.weekly_recap_messages` et `weekly_recap_matches` sont des booléens à
  `false` par défaut. La migration de désactivation remet également les deux
  préférences des comptes existants à `false`. Le premier
  contrôle l’envoi ; le second le compteur facultatif d’univers croisés.
- `weekly_email_recap_deliveries` conserve `user_id`, `period_ends_at`, `sent_at`,
  `skipped_at` et les horodatages. La paire `(user_id, period_ends_at)` est unique.
  L’échéance est stockée en UTC et correspond au dimanche à 15 h Europe/Paris.
  Préférences effectives et traces sont exportées ; les traces sont supprimées
  en cascade à la purge du compte. Une réservation `reserved_at` borne le traitement
  concurrent à dix minutes. Pour Resend, `first_attempt_at` et `idempotency_key`
  accompagnent temporairement `resend_payload`, chiffré avec la clé applicative :
  destinataire, expéditeur, sujet et HTML générique figés pour une reprise identique.
  Aucun message privé ni identité de correspondant n’y figure. Le payload est
  effacé au succès, à l’annulation ou à l’échec définitif ; il n’est pas exporté.
  `skipped_at` signifie aussi l’arrêt des reprises après acceptation incertaine,
  sans affirmer que le fournisseur n’a jamais accepté le mail.
- `social_accounts` contient `user_id`, `provider` et `provider_user_id`. La paire `(provider, provider_user_id)` est unique, le lien est supprimé en cascade avec l'utilisateur et aucun jeton OAuth n'est conservé.
- `profiles.display_name` est obligatoire une fois l'onboarding terminé et n'est volontairement pas unique.
- `profiles.onboarding_completed_at` indique qu'un membre a terminé le profil minimal requis.
- `profiles.avatar_id` référence l'avatar choisi. Le profil n'est complet que si cette référence désigne un avatar actif.
- `profiles.social_links` est un JSON nullable contenant au plus trois paires
  `{network, url}`, avec un réseau distinct parmi Instagram, Facebook, TikTok,
  YouTube et X. Seules les URL HTTPS des domaines autorisés du réseau sont
  acceptées, sans identifiants embarqués ni port autre que 443.
- `profiles.social_links_visibility` vaut `hidden`, `matches` (valeur par défaut)
  ou `members`. Ces champs facultatifs ne participent pas à la complétude.
  Ils sont exportés avec le profil et supprimés en cascade à la purge du compte.
- `profiles.disneyland_pass` est une chaîne nullable validée par l’enum
  `DisneylandPass` : `bronze_one`, `bronze_max`, `silver`, `gold`, `bronze`.
  `bronze` représente l’ancienne gamme, sans conversion automatique.
  `profiles.is_cast_member` est un booléen initialisé à faux, indépendant du pass.
  Ces champs facultatifs ne participent pas à la complétude ni aux autorisations ;
  ils figurent dans l’export personnel et disparaissent avec le profil à la purge.
- `profiles.visibility` vaut `visible` ou `hidden`. Seul un profil `visible` appartenant à un compte `active` est découvrable.
- `avatars.image_path` référence un fichier du stockage privé. `primary_color` et `secondary_color` sont des couleurs hexadécimales utilisées pour générer le fond dégradé à l'affichage.
- `interest_categories` sert uniquement à rattacher techniquement les intérêts ; aucune gestion de catégories n’est exposée dans le MVP.
- `interests.is_active` distingue un intérêt actif d’un intérêt archivé. Un intérêt archivé n’est pas proposé dans les sélecteurs, n’est pas affiché dans les profils publics et ne participe pas au matching.
- `interest_profile.is_selected` vaut `true` pour une sélection active et `false` pour une sélection suspendue conservée dans l’historique. Les sélections suspendues ne consomment pas la limite.
- `interest_settings.max_selections` est initialisé à 5 et doit rester compris entre 1 et 100. Réduire cette limite ne supprime pas les sélections existantes ; elle s’applique aux nouvelles sélections et aux restaurations.
- `swipes.decision` vaut `like` ou `pass`; son unicité est `(actor_user_id, target_user_id)`.
- `matches` est unique pour une paire non ordonnée : stocker les deux identifiants dans un ordre canonique (`user_low_id < user_high_id`).
- `messages` porte un identifiant séquentiel, l'auteur, le contenu texte validé,
  `read_at` pour l’état de lecture et les horodatages.
- `seasonal_themes.theme` est limité à `halloween` et `christmas`. Les bornes
  sont toutes deux nulles ou forment une plage ordonnée ; au plus une ligne est
  activée manuellement, et cette activation est prioritaire sur les plages.
- `blocks` est unique pour `(blocker_user_id, blocked_user_id)` et doit être vérifié dans chaque autorisation de conversation ou de matching.
- `events.registration_mode` vaut `automatic` ou `manual`; `cancelled_at` conserve l’événement annulé dans l’historique.
- `event_registrations` est unique pour `(event_id, user_id)`. Son état évolue entre `pending`, `accepted`, `refused`, `withdrawn`, `removed` et `blocked`. Seul `withdrawn` autorise une nouvelle inscription.
- `event_chat_messages.system_type` est nul pour un message rédigé, ou vaut
  `joined`, `left` ou `removed` pour une annonce système. L’annonce est créée
  dans la transaction de la transition d’inscription. `author_user_id` référence
  alors le membre concerné ; `content` reste vide et le texte est traduit à
  l’affichage avec son nom actuel. Les règles de purge et de conservation des
  messages restent applicables, sans copie supplémentaire de son identité.
- L’organisateur compte dans `events.capacity` sans ligne d’inscription. Les transitions qui occupent une place verrouillent l’événement en base afin de ne jamais dépasser cette capacité.
- `partner_profiles.user_id` devient nul à la suppression du compte. Toute
  révision en attente est alors refusée et aucune révision ne peut être publiée
  sans propriétaire existant, actif et hors suppression.
- `partner_announcement_deliveries.partner_announcement_id` devient nul lorsque
  l'annonce source expire. `source_announcement_id`, le titre, le contenu et
  l'URL de destination sont figés à la préparation ; ils ne contiennent aucune
  identité d'expéditeur ou de destinataire. La livraison reste attachée au seul
  destinataire et disparaît avec son compte.
- Une révision de fiche encore publiée n'est jamais éligible à la purge de
  rétention. Les historiques non actifs, annonces terminales, métriques et
  audits expirent par lots de 500 lorsque `expires_at <= now()`.

## Règles essentielles

### Partenaires

- Une fiche appartient à un compte partenaire ; `published_revision_id` désigne
  la révision publique, distincte du brouillon mutable unique (`draft_key`).
  Les révisions passent de `draft` à `pending_approval`, puis `approved` ou
  `rejected`. Les champs FR/EN sont obligatoires et `position` règle l’ordre public.
- Les annonces évoluent entre `draft`, `pending_approval`, `approved`, `sending`,
  `sent`, `rejected` et `cancelled`. Le contenu soumis est figé ; la révision d’une
  annonce refusée crée une nouvelle annonce brouillon. `run_uuid` identifie le
  lancement et `audience_prepared_at` la fin de préparation.
- La paire annonce/destinataire est unique. Les livraisons sont `pending`,
  `delivered`, `failed` ou `skipped` ; une reprise ne recrée pas une notification
  livrée. Les horodatages de lecture, retrait et premier clic sont individuels,
  le compteur total de clics est cumulatif, le jeton de clic est opaque et unique.
- Une métrique unique par annonce stocke préparation, livraison, lecture,
  retrait, clics uniques et clics totaux. Les taux utilisent les livraisons
  effectives comme dénominateur, et valent zéro sans livraison.
- L’absence de préférence signifie refus. Le consentement est unique par
  utilisateur et revérifié au moment de la livraison.
- `role_audits` conserve acteur, cible, rôle, opération et date, sans modification
  après création. Les références de compte sont détachées à leur suppression ;
  les audits et historiques expirables ont une échéance de deux ans.

### Membres et relations sociales

- Un profil appartient à un seul utilisateur.
- Un profil complet doit sélectionner un avatar actif. Archiver cet avatar conserve la sélection mais rend le profil incomplet jusqu'à sa réactivation ou son remplacement.
- Le nom d'affichage public n'est pas unique : plusieurs membres peuvent choisir le même libellé.
- Un profil masqué ne peut pas être proposé à de nouveaux membres.
- Un profil ne peut sélectionner que des intérêts actifs, dans la limite configurée.
- Archiver un intérêt suspend toutes ses sélections actives sans supprimer leur historique et libère immédiatement la capacité correspondante pour chaque profil.
- Réactiver un intérêt restaure ses sélections historiques dans l’ordre des profils uniquement lorsque la capacité est disponible au regard de la limite courante ; les sélections sans capacité restent suspendues.
- Un intérêt actif ayant déjà été utilisé ne peut pas être supprimé. Après archivage, sa suppression est autorisée et retire en cascade toutes ses associations historiques.
- Un utilisateur ne peut pas swiper son propre profil.
- Une paire de profils n'a qu'un swipe par sens, un match et une conversation au maximum. L’échange d’assistance initié par un administrateur réutilise cette même paire et peut créer directement le match et la conversation sans swipe artificiel.
- Un blocage est prioritaire sur un match ou une conversation existante.
- Un administrateur ne peut pas être la cible d’un blocage.
- La suppression de compte doit anonymiser ou supprimer les données conformément à la politique de conservation définie dans [`security-privacy.md`](security-privacy.md).
- Un blocage transforme en `blocked` toute inscription active entre les deux membres. Une suppression organisateur annule puis purge ses événements, sauf ceux nécessaires aux données d’un compte banni, alors conservés sans organisateur ; une suppression participante purge ses propres inscriptions.

## Filtres personnels de découverte (issue 271)

`users.discovery_min_age` et `discovery_max_age` sont des entiers nullables.
L’absence de personnalisation calcule les deux bornes depuis l’âge courant
moins/plus cinq ans, limitées à 18–120 ans. L’enregistrement depuis les paramètres
du compte exige deux entiers ordonnés dans cette plage et les conserve fixes.
`users.discovery_min_common_interests` vaut zéro par défaut et accepte 0–100.
`users.discovery_cast_members_only` est un booléen désactivé par défaut ;
il sélectionne les profils dont `profiles.is_cast_member` est vrai quand le
membre qui consulte a lui-même déclaré ce statut. Les filtres
modifiés à la création du profil sont enregistrés avec ce dernier.
Ces préférences restent privées, sont incluses dans l’export et disparaissent
avec la ligne du compte à la purge.

`DiscoveryService` combine les conditions avant de classer : âge entier
inclus entre les bornes, nombre d’intérêts actifs sélectionnés sur les deux
profils au moins égal au minimum et statut Cast Member si le filtre est actif. Un minimum impossible renvoie zéro résultat.
Le filtre s’applique aussi aux administrateurs et aux identifiants de cartes
transmis par le client ; il ne s’applique pas aux préférences du membre proposé.
Aucun changement de visibilité réciproque, d’historique des profils passés ou
d’accès aux profils et conversations existantes n’est induit.

## Score de proposition V1

Le score est volontairement simple et explicable :

```text
score = nombre d’intérêts communs
      + 0,25 si fréquence de visite identique
```

Les administrateurs éligibles sont présentés avant les autres membres, quel
que soit leur score. Dans chacun de ces deux groupes, les résultats sont triés
par score décroissant. Au sein d’un groupe, le bonus de fréquence ne peut donc
jamais faire passer un profil avec moins d’intérêts communs devant un autre. À score égal, appliquer un tirage aléatoire contrôlé pour éviter de toujours favoriser les mêmes comptes. Les intérêts archivés sont exclus de ce score. Ce score ne crée jamais un match : il détermine seulement l'ordre des profils présentés.

Dans la pile Découverte, l’ordre des profils déjà chargés est conservé après
une décision tant qu’ils restent éligibles, au sein de chaque groupe
administrateurs / autres membres. Les administrateurs éligibles passent toujours
devant les autres cartes, même déjà chargées. Le serveur complète les places
libérées selon ce classement ; le client peut transmettre au maximum cinq
identifiants pour conserver les aperçus, sans contourner les filtres. Les
écritures de clics rapides sont séquentielles ; une erreur restaure aussi les
cartes dont la décision n’a pas encore été envoyée.

Les pages publiques `/fr/matching` et `/en/matching` traduisent ces règles en
langage courant. Toute évolution de l’éligibilité, de l’ordre de classement, du
bonus ou de la réciprocité doit mettre à jour ces pages et leurs tests dans le
même changement.

## Décisions V1 explicites

- Il n'y a ni limite quotidienne de swipes, ni annulation libre dans le MVP. Un
  `pass` peut uniquement être remplacé par un `like` depuis une surface membre
  qui propose cette action ; le `like` obtenu reste irréversible.
- Un profil passé ou liké n'est plus reproposé au même membre. L’historique
  personnel des profils passés réutilise uniquement les lignes `swipes` du
  membre dont la décision reste `pass`, filtrées selon la disponibilité et
  les blocages dans les deux sens. Il est paginé par 20, ordonné par
  `created_at` décroissant puis `id` décroissant. Puisqu’un refus ne peut pas
  être réécrit en refus, la création représente cette décision initiale ;
  aucune date de refus distincte n’est stockée ni affichée. La conversion
  en `like` suffit à retirer la ligne de cet historique.
- La messagerie accepte uniquement du texte brut, limité à 2 000 caractères. Un J’aime est unique par paire `(message_id, user_id)` et son retrait ne modifie ni le message ni son état de lecture. Les pièces jointes, GIF, autres réactions, édition et suppression de message sont hors V1.
- Les amorces de conversation sont localisées en français et en anglais dans la base, activables individuellement et sélectionnées par trois sans répétition pour un échange encore vide.
- Seuls les participants du match lisent la conversation. Un blocage conserve
  cet historique en lecture seule pour les deux participants, mais interdit
  nouveaux messages, réactions et signaux privés.
- L’inscription donne initialement `user`. L’administration peut ensuite modifier
  `user` et `partner` avec confirmation ; `admin` reste géré par console. Le rôle
  partenaire ne confère aucun droit social ni administrateur implicite.
- Le rôle `admin` donne accès au dashboard, à la gestion des membres et aux catalogues d’intérêts et d’avatars. La gestion des membres agrège des compteurs directionnels sans charger le contenu des messages. Elle permet la suppression immédiate d’un membre et la création d’un échange privé avec lui, mais jamais ces actions sur un autre administrateur. La gestion des avatars reste accessible avant la complétion du profil afin de permettre l’ajout initial au catalogue. Ce rôle donne un droit de lecture en consultation dédiée aux échanges explicitement signalés, sans droits de participant. Les catégories d’intérêts restent techniques et ne sont pas gérées dans cette interface.

## Modération des échanges (issue 256)

`conversation_reports` référence la conversation originale, l’auteur et la cible
(nullable après suppression), le motif enum, une précision nullable, le décideur
nullable, la décision et `closed_at`. Une clé `open_key` unique et nullable
`conversation_id:reporter_user_id` protège le rapport ouvert ; la clôture la
libère. `moderation_audits` référence acteur, cible et rapport de façon nullable,
avec opération `view`, `close`, `ban` ou `unban`, motif de décision et date.
Aucun corps de message n’est stocké dans ces tables.

Les comptes `banned` n’ont aucune date de fin. Les extrémités des matches, swipes
et blocages, ainsi que l’organisateur d’un événement, deviennent nullables avec
`nullOnDelete`. Les références de message des réactions privées et de groupe
sont également nullables. Avant suppression, l’Action retire les relations
ordinaires et conserve celles nécessaires aux données bannies ; une conversation
détachée est archivée, un événement conservé est annulé. Ces graphes ne donnent
aucun accès social. Les données du compte explicitement supprimé restent retirées.

## Visites personnelles (issue 305)

`visits` contient `user_id`, `starts_on` et `ends_on` en DATE, et les horodatages.
Les bornes inclusives représentent les jours civils à Paris, sans conversion
UTC. Index `(user_id, starts_on, ends_on)` et `(ends_on, starts_on)` ; la clé
propriétaire est supprimée en cascade. Aucun identifiant de groupe ou trajet
n’est associé. Les séjours peuvent se chevaucher.

`users.visits_visibility` est une préférence indépendante, enum `hidden`
(défaut), `matches`, `members`. La transition persistée vers `members` est
contrôlée sous verrou du propriétaire avec confirmation explicite. Le scope
`Visit::visibleTo` applique l’éligibilité, les blocages réciproques, le profil
visible et complet, l’avatar actif et l’audience avant toute agrégation ou
pagination. La sélection SQL par membres déduplique leurs séjours. Les aperçus
sont bornés à trois profils par jour, la liste complète à 30 par page.

Les séjours terminés depuis au moins 30 jours calendaires sont purgés en lots
de 500 après recontrôle de leur fin et de l’état du propriétaire verrouillé.
La purge automatique est suspendue pour un propriétaire banni.

## Trajets et groupes communs (issue 304)

- `trips` : organisateur nullable, transport, sens, départ général, destination,
  départ UTC, rendez-vous précis, audience, places voiture, première acceptation,
  annulation et motif. La capacité voiture exclut le conducteur.
- `trip_registrations` : couple trajet/membre unique, état pending, accepted,
  refused, withdrawn, removed ou blocked, motif de décision et dates.
- `trip_departures` : preuve distincte d’une sortie volontaire acceptée avec
  participation, membre nullable, départ prévu, sortie effective et motif.
  Une nouvelle demande ne réécrit pas cette preuve.
- `trip_departure_reports` : preuve nullable, auteur/cible/décideur nullables,
  instants minimaux, explication, clé d’unicité du dossier ouvert, clôture et
  décision. La suppression du trajet détache la preuve du dossier.
- `group_chats`, `group_chat_messages`, `group_chat_reads` et
  `group_chat_message_reactions` remplacent les tables de chat événement.
  Les identifiants et curseurs existants sont conservés. Chaque groupe possède
  exactement un événement ou un trajet, chacun unique dans ce contexte.

Le verrouillage suit les comptes par identifiant croissant, puis les trajets,
puis les inscriptions. L’acceptation recontrôle capacité et autorisations dans
la transaction. Les références utilisateur nullables permettent la suppression
explicite sans cascade détruisant les données d’un compte banni lié.
