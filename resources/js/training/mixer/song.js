/**
 * "Your song" limits, pure so they can be tested without a browser. Each returns a message key (lang simulator.song.*) or null.
 */
export const MAX_MB = 25;
export const MAX_MINUTES = 10;

const AUDIO_EXT = /\.(mp3|m4a|aac|wav|ogg|oga|opus|flac|weba)$/i;
// Some browsers tag audio-only MP4/Ogg files as video: then trust an audio-looking name.
const VIDEO_TAGGED_AUDIO = { 'video/mp4': /\.(m4a|mp4)$/i, 'video/ogg': /\.(ogg|oga|opus)$/i };

/** Size and type check on a picked File (or { size, type, name }). */
export function songFileProblem({ size, type, name }) {
    if (size > MAX_MB * 1024 * 1024) return 'too_big';
    if (type.startsWith('audio/')) return null;
    // Some phones give MP3/M4A files no type: then trust the name.
    const byName = type ? VIDEO_TAGGED_AUDIO[type] : AUDIO_EXT;
    return byName?.test(name) ? null : 'not_audio';
}

/** Length check on a media element's duration (seconds; NaN or Infinity while unknown). */
export function songLengthProblem(duration) {
    if (!Number.isFinite(duration)) return 'bad_file';
    return duration > MAX_MINUTES * 60 ? 'too_long' : null;
}

// ---- Other ways in (brain/Features/mixer-song-sources.md). The song stays on the device either way.

// A song shared to the app (Android "Share to COG Audio"): public/sw.js keeps it here, under the same two names.
export const SHARED_CACHE = 'cog-shared-song';
export const SHARED_KEY = '/training/simulator/shared-song';

/**
 * The `shared` flag the mixer page was opened with ('1': public/sw.js kept a song; 'again': the server answered, so the song was lost), and
 * the same address without it, for history.replaceState. Other query values and the #part stay.
 */
export function sharedFlag(href) {
    const url = new URL(href);
    const flag = url.searchParams.get('shared');
    url.searchParams.delete('shared');

    return { flag, address: url.pathname + url.search + url.hash };
}

/** The shared song as a File, deleted from the phone's storage first thing after reading. Null when there is none. */
export async function takeSharedSong(storage = globalThis.caches) {
    if (!storage) return null;
    const kept = await storage.match(SHARED_KEY, { cacheName: SHARED_CACHE });
    const blob = kept ? await kept.blob() : null;
    await storage.delete(SHARED_CACHE);
    if (!blob) return null;

    let name = '';
    try {
        name = decodeURIComponent(kept.headers.get('X-Song-Name') || '');
    } catch {
        // A name we cannot read: the type still says what it is.
    }

    return new File([blob], name || 'song', { type: blob.type });
}

/**
 * What the iPhone app answered to "From my Music" (ios/COGAudio/Music): { url, name } to fetch and load, { problem } (a song.* message
 * key) to say, or null to say nothing (the member closed the music list). Only the app's own cogsong: addresses are fetched.
 */
export function musicAnswer(answer) {
    if (typeof answer?.url === 'string' && answer.url.startsWith('cogsong://')) {
        return { url: answer.url, name: String(answer.name || 'song.m4a') };
    }
    if (answer?.error === 'cancelled') return null;

    return { problem: ['locked', 'denied'].includes(answer?.error) ? answer.error : 'bad_file' };
}
