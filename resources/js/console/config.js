/**
 * Hero console data (spec: brain/Features/hero-controllable-console.md, prototype console-reference.html).
 * 16 channels on two layers, four scenes, default pans, and the song ("Amazing Grace", public domain hymn) the
 * Web Audio graph plays. Mute indexes are zero-based.
 */

// [LCD name, title, description, join role]
export const CHANNELS = [
    ['KICK', 'Kick drum', 'Soft heartbeat under the hymn', 'sound'],
    ['SNARE', 'Brushes', 'Gentle brushes that keep time', 'sound'],
    ['BASS', 'Bass', 'Low notes that hold the song together', 'sound'],
    ['AG', 'Acoustic guitar', 'Fingerpicked chords', 'sound'],
    ['KEYS', 'Piano', 'The chords the church follows', 'sound'],
    ['PASTOR', 'Pulpit mic', 'The message. Handled by the FOH engineer', 'sound'],
    ['WL 1', 'Worship leader', 'The melody the church sings', 'sound'],
    ['WL 2', 'Harmony vocal', 'The second voice that blends', 'sound'],
    ['CHOIR L', 'Choir left', 'Choir voices, left side', 'sound'],
    ['CHOIR R', 'Choir right', 'Choir voices, right side', 'sound'],
    ['EG', 'Electric guitar', 'Soft swells for atmosphere', 'sound'],
    ['PAD', 'Ambient pad', 'The wash under prayer', 'sound'],
    ['PLAYBK', 'Playback', 'Walk-in music box track', 'sound'],
    ['HOST', 'Host mic', 'Announcements and welcome', 'sound'],
    ['STREAM', 'Stream send', 'Sends the mix to the livestream. Not heard in the room', 'livestream'],
    ['FX', 'Reverb return', 'The space and depth on vocals', 'sound'],
];

export const PASTOR = 5;
export const STREAM = 14;
export const FX = 15;

export const SCENES = {
    WORSHIP: { f: [0.55, 0.5, 0.6, 0.6, 0.62, 0.3, 0.74, 0.62, 0.55, 0.55, 0.45, 0.5, 0.4, 0.45, 0.62, 0.6], m: [12, 13] },
    MESSAGE: { f: [0, 0, 0.3, 0.3, 0.4, 0.78, 0, 0, 0, 0, 0, 0.4, 0, 0.4, 0.62, 0.35], m: [0, 1, 6, 7, 8, 9, 10, 12, 13] },
    PRAYER: { f: [0, 0, 0.35, 0.4, 0.55, 0.66, 0.3, 0.2, 0.3, 0.3, 0.4, 0.62, 0, 0.4, 0.62, 0.5], m: [0, 1, 12, 13] },
    'ALTAR CALL': { f: [0.35, 0, 0.5, 0.55, 0.6, 0.66, 0.66, 0.5, 0.45, 0.45, 0.4, 0.58, 0, 0.4, 0.62, 0.6], m: [1, 12, 13] },
};

export const PANS = [0.5, 0.5, 0.5, 0.35, 0.6, 0.5, 0.5, 0.55, 0.2, 0.8, 0.7, 0.5, 0.5, 0.5, 0.5, 0.5];

// Idle meter base per channel (sound off): the console looks alive without audio.
export const IDLE = [0.5, 0.25, 0.6, 0.5, 0.55, 0.45, 0.7, 0.5, 0.4, 0.4, 0.3, 0.45, 0.35, 0.3, 0.6, 0.4];

export const SEGMENTS = 24;
export const RED_SEGMENTS = 3;

/* Song: key of G, 3/4 at 72 BPM. Melody as [MIDI note, beats]. */
export const BPM = 72;
export const MELODY = [
    [62, 1], [67, 2], [71, 0.5], [67, 0.5], [71, 2], [69, 1], [67, 2], [64, 1], [62, 2], [62, 1], [67, 2], [71, 0.5], [67, 0.5], [71, 2], [69, 1], [74, 3],
    [74, 2], [71, 1], [74, 2], [71, 0.5], [67, 0.5], [71, 2], [69, 1], [67, 2], [64, 1], [62, 2], [62, 1], [67, 2], [71, 0.5], [67, 0.5], [71, 2], [69, 1], [67, 3], [67, 2],
];
export const PROGRESSION = ['G', 'G', 'C', 'G', 'G', 'D', 'D', 'D', 'G', 'G', 'C', 'G', 'G', 'D', 'G', 'G'];
export const CHORDS = { G: [55, 59, 62], C: [48, 52, 55], D: [50, 54, 57] };
export const ROOTS = { G: 43, C: 36, D: 38 };
export const G_MAJOR = [55, 57, 59, 60, 62, 64, 66, 67, 69, 71, 72, 74, 76];

/** dB readout for a fader position (0..1). */
export function dbOf(f) {
    if (!(f > 0.01)) return '-∞';
    const d = f >= 0.5 ? ((f - 0.75) / 0.25) * 10 : -10 - ((0.5 - f) / 0.5) * 50;
    return (d > 0 ? '+' : '') + d.toFixed(1);
}

export const clamp01 = (v) => (Number.isFinite(v) ? Math.max(0, Math.min(1, v)) : 0);
