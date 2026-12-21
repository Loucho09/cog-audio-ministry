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
