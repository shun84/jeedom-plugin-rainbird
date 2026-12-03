#!/bin/bash
# Dépendances du plugin Rain Bird : environnement Python dédié avec pyrainbird.
# Usage : install_apt.sh <fichier de progression> <version de pyrainbird>
PROGRESS_FILE=/tmp/jeedom/rainbird/dependency
PYRAINBIRD=6.0.2
BASEDIR=$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )

if [ -n "$1" ]; then
    PROGRESS_FILE=$1
fi
if [ -n "$2" ]; then
    PYRAINBIRD=$2
fi

touch "${PROGRESS_FILE}"
echo 0 > "${PROGRESS_FILE}"
echo "*************************************"
echo "*   Installation des dépendances    *"
echo "*************************************"
date

finish() {
    echo 100 > "${PROGRESS_FILE}"
    date
    rm -f "${PROGRESS_FILE}"
    exit "$1"
}

# pyrainbird 6.0.x demande Python 3.11 ou plus (Debian 12)
if ! python3 -c 'import sys; sys.exit(0 if sys.version_info >= (3, 11) else 1)'; then
    echo "ERREUR : Python 3.11 ou plus est nécessaire (Debian 12). Version trouvée : $(python3 --version 2>&1)"
    finish 1
fi
echo 10 > "${PROGRESS_FILE}"

if ! python3 -c 'import venv, ensurepip' 2>/dev/null; then
    sudo apt-get update
    echo 30 > "${PROGRESS_FILE}"
    sudo apt-get install -y python3-venv || finish 1
fi
echo 40 > "${PROGRESS_FILE}"

# Nouvel environnement à côté de l'ancien, qui n'est remplacé qu'en cas de succès
rm -rf "${BASEDIR}/venv.new"
python3 -m venv "${BASEDIR}/venv.new" || finish 1
echo 50 > "${PROGRESS_FILE}"
"${BASEDIR}/venv.new/bin/pip" install --upgrade pip || finish 1
echo 60 > "${PROGRESS_FILE}"
"${BASEDIR}/venv.new/bin/pip" install "pyrainbird==${PYRAINBIRD}" || finish 1
echo 90 > "${PROGRESS_FILE}"
"${BASEDIR}/venv.new/bin/python3" -I -c 'from pyrainbird import async_client' || finish 1

rm -rf "${BASEDIR}/venv"
mv "${BASEDIR}/venv.new" "${BASEDIR}/venv"
# Ancien emplacement (versions précédentes du plugin)
rm -rf "${BASEDIR}/pyrainbird"

echo "***************************"
echo "*   Installation terminée  *"
echo "***************************"
finish 0
