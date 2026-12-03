#!/usr/bin/env python3
"""Pont entre le plugin Jeedom Rain Bird et la bibliothèque pyrainbird.

Adresse et mot de passe : variables d'environnement RAINBIRD_HOST et
RAINBIRD_PASSWORD (jamais dans la ligne de commande). Les nombres sont lus en
décimal. Réponse sur une ligne JSON : {"ok": true, ...} ou
{"ok": false, "error": "..."}.

  info                      modèle, version, numéro de série, zones présentes
  state                     zones en cours, retard pluie, capteur, date et heure
  Les actions renvoient l'état relu après l'ordre ({"state": ...}).
  irrigate <zone> <minutes> arroser une zone (refusé pendant un retard pluie)
  stop                      arrêter l'arrosage
  raindelay <jours>         retarder l'arrosage (0 = annuler)
  testzone <minutes>        tester toutes les zones, chacune <minutes> min
  program <numéro>          lancer un programme
  advance <valeur>          passer à la zone suivante
"""

import asyncio
import json
import os
import sys

import aiohttp
from pyrainbird import async_client
from pyrainbird.exceptions import RainbirdApiException, RainbirdAuthException, RainbirdDeviceBusyException

# Commande : (fonction, [(nom, minimum, maximum), ...])
ACTIONS = {
    "irrigate": ("irrigate_zone", [("zone", 1, 32), ("minutes", 1, 240)]),
    "stop": ("stop_irrigation", []),
    "raindelay": ("set_rain_delay", [("jours", 0, 14)]),
    "testzone": ("test_zone", [("minutes par zone", 1, 99)]),
    "program": ("set_program", [("programme", 0, 9)]),
    "advance": ("advance_zone", [("valeur", 0, 32)]),
}


def number(value, name, low, high):
    """Entier décimal borné, sinon erreur explicite."""
    if not value.isdigit():
        raise ValueError(f"{name} : nombre entier attendu")
    result = int(value, 10)
    if result < low or result > high:
        raise ValueError(f"{name} : entre {low} et {high}")
    return result


async def info(client):
    model = await client.get_model_and_version()
    stations = await client.get_available_stations()
    zones = [i + 1 for i, present in enumerate(stations.stations.states) if present]
    model_info = model.model_info
    return {
        "model": model_info.name,
        "code": model_info.code,
        "version": f"{model.major}.{model.minor}",
        "serial": str(await client.get_serial_number()),
        "zones": zones,
        "programs": model_info.max_programs,
    }


async def state(client):
    states = await client.get_zone_states()
    current_date = await client.get_current_date()
    current_time = await client.get_current_time()
    return {
        "active": [i + 1 for i, on in enumerate(states.states) if on],
        "rain_delay": await client.get_rain_delay(),
        "rain_sensor": bool(await client.get_rain_sensor_state()),
        "date": current_date.isoformat(),
        "time": current_time.strftime("%H:%M:%S"),
    }


async def run(argv):
    host = os.environ.get("RAINBIRD_HOST", "")
    password = os.environ.get("RAINBIRD_PASSWORD", "")
    if host == "" or password == "":
        raise ValueError("adresse ou mot de passe manquant")
    if len(argv) == 0:
        raise ValueError("commande manquante")
    command, args = argv[0], argv[1:]
    async with aiohttp.ClientSession() as session:
        client = async_client.CreateController(session, host, password)
        if command == "info":
            return await info(client)
        if command == "state":
            return await state(client)
        if command not in ACTIONS:
            raise ValueError(f"commande inconnue : {command}")
        method, spec = ACTIONS[command]
        if len(args) != len(spec):
            raise ValueError(f"{command} : {len(spec)} paramètre(s) attendu(s)")
        values = [number(v, *s) for v, s in zip(args, spec)]
        # Pas d'arrosage manuel pendant un retard pluie
        if command in ("irrigate", "testzone"):
            delay = await client.get_rain_delay()
            if delay > 0:
                raise ValueError(f"arrosage retardé encore {delay} jour(s) : annulez le retard d'abord")
        await getattr(client, method)(*values)
        # État relu dans la foulée : un seul lancement de Python par action
        return {"state": await state(client)}


def main():
    try:
        result = asyncio.run(run(sys.argv[1:]))
        print(json.dumps(dict(ok=True, **result)))
        return 0
    except RainbirdAuthException:
        error = "mot de passe refusé par le Rain Bird"
    except RainbirdDeviceBusyException:
        error = "Rain Bird occupé (application ouverte ?), réessayer dans une minute"
    except RainbirdApiException as err:
        if "communicating" in str(err):
            error = "Rain Bird injoignable"
        else:
            error = f"refusé ou non pris en charge par ce modèle ({err})"
    except (aiohttp.ClientError, asyncio.TimeoutError, OSError):
        error = "Rain Bird injoignable"
    except ValueError as err:
        error = str(err)
    except Exception as err:  # noqa: BLE001 - toujours répondre en JSON au plugin
        error = f"erreur inattendue : {type(err).__name__}"
    print(json.dumps({"ok": False, "error": error}))
    return 1


if __name__ == "__main__":
    sys.exit(main())
