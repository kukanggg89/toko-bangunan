const PHOTON_URL = 'https://photon.komoot.io/api/';
const SEARCH_AREA_DEG = 0.3;
const RESULT_LIMIT = 5;

function toSuggestion(feature) {
    const place = feature.properties;
    const [lng, lat] = feature.geometry.coordinates;
    const road = [place.street, place.housenumber].filter(Boolean).join(' ');
    const title = place.name || road || place.district || place.city;
    const detail = [...new Set([place.name ? road : '', place.district, place.city || place.county].filter(Boolean))]
        .filter((part) => part !== title)
        .join(', ');

    return {
        id: `${place.osm_type}${place.osm_id}`,
        title,
        detail,
        full: [title, detail].filter(Boolean).join(', '),
        lat,
        lng,
    };
}

export async function searchPlaces(query, near, signal) {
    const { lat, lng } = near;
    const params = new URLSearchParams({
        q: query,
        limit: String(RESULT_LIMIT),
        lang: 'default',
        lat: String(lat),
        lon: String(lng),
        bbox: [lng - SEARCH_AREA_DEG, lat - SEARCH_AREA_DEG, lng + SEARCH_AREA_DEG, lat + SEARCH_AREA_DEG].join(','),
    });

    const response = await fetch(`${PHOTON_URL}?${params}`, { signal });
    if (!response.ok) throw new Error(`Photon ${response.status}`);
    const data = await response.json();

    return data.features.map(toSuggestion).filter((suggestion) => suggestion.title);
}
