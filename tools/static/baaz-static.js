/* BAAZ static build: stands in for the Laravel server where a static host (Render) has none.
 * - /tools/pincode/{pin}, /tools/quote: answered in the browser with the same rules as the PHP services
 * - tracking: shows pre-rendered results for the demo AWBs
 * - forms: no data is sent; the visitor sees a friendly confirmation with the phone and WhatsApp
 */
(function () {
  'use strict';
  var DATA = '/static-data/';
  var cache = {};
  function json(name) { return cache[name] || (cache[name] = fetch(DATA + name).then(function (r) { return r.json(); })); }
  function rad(d) { return d * Math.PI / 180; }
  function km(a, b) { var dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng); var h = Math.pow(Math.sin(dLat / 2), 2) + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.pow(Math.sin(dLng / 2), 2); return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(h))); }
  function nf(n, d) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
  function stateFor(pin) {
    if (!/^[1-9][0-9]{5}$/.test(pin)) return null;
    var p3 = +pin.slice(0, 3), p2 = Math.floor(p3 / 10);
    if (p3 === 160) return 'Chandigarh'; if (p3 === 194) return 'Ladakh'; if (p3 === 403) return 'Goa'; if (p3 === 605) return 'Puducherry';
    if (p3 === 737) return 'Sikkim'; if (p3 === 744) return 'Andaman & Nicobar'; if ([246, 248, 249, 262, 263].indexOf(p3) > -1) return 'Uttarakhand';
    if (p3 >= 500 && p3 <= 509) return 'Telangana'; if (p3 >= 790 && p3 <= 792) return 'Arunachal Pradesh'; if (p3 >= 793 && p3 <= 794) return 'Meghalaya';
    if (p3 === 795) return 'Manipur'; if (p3 === 796) return 'Mizoram'; if (p3 >= 797 && p3 <= 798) return 'Nagaland'; if (p3 === 799) return 'Tripura';
    if (p2 === 11) return 'Delhi'; if (p2 === 12 || p2 === 13) return 'Haryana'; if (p2 >= 14 && p2 <= 16) return 'Punjab'; if (p2 === 17) return 'Himachal Pradesh';
    if (p2 === 18 || p2 === 19) return 'Jammu & Kashmir'; if (p2 >= 20 && p2 <= 28) return 'Uttar Pradesh'; if (p2 >= 30 && p2 <= 34) return 'Rajasthan';
    if (p2 >= 36 && p2 <= 39) return 'Gujarat'; if (p2 >= 40 && p2 <= 44) return 'Maharashtra'; if (p2 >= 45 && p2 <= 48) return 'Madhya Pradesh'; if (p2 === 49) return 'Chhattisgarh';
    if (p2 >= 51 && p2 <= 53) return 'Andhra Pradesh'; if (p2 >= 56 && p2 <= 59) return 'Karnataka'; if (p2 >= 60 && p2 <= 64) return 'Tamil Nadu'; if (p2 >= 67 && p2 <= 69) return 'Kerala';
    if (p2 >= 70 && p2 <= 74) return 'West Bengal'; if (p2 >= 75 && p2 <= 77) return 'Odisha'; if (p2 === 78) return 'Assam'; if (p2 >= 81 && p2 <= 83) return 'Jharkhand';
    if (p2 === 80 || p2 === 84 || p2 === 85) return 'Bihar'; return null;
  }
  function lookup(pin) {
    return Promise.all([json('pincodes.json'), json('rates.json')]).then(function (d) {
      var row = d[0][pin], R = d[1];
      if (row) return { pincode: pin, city: row[0], locality: row[1], state: row[2], region: row[3], lat: row[4], lng: row[5], serviceable: row[6], oda: row[7], cod: row[8], known: true, special: !!(R.states[row[2]] || [])[3], branch: row[9], branch_slug: row[10] };
      var st = stateFor(pin); if (!st) return null; var s = R.states[st];
      return { pincode: pin, city: st, locality: null, state: st, region: s[0], lat: s[1], lng: s[2], serviceable: true, oda: true, cod: false, known: false, special: s[3], branch: null, branch_slug: null };
    });
  }
  function quote(f) {
    return Promise.all([lookup(f.origin || ''), lookup(f.destination || ''), json('rates.json'), json('vehicles.json')]).then(function (d) {
      var from = d[0], to = d[1], R = d[2], V = d[3];
      if (!from || !to) throw new Error('Please enter valid 6-digit Indian pincodes.');
      var service = f.service || 'ptl', dist = Math.max(12, km(from, to) * R.ftl.road_factor);
      var zone = from.special || to.special ? 'E' : (from.city === to.city && from.known && to.known ? 'A' : (R.metros.indexOf(from.city) > -1 && R.metros.indexOf(to.city) > -1 ? 'C' : (from.region === to.region ? 'B' : 'D')));
      var res, lines = [];
      if (service === 'ftl') {
        var v = V.filter(function (x) { return x.code === f.vehicle_type; })[0] || V.filter(function (x) { return x.code === '32ft-mxl'; })[0] || V[0];
        var k = Math.round(dist), fr = Math.max(v.min_charge, Math.round(k * v.rate_per_km));
        lines = [{ label: 'Freight (' + v.name + ', ' + nf(k) + ' km × ₹' + nf(v.rate_per_km) + ')', amount: fr }, { label: 'Estimated tolls', amount: Math.round(k * R.ftl.toll_per_km) }];
        var days = Math.max(1, Math.ceil(k / R.ftl.km_per_day + R.ftl.loading_hours / 24));
        res = { vehicle: { code: v.code, name: v.name, capacity_tonnes: v.capacity_tonnes }, transit_days: days === 1 ? '1' : days + '–' + (days + 1), chargeable_weight: null };
      } else {
        var pieces = Math.max(1, parseInt(f.pieces || 1, 10)), actual = Math.max(0.1, parseFloat(f.weight || 0)), vol = 0, div = R.volumetric_divisor[service] || 4500;
        if (+f.length && +f.width && +f.height) vol = Math.round(f.length * f.width * f.height * pieces / div * 100) / 100;
        var min = R.minimum_weight[service] || 1, ch = Math.max(actual, vol, min);
        ch = service === 'express' ? Math.ceil(ch * 2) / 2 : Math.ceil(ch);
        var z = R.zones[zone], perKg = service === 'express' ? z[2] : z[1];
        if (service === 'cold-chain') perKg = Math.round(z[1] * R.cold_chain_multiplier * 100) / 100;
        var base = Math.round(ch * perKg);
        lines.push({ label: 'Freight (' + ch + ' kg × ₹' + nf(perKg, 2) + ')', amount: base });
        lines.push({ label: 'Docket charge', amount: R.docket_charge });
        lines.push({ label: 'Fuel surcharge (' + R.fuel_surcharge_percent + '%)', amount: Math.round(base * R.fuel_surcharge_percent / 100) });
        var dv = parseFloat(f.declared_value || 0);
        if (dv > 0) lines.push({ label: 'FOV / carrier risk (' + R.fov_percent + '%)', amount: Math.max(R.fov_minimum, Math.round(dv * R.fov_percent / 100)) });
        if (to.oda || from.oda) lines.push({ label: 'ODA charge (remote location)', amount: R.oda_charge });
        var basis = ch <= actual + 1 && vol <= actual ? 'actual' : (vol >= min ? 'volumetric' : 'minimum'), note;
        if (basis === 'volumetric') note = 'Volumetric weight: ' + pieces + ' pcs × ' + (+f.length) + '×' + (+f.width) + '×' + (+f.height) + ' cm ÷ ' + nf(div) + ' = ' + nf(vol) + ' kg. This is more than the actual ' + actual + ' kg, so freight is charged on ' + nf(ch) + ' kg (light but bulky cargo takes space in the truck or aircraft).' + (ch >= 3000 ? ' Tip: at this volume a Full Truck Load is usually cheaper. Switch to “Full truck” to compare.' : '');
        else if (basis === 'minimum') note = 'Minimum chargeable weight for this service is ' + min + ' kg.';
        else note = 'Charged on the actual weight of ' + actual + ' kg.';
        res = { weight_basis: basis, weight_note: note, actual_weight: actual, volumetric_weight: vol, chargeable_weight: ch, transit_days: service === 'express' ? z[4] : z[3] };
      }
      var sub = lines.reduce(function (a, l) { return a + l.amount; }, 0), gst = Math.round(sub * R.gst_percent / 100);
      var valid = new Date(Date.now() + 7 * 864e5).toISOString().slice(0, 10);
      return Object.assign({ lines: lines, subtotal: sub, gst: gst, total: sub + gst }, res, { service: service, origin: from, destination: to, distance_km: Math.round(dist), zone: zone, zone_label: R.zones[zone][0], valid_until: valid });
    });
  }
  function reply(body, status) { return Promise.resolve(new Response(JSON.stringify(body), { status: status || 200, headers: { 'Content-Type': 'application/json' } })); }
  var realFetch = window.fetch.bind(window);
  window.fetch = function (input, init) {
    var url = typeof input === 'string' ? input : input.url, path = url.replace(location.origin, '');
    var m = path.match(/^\/tools\/pincode\/(\d{6})/);
    if (m) return lookup(m[1]).then(function (r) { return r ? reply(r) : reply({ message: 'Invalid pincode' }, 404); });
    if (path.indexOf('/tools/quote') === 0) {
      var o = {}; if (init && init.body && init.body.forEach) init.body.forEach(function (v, k) { o[k] = v; });
      return quote(o).then(function (q) { return reply(q); }, function (e) { return reply({ message: e.message }, 422); });
    }
    return realFetch(input, init);
  };

  document.addEventListener('DOMContentLoaded', function () {
    var lang = (location.pathname.match(/^\/(hi|pa|mr|gu)(\/|$)/) || [])[1] || '';
    // ---- tracking: pre-rendered results for the demo AWBs
    var trackForm = document.querySelector('form[data-track-form], form[action$="/track"]');
    var params = new URLSearchParams(location.search);
    if (/\/track\/?$/.test(location.pathname) && params.get('numbers')) {
      var nums = params.get('numbers').toUpperCase().split(/[\s,;]+/).filter(Boolean).slice(0, 25);
      var holder = document.createElement('div'), form = document.querySelector('main form');
      if (form) form.insertAdjacentElement('afterend', holder);
      var help = document.querySelector('main .row.g-4:last-child'); if (help && help.querySelector('.tile')) help.style.display = 'none';
      nums.forEach(function (n) {
        realFetch('/track/r/' + (lang ? lang + '-' : '') + n + '.html').then(function (r) { return r.ok ? r.text() : null; }).then(function (html) {
          var box = document.createElement('div');
          box.innerHTML = html || '<div class="alert alert-warning rounded-4 d-flex gap-3"><i class="bi bi-question-circle fs-4"></i><div><strong>' + n.replace(/[<>&"]/g, '') + '</strong>: this demo site tracks sample shipments only. Try ' + '<a href="?numbers=' + (window.BAAZ_SAMPLE_AWB || '') + '">' + (window.BAAZ_SAMPLE_AWB || 'a sample AWB') + '</a>, or call 1800 210 2229.</div></div>';
          holder.appendChild(box);
          box.querySelectorAll('[data-reveal]').forEach(function (e) { e.classList.add('is-in'); });
        });
      });
    }
    // ---- forms: nothing is sent from the static demo
    document.addEventListener('submit', function (e) {
      var f = e.target;
      if ((f.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
      if (f.matches('[data-quote-form], [data-coverage]')) return; // handled in the browser by the site's own scripts
      e.preventDefault();
      var card = document.createElement('div');
      card.className = 'alert alert-success rounded-4 p-4';
      card.innerHTML = '<h3 class="h5 mb-2"><i class="bi bi-check2-circle me-2"></i>Thank you!</h3><p class="mb-2">This is the demo website, so nothing was stored. To talk to BAAZ right away:</p>' +
        '<a class="btn btn-primary me-2" href="tel:18002102229"><i class="bi bi-telephone me-1"></i>1800 210 2229</a><a class="btn btn-success" href="https://wa.me/919810000000" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>';
      f.replaceWith(card);
      card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
  });
})();
