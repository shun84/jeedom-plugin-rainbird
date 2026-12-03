![icon du site RainBird](https://camo.githubusercontent.com/7bfadb412f350a026aa329f71cb895697e7727f63d8b636bdc62ca8b9742282c/687474703a2f2f69717765622e7261696e626972642e636f6d2f69712f696d616765732f6c6f676f732f7261696e626972642e706e67)

>**IMPORTANT : Debian 12 obligatoire (depuis la mise à jour du 03/12/2026)**
>
>Le plugin utilise la bibliothèque [pyrainbird](https://github.com/allenporter/pyrainbird) 6.0.2, qui demande **Python 3.11 ou plus**, donc **Debian 12** (Bookworm) au minimum. Sur Debian 11, l'installation des dépendances s'arrête avec le message « Python 3.11 ou plus est nécessaire » et le Rain Bird ne répond plus.
>
>Après la mise à jour du plugin, **relancez les dépendances** depuis la page du plugin, même si elles apparaissent vertes.

# Vérification pour le bon fonctionnement du plugin et du contrôleur RainBird
- Le module WiFi RainBird ne doit pas être sur le **Channel 13** de votre wifi.
- Définissez une adresse IP statique pour votre contrôleur **RainBird** via votre Box / Routeur
- L'utilisation de l'application RainBird via le mobile en cours d'exécution peut entraîner des problèmes de connectivité

# Plugin RainBird

Plugin qui permet de gerer votre irrigation avec la solution Rainbird avec Jeedom systeme de domotique.

Il vous faut à tout prit le **WIFI Link** : https://wifi.rainbird.com/

# Configuration du plugin

Après avoir activé le plugin, vérifier que les dépendences sont ok, si c'est pas le cas les installer.

Puis créer votre objet avec l'adresse **IP** et le **Mot de passe** et sélectionner le nombre de zones que vous avez et sauvegarder.

![img_2.png](../images/equipement.png)

# Configuration des zones

Rendez-vous sur l'onglet **Configuration des zones** pour saisir la durée pour chaque zone et le nom si besoin.

![Configuration zones](../images/configuration-zones.png)

# Configuration des zones lier au plugin Agenda

Si le plugin **Agenda**, est activé sinon on n'a pas l'onglet **Programmation des Zones**

![Agenda](../images/agenda-1.png)

Cliquer sur **plugin Agenda** pour pouvoir saisir l'agenda en lien avec la zone à arroser

Après avoir créer l'agenda voici un exemple ci-dessous :

![Agenda](../images/agenda-2.png)
