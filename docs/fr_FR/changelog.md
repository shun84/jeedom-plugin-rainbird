# Changelog plugin RainBird

>**IMPORTANT**
>
>Pour rappel s'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.
# 04/12/2026
- Widget : une zone dont la commande « Lancer la zone » ou l'état est masqué (case « Afficher » décochée dans l'onglet Commandes) n'apparaît plus dans la liste ; si elle arrose, l'état « Arrosage : … » la signale toujours. Merci pour la suggestion !

# 03/12/2026
- Nouveau widget (PC et mobile) : zones avec leur nom, leur durée et la zone en cours, boutons lancer / arrêter, retard pluie réglable avec − et +, capteur de pluie, test de toutes les zones (double appui), heure du boîtier
- Les boutons n'apparaissent que pour un utilisateur autorisé à exécuter ; lancement bloqué si la durée de la zone n'est pas réglée ou pendant un retard pluie
- Bibliothèque **pyrainbird 6.0.2** (d'Allen Porter), installée par les dépendances au lieu d'une copie embarquée : **Debian 12 (Python 3.11) obligatoire**, relancer les dépendances après la mise à jour
- Un seul appel par minute pour lire tout l'état (zones, retard pluie, capteur, date, heure), au lieu d'un par information et par zone ; une seule exécution par action
- Nouvelle commande **Connecté** ; un Rain Bird injoignable ne fait plus écrire de message d'erreur à la place des valeurs
- Mot de passe chiffré dans la base Jeedom et transmis par variable d'environnement (plus dans la ligne de commande)
- Le Rain Bird n'est interrogé à l'enregistrement que si l'adresse ou le mot de passe change
- Lancer une zone sans durée réglée affiche une erreur au lieu de ne rien faire ; arrosage refusé pendant un retard pluie
- Correction : « Stop Irrigation » mettait à jour une zone inexistante ; les zones 11 à 19 lançaient la mauvaise zone
- Suppression de l'« Ajustement saisonnier » : la commande ne faisait que lire la valeur, sans la modifier
- Les commandes « Programme » ne sont plus créées sur les modèles sans programmes (ESP-RZXe)
- Dépendances : plus d'`apt-get autoremove`, nouvel environnement Python remplacé seulement si l'installation réussit

# 14/06/2022
- Fix bug de la vrai mise en place de l'environnement virtuel de Python

# 25/05/2022
- Modification des dépendances en utilisant les environnements virtuel de python pour pas interférer avec d'autres plugins de jeedom

# 16/05/2022
- Rajout de 4 zones pour les appareils à 12 zones comme le **Esp-tm2**

# 14/05/2022
- Rajout le lien entre le plugin rainbird et agenda

# 13/05/2022
- Otpimisation des dépendances

# 07/05/2022
- Optimisation widget coté dashboard & mobile

# 12/03/2022
- Optimisation entre l'action et mise à jour du widget
- Optimisation du html en utilisant les widgets de jeedom
- Rajout de la fonction graphe de la version 4.2 de jeedom
- Rajout de certains génériques de la version 4.2 Jeedom

# 29/11/2021
- Mise en place du plugin
