/* =========================================================================
 * SyncBooking · Booking Bar behaviour (theme01 design)
 * - Range calendar (opens upward) with start/end selection
 * - Keeps the historic submit contract: GET to the booking page URL with
 *   syncbooking_arrive (d/m/y), syncbooking_nights, syncbooking_houses,
 *   syncbooking_guests, syncbooking_kids  (+ syncbooking_depart as extra)
 * - Houses/Guests selects are sized from the structure data (localized)
 * ========================================================================= */
document.addEventListener("DOMContentLoaded", function () {
  var form   = document.getElementById("syncbooking_bar_form");
  if (!form) return;

  var dBtn    = document.getElementById("sbDatesBtn"),
      dPop    = document.getElementById("sbDatesPop"),
      dDone   = document.getElementById("sbDatesDone"),
      dText   = document.getElementById("sbDatesText"),
      iArrive = document.getElementById("sbArrive"),
      iDepart = document.getElementById("sbDepart"),
      iNights = document.getElementById("sbNights"),
      calGrids   = document.getElementById("sbCalGrids"),
      calMonths  = document.getElementById("sbCalMonths"),
      calSummary = document.getElementById("sbCalSummary"),
      calPrev = document.getElementById("sbCalPrev"),
      calNext = document.getElementById("sbCalNext");

  var MON = ["January","February","March","April","May","June","July","August","September","October","November","December"];
  var DOW = ["Mo","Tu","We","Th","Fr","Sa","Su"];
  var DAY = 864e5;

  var today = new Date(); today.setHours(0,0,0,0);
  var tomorrow = new Date(today.getTime() + DAY);
  var startD = new Date(tomorrow.getTime());
  var endD   = new Date(tomorrow.getTime() + DAY);
  var view   = new Date(startD.getFullYear(), startD.getMonth(), 1);

  // ----- full / sold-out days (loaded per month from the availability proxy) -----
  var fullSet    = {};   // "YYYY-MM-DD" -> true
  var monthState = {};   // "Y-M" -> 'loading' | 'done' | 'error'

  // Tolerant parser: accepts several plausible response shapes and returns the
  // ISO dates (YYYY-MM-DD) that are FULL/unavailable. Only marks on a strong
  // negative signal, so an unexpected shape never falsely blocks days.
  function parseFullDays(data, year, month){
    var out = [], mm = ("0"+(month+1)).slice(-2);
    if(!data || typeof data!=="object") return out;
    function pushDay(n){ n=parseInt(n,10); if(n>=1&&n<=31) out.push(year+"-"+mm+"-"+("0"+n).slice(-2)); }
    function pushIso(s){ if(/^\d{4}-\d{2}-\d{2}/.test(s)) out.push(s.slice(0,10)); }
    function addKey(k){ if(/^\d{4}-\d{2}-\d{2}/.test(k)) pushIso(k); else if(/^\d{1,2}$/.test(k)) pushDay(k); }
    function isFull(v){
      if(v===false || v===0) return true;
      if(typeof v==="string"){ var s=v.toLowerCase(); return s==="full"||s==="no_availability"||s==="unavailable"||s==="sold_out"||s==="soldout"||s==="closed"||s==="booked"; }
      if(v && typeof v==="object"){
        if(v.available===false || v.full===true || v.closed===true || v.sold_out===true || v.booked===true) return true;
        if(typeof v.available_rooms!=="undefined" && Number(v.available_rooms)<=0) return true;
        if(typeof v.available_room_count!=="undefined" && Number(v.available_room_count)<=0) return true;
        if(typeof v.rooms_available!=="undefined" && Number(v.rooms_available)<=0) return true;
        if(typeof v.status==="string"){ var st=v.status.toLowerCase(); if(st==="full"||st==="no_availability"||st==="unavailable"||st==="sold_out"||st==="closed"||st==="booked") return true; }
      }
      return false;
    }
    // (a) explicit lists of full/unavailable days
    [data.full_days,data.fullDays,data.unavailable,data.unavailable_days,data.booked,data.closed_days,data.full].forEach(function(L){
      if(!Array.isArray(L)) return;
      L.forEach(function(x){
        if(typeof x==="number") pushDay(x);
        else if(typeof x==="string"){ if(/^\d{4}-\d{2}-\d{2}/.test(x)) pushIso(x); else if(/^\d{1,2}$/.test(x)) pushDay(x); }
        else if(x && typeof x==="object"){ var d=x.date||x.day; if(typeof d==="string"&&/^\d{4}-\d{2}-\d{2}/.test(d)) pushIso(d); else if(typeof d!=="undefined") pushDay(d); }
      });
    });
    // (b) maps/arrays of day -> status
    [data.days,data.calendar,data.availability,data.dates].forEach(function(M){
      if(M && typeof M==="object" && !Array.isArray(M)){
        Object.keys(M).forEach(function(k){ if(isFull(M[k])) addKey(k); });
      } else if(Array.isArray(M)){
        M.forEach(function(it){
          if(it && typeof it==="object"){
            var d=it.date||it.day;
            if(isFull(it) || isFull(it.available)){
              if(typeof d==="string"&&/^\d{4}-\d{2}-\d{2}/.test(d)) pushIso(d);
              else if(typeof d!=="undefined") pushDay(d);
            }
          }
        });
      }
    });
    return out;
  }

  // Fetch (once) the full days of the month containing `base`, then re-render.
  function ensureMonth(base){
    if(typeof syncbooking_avail_url==="undefined") return;
    var y=base.getFullYear(), m=base.getMonth(), key=y+"-"+m;
    if(monthState[key]) return;
    monthState[key]="loading";
    var url=syncbooking_avail_url+(syncbooking_avail_url.indexOf("?")>=0?"&":"?")+"year="+y+"&month="+(m+1);
    fetch(url,{credentials:"same-origin"})
      .then(function(r){ return r.ok ? r.json() : null; })
      .then(function(data){
        monthState[key]="done";
        var changed=false;
        parseFullDays(data,y,m).forEach(function(iso){ if(!fullSet[iso]){ fullSet[iso]=true; changed=true; } });
        if(changed) render();
      })
      .catch(function(){ monthState[key]="error"; });
  }

  function iso(d){ return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2); }
  function fmt(d){ return ("0"+d.getDate()).slice(-2)+"/"+("0"+(d.getMonth()+1)).slice(-2)+"/"+String(d.getFullYear()).slice(2); }
  function same(a,b){ return a && b && a.getTime()===b.getTime(); }
  function nightsBetween(a,b){ return Math.max(1, Math.round((b - a) / DAY)); }
  function months(){ return window.matchMedia("(max-width:900px)").matches ? 1 : 2; }

  function buildMonth(base){
    var y=base.getFullYear(), m=base.getMonth(), first=new Date(y,m,1),
        lead=(first.getDay()+6)%7, days=new Date(y,m+1,0).getDate(), html='<div class="sb-cal-grid">';
    for(var i=0;i<7;i++) html+='<div class="sb-cal-dow">'+DOW[i]+'</div>';
    for(var e=0;e<lead;e++) html+='<button type="button" class="sb-cal-day is-empty" disabled></button>';
    for(var d=1;d<=days;d++){
      var cur=new Date(y,m,d), isoCur=iso(cur), cls="sb-cal-day",
          full=!!fullSet[isoCur], dis=(cur<today)||full;
      if(full) cls+=" is-full";
      if(startD&&endD&&cur>startD&&cur<endD) cls+=" in-range";
      if(same(cur,startD)) cls+=" range-start";
      if(same(cur,endD)) cls+=" range-end";
      html+='<button type="button" class="'+cls+'"'+(dis?" disabled":"")+' data-d="'+isoCur+'">'+d+"</button>";
    }
    return html+"</div>";
  }

  function render(){
    var n=months(), gh="", mh="";
    for(var i=0;i<n;i++){
      var b=new Date(view.getFullYear(), view.getMonth()+i, 1);
      ensureMonth(b);
      gh+=buildMonth(b); mh+="<span>"+MON[b.getMonth()]+" "+b.getFullYear()+"</span>";
    }
    calGrids.innerHTML=gh; calMonths.innerHTML=mh;
    if(startD&&endD){
      calSummary.textContent = fmt(startD)+" → "+fmt(endD)+"  ("+nightsBetween(startD,endD)+" nights)";
    } else {
      calSummary.textContent = startD ? "Select check-out" : "Select your dates";
    }
  }

  function pick(d){
    if(!startD || (startD && endD)){ startD=d; endD=null; }
    else if(same(d,startD)){ endD=new Date(d.getTime()+DAY); }
    else if(d<startD){ startD=d; endD=null; }
    else { endD=d; }
    render();
  }

  // Write current range into the hidden fields + display (called on init, Apply and submit)
  function commit(){
    if(!startD) startD = new Date(tomorrow.getTime());
    if(!endD || endD<=startD) endD = new Date(startD.getTime()+DAY);
    dText.innerHTML = fmt(startD)+" → "+fmt(endD);
    iArrive.value = fmt(startD);
    iDepart.value = fmt(endD);
    iNights.value = nightsBetween(startD, endD);
  }

  function apply(){ commit(); dPop.hidden=true; }

  // --- calendar events ---
  calGrids.addEventListener("click", function(e){
    var b=e.target.closest(".sb-cal-day[data-d]"); if(!b||b.disabled) return;
    var p=b.getAttribute("data-d").split("-"); pick(new Date(+p[0],+p[1]-1,+p[2]));
  });
  calPrev.addEventListener("click", function(){ view=new Date(view.getFullYear(),view.getMonth()-1,1); render(); });
  calNext.addEventListener("click", function(){ view=new Date(view.getFullYear(),view.getMonth()+1,1); render(); });
  dBtn.addEventListener("click", function(e){
    e.stopPropagation();
    var wasHidden=dPop.hidden; dPop.hidden=!wasHidden;
    if(wasHidden){ view=new Date((startD||tomorrow).getFullYear(),(startD||tomorrow).getMonth(),1); render(); }
  });
  dPop.addEventListener("click", function(e){ e.stopPropagation(); });
  dDone.addEventListener("click", apply);
  document.addEventListener("click", function(){ dPop.hidden=true; });

  // --- populate Houses / Guests from structure data ---
  function fill(select, max, keepZero){
    if(!select || !max || max < 1) return;
    select.innerHTML="";
    for(var i=(keepZero?0:1); i<=max; i++) select.appendChild(new Option(i, i));
  }
  if (typeof syncbooking_totalGuests !== "undefined") fill(document.getElementById("syncbooking_guests"), parseInt(syncbooking_totalGuests,10), false);
  if (typeof syncbooking_totalRooms  !== "undefined") fill(document.getElementById("syncbooking_houses"), parseInt(syncbooking_totalRooms,10), false);

  // --- submit: resolve the booking page URL, then GET-submit the form there ---
  var submitting=false;
  form.addEventListener("submit", function(e){
    e.preventDefault();
    if(submitting) return;
    commit(); // make sure arrive/depart/nights are set even if "Apply" was never clicked
    submitting=true;

    var go=function(url){ form.action=url; form.method="get"; form.submit(); };

    if (typeof syncbooking_ajax_url === "undefined") { go("https://syncbooking.com"); return; }
    fetch(syncbooking_ajax_url)
      .then(function(res){ return res.json(); })
      .then(function(data){ go((data && data.url) ? data.url : "https://syncbooking.com"); })
      .catch(function(){ go("https://syncbooking.com"); });
  });

  // --- seed full days preloaded server-side (visible months mark instantly, no ajax needed) ---
  if (typeof syncbooking_full_days !== "undefined" && syncbooking_full_days && syncbooking_full_days.length){
    for (var fi=0; fi<syncbooking_full_days.length; fi++){
      var fv=String(syncbooking_full_days[fi]);
      if (/^\d{4}-\d{2}-\d{2}/.test(fv)) fullSet[fv.slice(0,10)]=true;
    }
  }

  // --- initial state ---
  commit();
  render();
});
