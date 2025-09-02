<?php
$payload = get_option('syncbooking_website_data', []);

// Tabelle dal payload
$roomsTable               = $payload['rooms_table'] ?? [];
$structures_room_services = $payload['structures_room_services'] ?? [];

// ---- helper: retrive_service (service_id -> dettagli) ----
function retrive_service($service_id, $structures_room_services) {
    foreach ($structures_room_services as $srv) {
        $row = (array) $srv; // normalizza stdClass
        if (($row['service_id'] ?? '') === $service_id) {
            return [
                'title'    => $row['title'] ?? '',
                'note'     => $row['note'] ?? '',
                'id'       => $row['id'] ?? null,
                'category' => $row['service_category'] ?? '',
                'svg'      => $row['svg'] ?? '',
                'png'      => $row['png_image'] ?? '',
            ];
        }
    }
    // fallback se non trovato
    return [
        'title'    => $service_id,
        'note'     => '',
        'id'       => null,
        'category' => 'Other',
        'svg'      => '',
        'png'      => '',
    ];
}

// ---- normalizza stanze ----
$roomsArr = [];
foreach ((array)$roomsTable as $r) {
    $roomsArr[] = (array)$r;
}

// ---- decoder del campo services di una room ----
$decodeServices = function($raw) {
    if ($raw === null || $raw === '') return [];
    if (is_array($raw)) return array_values(array_filter($raw, 'is_string'));
    if (is_string($raw)) {
        $tmp = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
            // tieni solo stringhe (id)
            return array_values(array_filter($tmp, 'is_string'));
        }
        if (strpos($raw, ',') !== false) {
            return array_values(array_filter(array_map('trim', explode(',', $raw))));
        }
        // singolo id in stringa
        return [$raw];
    }
    return [];
};

// ---- intersezione servizi comuni a tutte le stanze ----
$commonServices = null;
$servicesByRoom = []; // mantengo anche la lista per stanza (ids)
foreach ($roomsArr as $idx => $room) {
    $roomServices = $decodeServices($room['services'] ?? null);
    $servicesByRoom[$idx] = $roomServices;
    if ($commonServices === null) {
        $commonServices = $roomServices;
    } else {
        $commonServices = array_values(array_intersect($commonServices, $roomServices));
    }
}
$commonServices = $commonServices ?: [];

// ---- raggruppa COMUNI per categoria ----
$byCategory = [];
if (!empty($commonServices)) {
    foreach ($commonServices as $service_id) {
        $info = retrive_service($service_id, $structures_room_services);
        $cat  = $info['category'] ?: 'Other';
        if (!isset($byCategory[$cat])) $byCategory[$cat] = [];
        $byCategory[$cat][] = [
            'service_id' => $service_id,
            'title'      => $info['title'],
            'note'       => $info['note'],
            'svg'        => $info['svg'],
            'png'        => $info['png'],
        ];
    }

    // ordina alfabeticamente categorie e servizi
    ksort($byCategory, SORT_NATURAL | SORT_FLAG_CASE);
    foreach ($byCategory as $cat => &$items) {
        usort($items, fn($a, $b) => strcasecmp($a['title'], $b['title']));
    }
    unset($items);
}

// ---- calcola e raggruppa per categoria gli UNICI per stanza ----
// Struttura finale:
// $byRoomUnique = [
//   '<room_key>' => [
//       '<Categoria>' => [ [service_id, title, note, svg, png], ... ],
//       ...
//   ],
//   ...
// ];
$byRoomUnique = [];

foreach ($roomsArr as $idx => $room) {
    // chiave stanza robusta: usa 'room' se presente, altrimenti 'id', fallback "room_<index>"
    $roomKey = (string)($room['room'] ?? ($room['id'] ?? ('room_' . ($idx + 1))));
    $roomServices = $servicesByRoom[$idx] ?? [];
    // differenza: servizi presenti nella stanza ma NON nei comuni
    $uniqueIds = array_values(array_diff($roomServices, $commonServices));

    if (empty($uniqueIds)) {
        $byRoomUnique[$roomKey] = []; // stanza senza unici
        continue;
    }

    // Raggruppamento e arricchimento dati
    $grouped = [];
    foreach ($uniqueIds as $service_id) {
        $info = retrive_service($service_id, $structures_room_services);
        $cat  = $info['category'] ?: 'Other';
        if (!isset($grouped[$cat])) $grouped[$cat] = [];
        $grouped[$cat][] = [
            'service_id' => $service_id,
            'title'      => $info['title'],
            'note'       => $info['note'],
            'svg'        => $info['svg'],
            'png'        => $info['png'],
        ];
    }

    // ordina categorie e titoli
    ksort($grouped, SORT_NATURAL | SORT_FLAG_CASE);
    foreach ($grouped as $cat => &$items) {
        usort($items, fn($a, $b) => strcasecmp($a['title'], $b['title']));
    }
    unset($items);

    $byRoomUnique[$roomKey] = $grouped;
}

// --- array dettagliato dei servizi UNICI per stanza (non raggruppato) ---
// --- TUTTI i servizi della singola stanza (non raggruppato, senza filtri) ---
$servicesByRoomFlat = []; // es: ['1_1' => [ [service_id,title,note,category,svg,png], ... ], ...]

foreach ($roomsArr as $idx => $room) {
    // chiave stanza robusta
    $roomKey = (string)($room['room_id'] ?? $room['room'] ?? $room['id'] ?? ('room_' . ($idx + 1)));

    // prendi TUTTI gli ID dalla stanza corrente
    $allIds = $servicesByRoom[$idx] ?? [];
    // se non hai popolato $servicesByRoom, usa direttamente il decoder:
    if (empty($allIds)) {
        $allIds = $decodeServices($room['services'] ?? null);
    }

    $flat = [];
    foreach ($allIds as $service_id) {
        $info = retrive_service($service_id, $structures_room_services);
        $flat[] = [
            'service_id' => $service_id,
            'title'      => $info['title'],
            'note'       => $info['note'],
            'category'   => $info['category'] ?: 'Other',
            'svg'        => $info['svg'],
            'png'        => $info['png'],
        ];
    }

    // ordina alfabeticamente per titolo (opzionale)
    usort($flat, fn($a,$b) => strcasecmp($a['title'], $b['title']));

    $servicesByRoomFlat[$roomKey] = $flat;
}
?>

<?php if (!empty($byCategory)) : ?>
  <div id="syncbooking-pop-up1" style="display:none;opacity:0" class="syncbooking_pop_up">
    <div class="w-layout-blockcontainer container pop-up-container w-container">
      <div class="pop-up-inner">
        <div class="content-wrap-pop">
          <div class="sticky-block">
            <h2 id="title_room_services" class="h3-20px align-center">Accommodation&#x27;s amenities<br></h2>
            <div data-w-id="a926a0e0-8974-7468-6b87-268ea49c9686" class="close w-embed"><svg viewbox="0 0 24 24" class="dp1py8nq"><svg viewbox="0 0 24 24" fill="currentColor" stroke="currentColor" class="r5j30rpn">
                  <path d="M.75 23.249l22.5-22.5m0 22.5L.75.749" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" class="srggtnjo"></path>
                </svg></svg></div>
          </div>
          <div id="text_room_services" class="_16px-text">Below you will find the amenities available in the accommodation that you have chosen. All amenities are divided by category. If you have any questions, please do not hesitate to contact us.</div>
          <div id="services_single_room_id" class="pop-up-content-block">
            <h3 class="title_amenities">Primo soccorso e sicurezza<br></h3>
            <div class="pop-row">
              <div class="_16px-text">Rilevatore d&#x27;incendio</div>
            </div>
            <div class="pop-row">
              <div class="_16px-text">Defibrillatore</div>
              <div class="text-14px-grey-v2">Disponibile alla reception</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script>
(function(){
  "use strict";

  const UNIQUE_SERVICES_BY_ROOM_FLAT = <?php
    echo wp_json_encode($servicesByRoomFlat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  ?> || {};

  function clearNode(node){ while(node && node.firstChild) node.removeChild(node.firstChild); }
  function el(tag, cls, text){ const n=document.createElement(tag); if(cls) n.className=cls; if(text!=null) n.textContent=text; return n; }

  function groupByCategoryFlat(flat){
    const byCat = {};
    for (const srv of flat) {
      const cat = (srv.category && String(srv.category).trim()) || 'Other';
      (byCat[cat] ||= []).push(srv);
    }
    const cats = Object.keys(byCat).sort((a,b)=> a.localeCompare(b, undefined, {sensitivity:'base', numeric:true}));
    for (const c of cats) {
      byCat[c].sort((a,b)=> (a.title || '').localeCompare((b.title || ''), undefined, {sensitivity:'base'}));
    }
    return {cats, byCat};
  }

  window.lancia_pop = function(roomId){
    const popup   = document.getElementById('syncbooking-pop-up1');
    if (!popup) return;

    const titleEl = document.getElementById('title_room_services');
    const textEl  = document.getElementById('text_room_services');
    const holder  = document.getElementById('services_single_room_id');
    if (!holder) return;

    clearNode(holder);

    const flat = UNIQUE_SERVICES_BY_ROOM_FLAT[String(roomId)] || [];

    if (titleEl) titleEl.innerHTML = `Accommodation&#x27;s amenities<br>`;
    if (textEl) {
      textEl.textContent = 'Below you will find the amenities available in the accommodation that you have chosen. '
        + 'All amenities are divided by category. If you have any questions, please do not hesitate to contact us.';
    }

    if (!flat.length) {
      holder.appendChild(el('div','_16px-text','No unique amenities for this accommodation.'));
      return;
    }

    const {cats, byCat} = groupByCategoryFlat(flat);

    for (const cat of cats) {
      const h3 = el('h3','title_amenities', cat);
      holder.appendChild(h3);

      for (const srv of byCat[cat]) {
        const row = el('div','pop-row');
        row.appendChild(el('div','_16px-text', srv.title || srv.service_id || ''));
        if (srv.note) row.appendChild(el('div','text-14px-grey-v2', srv.note));
        holder.appendChild(row);
      }
    }
  };

  // ===== Fallback di avvio: usa la prima chiave disponibile =====
  const _keys = Object.keys(UNIQUE_SERVICES_BY_ROOM_FLAT);
  if (_keys.length) {
    // console.log('Room keys available:', _keys); // utile per debug
    lancia_pop(_keys[0]);
  }
})();
</script>

<?php
$payload = get_option('syncbooking_website_data', []);

function build_extra_services(array $payload): array {
    $raw = $payload['services'] ?? [];

    if (is_string($raw)) {
        $tmp = json_decode($raw, true);
        $raw = (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) ? $tmp : [];
    }
    if (!is_array($raw)) $raw = [];

    $out = [];
    foreach ($raw as $sid => $row) {
        $r = (array)$row;
        $title = trim((string)($r['title'] ?? ''));
        if ($title === '') continue;

        $out[] = [
            'id'            => (string)$sid,
            'title'         => $title,
            'text'          => trim((string)($r['text'] ?? '')),
            'url_img'       => trim((string)($r['url_img'] ?? '')),
            'link_services' => trim((string)($r['link_services'] ?? '')),
        ];
    }
    usort($out, fn($a,$b) => strcasecmp($a['title'], $b['title']));
    return $out;
}

// Array pronto
$extra_services = build_extra_services($payload);
?>

<script>
  // Array passato da PHP a JS
  const extraServices = <?php echo json_encode($extra_services, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?> || [];

  // Mappa veloce id -> servizio
  const extraById = (() => {
    const map = {};
    if (Array.isArray(extraServices)) {
      for (const s of extraServices) {
        if (s && (s.id !== undefined && s.id !== null)) {
          map[String(s.id)] = s;
        }
      }
    }
    return map;
  })();

  /**
   * Popola il popup con i dati di un servizio extra.
   * Accetta un ID reale (es. 3) oppure, in fallback, un indice 1-based.
   * @param {number|string} idOrIndex
   */
  function build_extra(idOrIndex) {
    if (!Array.isArray(extraServices) || extraServices.length === 0) return;

    // 1) prova per ID reale
    const key = String(idOrIndex);
    let srv = extraById[key];

    // 2) fallback: se non trovato, usa indice 1-based
    if (!srv) {
      const idx = Math.max(0, Number(idOrIndex) - 1);
      if (Number.isFinite(idx) && idx >= 0 && idx < extraServices.length) {
        srv = extraServices[idx];
      }
    }
    if (!srv) return;

    const root = document.getElementById("syncbooking-pop-up-services");
    if (!root) return;

    const titleEl = root.querySelector("#title_tab");
    const descEl  = root.querySelector("#description_tab");
    const imgEl   = root.querySelector("#image_service_id");

    if (titleEl) titleEl.textContent = srv.title || "";
    if (descEl)  descEl.textContent  = srv.text  || "";

    if (imgEl) {
      const url = srv.url_img || "";
      if (url) {
        imgEl.src = url;
        imgEl.srcset = url;
        imgEl.alt = srv.title || "Service image";
        imgEl.loading = "lazy";
        imgEl.decoding = "async";
        imgEl.style.display = "";
      } else {
        imgEl.removeAttribute("src");
        imgEl.removeAttribute("srcset");
        imgEl.alt = "";
        imgEl.style.display = "none";
      }
    }
  }
</script>