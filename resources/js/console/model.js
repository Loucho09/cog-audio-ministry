/** Console state: 16 channels, the master, the scene and the challenge. Shared by ui.js, audio.js and meters.js. */
import { CHANNELS, PANS, SCENES, STREAM } from './config';

export function createModel() {
    const start = SCENES.WORSHIP;
    const model = {
        ch: CHANNELS.map((_, i) => ({ f: start.f[i], g: 0.5, p: PANS[i], mute: start.m.includes(i), solo: false, lvl: 0, eq: [0.5, 0.5, 0.5], clip: 0 })),
        master: { f: 0.75, mute: false, lvl: [0, 0] },
        scene: 'WORSHIP',
        edited: false,
        sel: 5,
        soundOn: false,
        /** Sound paused by the page (hero off-screen or tab hidden). soundOn stays true, so it resumes by itself. */
        held: false,
        done: false,
        /** A scene recall is easing the faders: the challenge waits, so a passing in-between mix never counts. */
        easing: false,
        /** Any channel soloed (STREAM ignores solo). */
        anySolo() {
            return model.ch.some((c, j) => c.solo && j !== STREAM);
        },
        /** Heard in the room (or, for STREAM, sent): not muted and, when anything is soloed, soloed itself. */
        aud(i) {
            const c = model.ch[i];
            return !c.mute && (i === STREAM || !model.anySolo() || c.solo);
        },
        /** Channel gain into the mix. */
        chG(i) {
            if (!model.aud(i)) return 0;
            const c = model.ch[i];
            return c.f ** 2.2 * (0.25 + c.g * 1.5);
        },
    };
    return model;
}
