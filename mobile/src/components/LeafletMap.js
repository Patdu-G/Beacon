import { useEffect, useMemo, useRef } from 'react';
import { StyleSheet, View } from 'react-native';
import { WebView } from 'react-native-webview';
import { siteRoot } from '../lib/api';

// The same Leaflet map as the website (assets/js/map.js): OpenStreetMap streets,
// Esri satellite, and the website's pin icons, placed at real GPS coordinates.
// pins: [{ id, type, lat, lng }]   you: { lat, lng }   line: [[lat, lng], [lat, lng]]
// interactive: false makes a still preview, so the screen around it can scroll.
// inset: { top, bottom } keeps pins clear of cards drawn over the map.

const WAWA = [14.0635, 121.079];
const TYPES = ['fire', 'medical', 'crime', 'disaster'];

function page(icons, interactive, inset, initial) {
  return `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
html,body,#m{margin:0;height:100%;background:#efe9e1}
.p{background:none;border:0}.p img{position:absolute}
.p .s{left:0;top:0;width:40px;height:50px}.p .i{left:11px;top:10.5px;width:18px;height:18px}
.p.sel{filter:drop-shadow(0 0 6px rgba(200,16,46,.7))}
.p .g{position:absolute;left:7px;top:5px;width:26px;height:26px;box-sizing:border-box;background:#C8102E;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 6px rgba(0,0,0,.35)}
.me{border-radius:50%;background:#1A73E8;border:3px solid #fff;box-shadow:0 0 0 2px rgba(26,115,232,.35)}
.leaflet-control-attribution{font-size:9px}
</style></head><body><div id="m"></div><script>
var ICONS=${JSON.stringify(icons)}, ON=${interactive ? 'true' : 'false'}, INSET=${JSON.stringify(inset)}, TYPES=${JSON.stringify(TYPES)};
var map=L.map('m',{zoomControl:ON,dragging:ON,touchZoom:ON,doubleClickZoom:ON,scrollWheelZoom:false,boxZoom:false,keyboard:false,tap:ON}).setView(${JSON.stringify(WAWA)},15);
var esri=function(n){return 'https://server.arcgisonline.com/ArcGIS/rest/services/'+n+'/MapServer/tile/{z}/{y}/{x}'};
var street=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
if(ON){
  var sat=L.layerGroup([L.tileLayer(esri('World_Imagery'),{maxZoom:19,attribution:'Imagery &copy; Esri, Maxar, Earthstar Geographics'}),
    L.tileLayer(esri('Reference/World_Transportation'),{maxZoom:19}),L.tileLayer(esri('Reference/World_Boundaries_and_Places'),{maxZoom:19})]);
  L.control.layers({Street:street,Satellite:sat},null,{position:'topright'}).addTo(map);
  if(INSET.top) map.getContainer().querySelector('.leaflet-top').style.top=INSET.top+'px';
  if(INSET.bottom) map.getContainer().querySelector('.leaflet-bottom').style.bottom=INSET.bottom+'px';
}
var layer=L.layerGroup().addTo(map), fitted=false, lastFocus=null;
function send(o){if(window.ReactNativeWebView)window.ReactNativeWebView.postMessage(JSON.stringify(o))}
function pinIcon(t,sel){
  var html=TYPES.indexOf(t)>=0?'<img class="s" src="'+ICONS+'pin-'+t+'.svg"><img class="i" src="'+ICONS+'pin-icon-'+t+'.svg">':'<span class="g"></span>';
  return L.divIcon({className:'p'+(sel?' sel':''),html:html,iconSize:[40,50],iconAnchor:[20,48]});
}
window.update=function(d){
  layer.clearLayers();var pts=[];
  (d.pins||[]).forEach(function(p){
    var sel=d.selected!=null&&p.id===d.selected;
    var m=L.marker([p.lat,p.lng],{icon:pinIcon(p.type,sel),zIndexOffset:sel?1000:0,interactive:ON}).addTo(layer);
    m.on('click',function(){send({pin:p.id})});pts.push([p.lat,p.lng]);
  });
  if(d.line)L.polyline(d.line,{color:'#2563EB',weight:5,opacity:.85,dashArray:'10 8',interactive:false}).addTo(layer);
  if(d.you){L.marker([d.you.lat,d.you.lng],{icon:L.divIcon({className:'me',iconSize:[18,18]}),interactive:false}).addTo(layer);pts.push([d.you.lat,d.you.lng]);}
  var pad={paddingTopLeft:[40,40+(INSET.top||0)],paddingBottomRight:[40,40+(INSET.bottom||0)],maxZoom:17};
  if(!fitted&&pts.length){fitted=true;if(pts.length>1)map.fitBounds(pts,pad);else map.fitBounds([pts[0],pts[0]],pad);}
  if(d.focus&&(!lastFocus||lastFocus[0]!==d.focus[0]||lastFocus[1]!==d.focus[1])){if(lastFocus)map.panTo(d.focus);lastFocus=d.focus;}
};
window.update(${JSON.stringify(initial)});
</script></body></html>`;
}

export default function LeafletMap({ pins = [], you = null, line = null, selected = null, focus = null, onPinPress, interactive = true, inset = {}, height, style }) {
  const web = useRef(null);
  const data = { pins: pins.filter((p) => p && Number.isFinite(p.lat) && Number.isFinite(p.lng)), you, line, selected, focus };
  const json = JSON.stringify(data);
  const ready = useRef(false);
  const site = siteRoot();
  // Built once per map: later changes are sent with update(), so the map keeps its zoom and position
  // eslint-disable-next-line react-hooks/exhaustive-deps
  const html = useMemo(() => page(`${site}/assets/img/icons/`, interactive, inset, data), [site, interactive]);

  useEffect(() => {
    if (ready.current) web.current?.injectJavaScript(`window.update(${json});true;`);
  }, [json]);

  return (
    <View style={[styles.box, height != null && { height }, style]} pointerEvents={interactive ? 'auto' : 'none'}>
      <WebView
        ref={web}
        source={{ html, baseUrl: `${site}/` }}
        originWhitelist={['*']}
        mixedContentMode="always"
        javaScriptEnabled
        scrollEnabled={false}
        style={styles.web}
        onLoadEnd={() => { ready.current = true; web.current?.injectJavaScript(`window.update(${json});true;`); }}
        onMessage={(e) => {
          try {
            const msg = JSON.parse(e.nativeEvent.data);
            if (msg.pin != null && onPinPress) onPinPress(msg.pin);
          } catch {}
        }}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  box: { width: '100%', borderRadius: 14, overflow: 'hidden', backgroundColor: '#efe9e1' },
  web: { flex: 1, backgroundColor: '#efe9e1' },
});
