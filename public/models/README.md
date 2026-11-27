# Modèles 3D des Stades — EventFlow

Ce dossier contient les modèles 3D au format `.glb` / `.gltf` utilisés par le moteur Three.js pour la simulation du point de vue siège (*Seat POV*).

## Emplacements attendus :
1. **Complexe Sportif Mohammed V (Casablanca)** :
   `public/models/mohammed-v.glb`
2. **Complexe Sportif Prince Moulay Abdellah (Rabat)** :
   `public/models/moulay-abdellah.glb`

## Caractéristiques recommandées :
* **Format** : Binary GLTF (`.glb`) compressé avec Draco (`DRACOLoader` pré-configuré).
* **Échelle** : 1 unité = 1 mètre (dimensions de la pelouse : ~68m x 105m).
* **Origine $(0, 0, 0)$** : Centre de la pelouse au niveau du sol ($Y = 0$).
* **Orientation** : Axe Z = longueur du terrain (Nord / Sud), Axe X = largeur (Est / Ouest).

> **Note :** Si aucun fichier `.glb` n'est présent dans ce dossier, EventFlow bascule automatiquement et de manière transparente sur son **moteur procédural architectural** qui génère le stade fidèle avec pelouse, tribunes et éclairages.
