# Changelog plugin RainBird

>**IMPORTANT**
>
>Pour rappel s'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# 04/12/2026
- Widget : une zone dont la commande « Lancer la zone » ou l'état est masqué (case « Afficher » décochée dans l'onglet Commandes) n'apparaît plus dans la liste ; si elle arrose, l'état « Arrosage : … » la signale toujours. Merci pour la suggestion !

# 08/11/2022
- Rajout de la fonction **get_model_and_version**
- Rajout de la fonction **get_available_stations**
- Rajout de la fonction **get_serial_number**
- Rajout de la fonction **advance_zone**, utiliser pour certain RainBird
- Rajout de la fonction **set_program**, utiliser pour certain RainBird
- Rajout de la fonction **water_budget**, utiliser pour certain RainBird
- Optimisation du code php
- Rajout d'un panel pour avoir toute l'historique de chaque zone
- Rajout de de l'état pour les commandes version 4.3
- Suppression du design car trop chaud à gérer avec le nombre de zone

# 14/06/2022
- Fix bug de la vraie mise en place de l'environnement virtuel de Python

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
