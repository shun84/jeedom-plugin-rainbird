/* Widget Rain Bird : zones (nom, durée, en cours, lancer / arrêter), retard pluie, capteur, test des zones */
if (typeof window.rainbirdWidget !== 'object') {
  window.rainbirdWidget = (function () {
    var WATER = '#2E86DE'
    var IDLE = '#7F8C8D'
    var RED = '#E74C3C'
    var ORANGE = '#E67E22'
    var CONFIRM = 5000
    var DEBOUNCE = 1500
    var STYLE = [
      // Version mobile : le thème jQuery Mobile ne doit pas restyler les boutons
      '.rbw button{text-transform:none;text-shadow:none;box-shadow:none;margin:0;min-height:0;font-family:inherit;letter-spacing:normal;box-sizing:border-box}',
      '.rbw{width:100%;padding:4px 8px 8px;box-sizing:border-box;text-align:left}',
      '.rbw-top{display:flex;align-items:center;gap:10px}',
      '.rbw-icon{flex:none;width:46px;height:46px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.35em}',
      '.rbw-info{flex:1;min-width:0}',
      '.rbw-state{font-size:.95em;overflow-wrap:anywhere}',
      '.rbw-badge{display:inline-block;font-size:.72em;padding:1px 7px;border-radius:10px;margin:2px 4px 0 0;background:rgba(128,128,128,.22)}',
      '.rbw-zones{margin-top:8px}',
      '.rbw-zone{display:flex;align-items:center;gap:8px;padding:4px 0;border-top:1px solid rgba(128,128,128,.18)}',
      '.rbw-dot{flex:none;width:9px;height:9px;border-radius:50%;background:rgba(128,128,128,.45)}',
      '.rbw-zone.rbw-active .rbw-dot{background:' + WATER + ';box-shadow:0 0 0 3px rgba(46,134,222,.25)}',
      '.rbw-zone.rbw-active .rbw-name{color:' + WATER + ';font-weight:600}',
      '.rbw-name{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.88em}',
      '.rbw-min{flex:none;font-size:.75em;opacity:.75}',
      '.rbw button{border:0;border-radius:8px;cursor:pointer;color:inherit;background:rgba(128,128,128,.18);font-size:.85em}',
      '.rbw button:hover{background:rgba(128,128,128,.32)}',
      '.rbw button[disabled]{opacity:.4;cursor:default}',
      '.rbw .rbw-round{flex:none;width:30px;height:30px;border-radius:50%;font-size:.85em}',
      '.rbw .rbw-stopzone{background:' + RED + ';color:#fff}',
      '.rbw-delay{display:flex;align-items:center;justify-content:space-between;margin-top:10px}',
      '.rbw-label{font-size:.78em;opacity:.85}',
      '.rbw-delay-row{display:flex;align-items:center;gap:6px}',
      '.rbw-delay-value{min-width:58px;text-align:center}',
      '.rbw-row{display:flex;gap:6px;margin-top:10px}',
      '.rbw-row button{flex:1;padding:7px 4px}',
      '.rbw .rbw-confirm{background:' + RED + ';color:#fff}',
      '.rbw-msg{margin-top:6px;min-height:1.1em;font-size:.78em;overflow-wrap:anywhere}',
      '.rbw-msg.rbw-err{color:' + RED + '}',
      '.rbw-alert{display:inline-block;margin-bottom:6px;font-size:.78em;padding:1px 7px;border-radius:10px;background:' + RED + ';color:#fff}',
      '.rbw-off{opacity:.5}',
      '.rbw-clock{margin-top:4px;font-size:.7em;opacity:.6;text-align:right}'
    ].join('')
    var widgets = {}
    var index = {}

    function css() {
      if (document.getElementById('rainbirdWidgetStyle')) return
      var style = document.createElement('style')
      style.id = 'rainbirdWidgetStyle'
      style.textContent = STYLE
      document.head.appendChild(style)
    }

    function esc(value) {
      var node = document.createElement('span')
      node.textContent = value === null || value === undefined ? '' : String(value)
      return node.innerHTML
    }

    function num(w, key) {
      var cmd = w.data.info[key]
      var n = cmd ? parseFloat(cmd.value) : NaN
      return isNaN(n) ? null : n
    }

    function text(w, key) {
      var cmd = w.data.info[key]
      return cmd && cmd.value !== null && cmd.value !== undefined ? String(cmd.value) : ''
    }

    /* Une seule bulle : « label · historique » (pas de bulle imbriquée) */
    function hist(w, key, html, label) {
      var cmd = w.data.info[key]
      if (!cmd || !cmd.history) return label ? '<span title="' + esc(label) + '">' + html + '</span>' : html
      return '<span class="history cursor' + (w.data.mobile ? ' cmd' : '') + '" data-type="info" data-cmd_id="' + cmd.id + '" title="' + esc(label ? label + ' · historique' : 'Historique') + '">' + html + '</span>'
    }

    function can(w, action) {
      return !!(w.data.actions && w.data.actions[action])
    }

    function zoneName(w, i) {
      var name = text(w, 'namezone' + i)
      return name !== '' ? name : 'Zone ' + i
    }

    function render(w) {
      var offline = num(w, 'online') === 0
      var busy = !!w.pending || offline
      var active = []
      for (var i = 1; i <= w.data.nbzone; i++) {
        if (num(w, 'getzonelancer' + i) === 1) active.push(i)
      }
      var delay = w.delay !== null ? w.delay : (num(w, 'getraindelay') || 0)
      var storedDelay = num(w, 'getraindelay') || 0
      var html = ''
      if (offline) html += '<span class="rbw-alert"><i class="fas fa-unlink"></i> Injoignable, dernières valeurs connues</span>'
      html += '<div' + (offline ? ' class="rbw-off"' : '') + '>'
      html += '<div class="rbw-top"><div class="rbw-icon" style="background:' + (active.length ? WATER : IDLE) + '"><i class="fas fa-tint"></i></div><div class="rbw-info">'
      html += '<div class="rbw-state">' + (active.length ? 'Arrosage : ' + esc(active.map(function (z) { return zoneName(w, z) }).join(', ')) : 'Au repos') + '</div><div>'
      if (storedDelay > 0) html += '<span class="rbw-badge" style="background:' + ORANGE + ';color:#fff"><i class="fas fa-pause"></i> Retard ' + storedDelay + ' j</span>'
      if (num(w, 'getrainsensorstate') === 1) html += '<span class="rbw-badge" style="background:' + WATER + ';color:#fff">' + hist(w, 'getrainsensorstate', '<i class="fas fa-cloud-rain"></i> Pluie détectée') + '</span>'
      html += '</div></div></div>'
      // Zones
      html += '<div class="rbw-zones">'
      for (var z = 1; z <= w.data.nbzone; z++) {
        // Zone masquée dans l'onglet Commandes : absente de la liste (l'état « Arrosage : … » la signale toujours)
        if (w.data.hidden && w.data.hidden.indexOf(z) !== -1) continue
        var on = active.indexOf(z) >= 0
        var minutes = num(w, 'timezone' + z) || 0
        html += '<div class="rbw-zone' + (on ? ' rbw-active' : '') + '"><span class="rbw-dot"></span><span class="rbw-name">' + hist(w, 'getzonelancer' + z, esc(zoneName(w, z)), zoneName(w, z)) + '</span>'
        html += '<span class="rbw-min">' + (minutes > 0 ? minutes + ' min' : 'durée ?') + '</span>'
        if (on && can(w, 'zonestop' + z)) {
          html += '<button data-role="none" type="button" class="rbw-round rbw-stopzone" data-rbw="stop" data-zone="' + z + '" title="Arrêter"' + (busy ? ' disabled' : '') + '><i class="fas fa-stop"></i></button>'
        } else if (!on && can(w, 'zonelancer' + z)) {
          var why = minutes < 1 ? 'Durée non réglée (Configuration des zones)' : (storedDelay > 0 ? 'Retard pluie en cours' : 'Arroser ' + minutes + ' min')
          html += '<button data-role="none" type="button" class="rbw-round" data-rbw="start" data-zone="' + z + '" title="' + esc(why) + '"' + (busy || minutes < 1 || storedDelay > 0 ? ' disabled' : '') + '><i class="fas fa-play"></i></button>'
        }
        html += '</div>'
      }
      html += '</div>'
      // Retard pluie
      html += '<div class="rbw-delay"><span class="rbw-label">Retard pluie</span><div class="rbw-delay-row">'
      if (can(w, 'setraindelay')) html += '<button data-role="none" type="button" class="rbw-round" data-rbw="less"' + (busy || delay <= 0 ? ' disabled' : '') + '>−</button>'
      html += '<span class="rbw-delay-value"' + (w.delay !== null ? ' style="color:' + WATER + '"' : '') + '>' + (delay > 0 ? delay + ' jour' + (delay > 1 ? 's' : '') : 'aucun') + '</span>'
      if (can(w, 'setraindelay')) html += '<button data-role="none" type="button" class="rbw-round" data-rbw="more"' + (busy || delay >= 14 ? ' disabled' : '') + '>+</button>'
      html += '</div></div>'
      // Test et arrêt général
      if (can(w, 'zonetest') || (active.length && can(w, 'stopirrigation'))) {
        html += '<div class="rbw-row">'
        if (can(w, 'zonetest')) {
          var test = num(w, 'dureezonetest') || 0
          html += '<button data-role="none" type="button" data-rbw="test" class="' + (w.confirm ? 'rbw-confirm' : '') + '"' + (busy || storedDelay > 0 || test < 1 ? ' disabled' : '') + '><i class="fas fa-vial"></i> ' + (w.confirm ? 'Confirmer le test' : 'Tester (' + test + ' min par zone)') + '</button>'
        }
        if (active.length && can(w, 'stopirrigation')) html += '<button data-role="none" type="button" data-rbw="stopall"' + (busy ? ' disabled' : '') + '><i class="fas fa-stop"></i> Tout arrêter</button>'
        html += '</div>'
      }
      html += '<div class="rbw-msg' + (w.error ? ' rbw-err' : '') + '">' + esc(w.message) + '</div>'
      if (text(w, 'daterainbird') !== '') html += '<div class="rbw-clock">Boîtier : ' + esc(text(w, 'daterainbird')) + ' ' + esc(text(w, 'timerainbird')) + '</div>'
      html += '</div>'
      w.root.innerHTML = html
    }

    function send(w, action, options, label) {
      w.pending = action
      w.message = 'Envoi…'
      w.error = false
      render(w)
      var params = {
        id: w.data.actions[action],
        notify: false,
        error: function (error) {
          w.pending = null
          w.delay = null
          w.message = error && error.message ? String(error.message) : 'Ordre en échec'
          w.error = true
          render(w)
        },
        success: function () {
          w.pending = null
          w.delay = null
          w.message = label + ' : fait'
          render(w)
        }
      }
      if (options) params.value = options
      jeedom.cmd.execute(params)
    }

    function onClick(w, el) {
      var what = el.getAttribute('data-rbw')
      var zone = parseInt(el.getAttribute('data-zone'), 10)
      if (w.pending) return
      if (what == 'start') return send(w, 'zonelancer' + zone, null, 'Arrosage ' + zoneName(w, zone))
      if (what == 'stop' ) return send(w, 'zonestop' + zone, null, 'Arrêt ' + zoneName(w, zone))
      if (what == 'stopall') return send(w, 'stopirrigation', null, 'Arrêt de l\'arrosage')
      if (what == 'less' || what == 'more') {
        var base = w.delay !== null ? w.delay : (num(w, 'getraindelay') || 0)
        // Plusieurs appuis rapides : un seul ordre, avec la valeur finale
        w.delay = Math.max(0, Math.min(14, base + (what == 'more' ? 1 : -1)))
        w.message = 'Retard ' + w.delay + ' jour(s) dans un instant…'
        w.error = false
        clearTimeout(w.debounce)
        w.debounce = setTimeout(function () {
          send(w, 'setraindelay', { slider: w.delay }, w.delay > 0 ? 'Retard ' + w.delay + ' jour(s)' : 'Retard annulé')
        }, DEBOUNCE)
        return render(w)
      }
      if (what == 'test') {
        // Toutes les zones l'une après l'autre : double appui
        if (!w.confirm) {
          w.confirm = true
          clearTimeout(w.confirmTimer)
          w.confirmTimer = setTimeout(function () {
            w.confirm = false
            render(w)
          }, CONFIRM)
          return render(w)
        }
        w.confirm = false
        clearTimeout(w.confirmTimer)
        return send(w, 'zonetest', null, 'Test des zones')
      }
    }

    function onUpdate(_options) {
      (index[_options.cmd_id] || []).forEach(function (ref) {
        var w = widgets[ref[0]]
        if (!w || !document.body.contains(w.root)) {
          delete widgets[ref[0]]
          return
        }
        w.data.info[ref[1]].value = _options.value
        clearTimeout(w.timer)
        w.timer = setTimeout(function () { render(w) }, 50)
      })
    }

    function init(_id, _data) {
      css()
      var root = document.getElementById(_id)
      if (!root) return
      var w = { id: _id, root: root, data: _data, timer: null, delay: null, debounce: null, pending: null, confirm: false, confirmTimer: null, message: '', error: false }
      widgets[_id] = w
      root.addEventListener('click', function (event) {
        var el = event.target.closest('button[data-rbw]')
        if (!el || el.disabled) return
        event.stopPropagation()
        onClick(w, el)
      })
      Object.keys(_data.info).forEach(function (key) {
        var cmdId = _data.info[key].id
        index[cmdId] = (index[cmdId] || []).filter(function (ref) { return widgets[ref[0]] })
        index[cmdId].push([_id, key])
        if (window.jeedom && jeedom.cmd && jeedom.cmd.addUpdateFunction) jeedom.cmd.addUpdateFunction(cmdId, onUpdate)
      })
      render(w)
    }

    return { init: init }
  })()
}
