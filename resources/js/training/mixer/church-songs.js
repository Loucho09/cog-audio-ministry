/**
 * Church songs (brain/Features/practice-songs.md): songs the admins uploaded, listed by GET /training/simulator/songs.
 * Pure helpers, tested in tests/js/church-songs.test.mjs. The playing itself is in ui.js.
 */

// Tracks are decoded to mono at this rate: a mixer channel is mono, and 32 kHz keeps everything up to 16 kHz.
export const DECODE_RATE = 32000;
// shortcut: one fixed memory budget for every device (about 70 track-minutes); use navigator.deviceMemory if phones still struggle.
export const MAX_DECODED_MB = 512;

const onSite = (url) => typeof url === 'string' && url.startsWith('/') && !url.startsWith('//') && !url.includes('\\');
const text = (v) => (typeof v === 'string' && v.trim() ? v.trim() : null);

/** A song's tracks as [{ ch (0-based desk index), url, size }] in desk order. Unknown or repeated channels and off-site addresses are dropped. */
export function trackPlan(tracks, keys) {
    if (!Array.isArray(tracks)) return [];
    const seen = new Set();
    return tracks
        .flatMap((t) => {
            const ch = keys.indexOf(t?.channel);
            if (ch < 0 || seen.has(ch) || !onSite(t.url)) return [];
            seen.add(ch);
            return [{ ch, url: t.url, size: Number.isFinite(t.size) && t.size > 0 ? t.size : 0 }];
        })
        .sort((a, b) => a.ch - b.ch);
}

/** The server's list, made safe to show: [{ id, title, artist, tracks }], only songs with a title and at least one playable track. */
export function churchSongList(json, keys) {
    if (!Array.isArray(json)) return [];
    return json.flatMap((song) => {
        const title = text(song?.title);
        const tracks = trackPlan(song?.tracks, keys);
        return Number.isInteger(song?.id) && title && tracks.length ? [{ id: song.id, title, artist: text(song.artist), tracks }] : [];
    });
}

/** "Amazing Grace — Chris Tomlin", or the title alone. */
export const songLabel = (song) => (song.artist ? `${song.title} — ${song.artist}` : song.title);

/** The loading line: a message key (lang simulator.song.*) and its values, with the download size in MB. */
export function loadingMessage(tracks) {
    const bytes = tracks.reduce((sum, t) => sum + t.size, 0);
    const mb = bytes ? Math.max(1, Math.round(bytes / 1024 / 1024)) : '?';
    return { key: tracks.length === 1 ? 'church_loading_one' : 'church_loading', count: tracks.length, mb };
}

/** Memory the decoded tracks take (mono 32-bit samples at DECODE_RATE), in MB. */
export const decodedMb = (seconds) => (seconds * DECODE_RATE * 4) / 1024 / 1024;

/** 'church_too_big' when all tracks together (total seconds) would not fit the memory budget, else null. */
export const decodedSizeProblem = (totalSeconds) => (decodedMb(totalSeconds) > MAX_DECODED_MB ? 'church_too_big' : null);

/** The average of a decoded file's channels (Float32Arrays of one length), as one mono channel. */
export function mixToMono(channels) {
    const out = new Float32Array(channels[0].length);
    for (const data of channels) for (let i = 0; i < out.length; i++) out[i] += data[i] / channels.length;
    return out;
}
