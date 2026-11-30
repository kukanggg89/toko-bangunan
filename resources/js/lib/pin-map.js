import { AttributionControl, Map, Marker, NavigationControl, setWorkerUrl } from 'maplibre-gl';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';
import 'maplibre-gl/dist/maplibre-gl.css';

const STYLE_URL = 'https://tiles.openfreemap.org/styles/positron';
const PIN_ZOOM = 16;
const AREA_ZOOM = 13;
const ATTRIBUTION_VISIBLE_MS = 5000;
const PIN_SVG = '<svg width="28" height="36" viewBox="0 0 28 36" aria-hidden="true"><path d="M14 35s12-11.6 12-21a12 12 0 0 0-24 0c0 9.4 12 21 12 21Z" fill="currentColor" stroke="#fff" stroke-width="2.5"/><circle cx="14" cy="14" r="4.5" fill="#fff"/></svg>';

setWorkerUrl(workerUrl);

const toLngLat = ({ lat, lng }) => [lng, lat];

function createMap(element, center, zoom) {
    const map = new Map({
        container: element,
        style: STYLE_URL,
        center: toLngLat(center),
        zoom,
        scrollZoom: false,
        dragRotate: false,
        pitchWithRotate: false,
        touchPitch: false,
        attributionControl: false,
    });
    const attribution = new AttributionControl({ compact: true });
    const collapseAttribution = () => attribution._updateCompactMinimize();
    map.touchZoomRotate.disableRotation();
    map.addControl(new NavigationControl({ showCompass: false }), 'top-left');
    map.addControl(attribution);
    map.once('load', () => window.setTimeout(collapseAttribution, ATTRIBUTION_VISIBLE_MS));

    return { map, collapseAttribution };
}

function createPinElement() {
    const element = document.createElement('div');
    element.className = 'map-pin';
    element.innerHTML = PIN_SVG;

    return element;
}

export function createStoreMap(element, point) {
    const { map } = createMap(element, point, PIN_ZOOM);
    const pinElement = createPinElement();
    pinElement.classList.add('map-pin-static');
    new Marker({ element: pinElement, anchor: 'bottom' }).setLngLat(toLngLat(point)).addTo(map);
}

export function createPinMap(element, { center, pin, onPinChange }) {
    const { map, collapseAttribution } = createMap(element, pin ?? center, pin ? PIN_ZOOM : AREA_ZOOM);
    const marker = new Marker({ element: createPinElement(), anchor: 'bottom', draggable: true });
    let placed = false;

    const report = () => {
        const { lat, lng } = marker.getLngLat();
        onPinChange({ lat, lng });
    };

    const place = (lngLat) => {
        marker.setLngLat(lngLat);
        if (!placed) {
            marker.addTo(map);
            placed = true;
        }
        report();
    };

    marker.on('dragend', report);
    map.on('click', (event) => {
        collapseAttribution();
        place(event.lngLat);
    });
    if (pin) place(toLngLat(pin));

    return {
        moveTo(latLng) {
            map.jumpTo({ center: toLngLat(latLng), zoom: PIN_ZOOM });
            place(toLngLat(latLng));
        },
    };
}
