// Church songs in the mixer (brain/Features/practice-songs.md): the pure helpers in church-songs.js. Node's built-in runner:
//   node --test tests/js/church-songs.test.mjs
import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    MAX_DECODED_MB,
    churchSongList,
    decodeRate,
    decodedMb,
    decodedSizeProblem,
    loadingMessage,
    mixToMono,
    songLabel,
    trackPlan,
} from '../../resources/js/training/mixer/church-songs.js';

const KEYS = ['vox1', 'vox2', 'vox3', 'pulpit', 'choir', 'acgtr', 'elgtr', 'bass', 'keys', 'kick', 'snare', 'hat', 'oh', 'track', 'laptop', 'room'];
const url = (id) => `/training/simulator/songs/1/tracks/${id}`;

test('trackPlan maps channel keys to desk indexes in desk order', () => {
    const plan = trackPlan(
        [
            { id: 3, channel: 'bass', url: url(3), size: 2048 },
            { id: 1, channel: 'vox1', url: url(1), size: 1024 },
            { id: 2, channel: 'track', url: url(2) },
        ],
        KEYS,
    );
    assert.deepEqual(plan, [
        { ch: 0, url: url(1), size: 1024 },
        { ch: 7, url: url(3), size: 2048 },
        { ch: 13, url: url(2), size: 0 },
    ]);
});

test('trackPlan drops unknown and repeated channels and addresses off this site', () => {
    const plan = trackPlan(
        [
            { channel: 'drums', url: url(1) },
            { channel: 'kick', url: url(2) },
            { channel: 'kick', url: url(3) },
            { channel: 'snare', url: 'https://evil.example/a.mp3' },
            { channel: 'hat', url: '//evil.example/a.mp3' },
            { channel: 'oh', url: 42 },
            null,
        ],
        KEYS,
    );
    assert.deepEqual(plan, [{ ch: 9, url: url(2), size: 0 }]);
    assert.deepEqual(trackPlan('nope', KEYS), []);
});

test('churchSongList keeps songs with a title and a playable track only', () => {
    const list = churchSongList(
        [
            { id: 2, title: ' Amazing Grace ', artist: 'Chris Tomlin', tracks: [{ channel: 'track', url: url(5), size: 1 }] },
            { id: 3, title: 'No tracks', artist: null, tracks: [] },
            { id: 4, title: '', tracks: [{ channel: 'track', url: url(6) }] },
            { id: '5', title: 'Bad id', tracks: [{ channel: 'track', url: url(7) }] },
            { id: 6, title: 'Bad channel', tracks: [{ channel: 'xx', url: url(8) }] },
            { id: 7, title: 'Stems', artist: '  ', tracks: [{ channel: 'keys', url: url(9) }, { channel: 'vox2', url: url(10) }] },
        ],
        KEYS,
    );
    assert.deepEqual(
        list.map((s) => [s.id, s.title, s.artist, s.tracks.map((t) => t.ch)]),
        [
            [2, 'Amazing Grace', 'Chris Tomlin', [13]],
            [7, 'Stems', null, [1, 8]],
        ],
    );
    assert.deepEqual(churchSongList({ error: 'x' }, KEYS), []);
    assert.deepEqual(churchSongList(null, KEYS), []);
});

test('songLabel adds the artist when there is one', () => {
    assert.equal(songLabel({ title: 'Way Maker', artist: 'Sinach' }), 'Way Maker — Sinach');
    assert.equal(songLabel({ title: 'Way Maker', artist: null }), 'Way Maker');
});

test('loadingMessage counts tracks and adds up the download size', () => {
    const mb = 1024 * 1024;
    assert.deepEqual(loadingMessage([{ size: 3 * mb }, { size: 2.4 * mb }]), { key: 'church_loading', count: 2, mb: 5 });
    assert.deepEqual(loadingMessage([{ size: 1000 }]), { key: 'church_loading_one', count: 1, mb: 1 });
    assert.deepEqual(loadingMessage([{ size: 0 }, { size: 0 }]), { key: 'church_loading', count: 2, mb: '?' });
});

test('decodedSizeProblem stops songs that would not fit in memory', () => {
    assert.equal(decodedSizeProblem(5 * 60 * 8), null); // 8 tracks of 5 minutes
    assert.ok(decodedMb(5 * 60 * 8) < MAX_DECODED_MB);
    assert.equal(decodedSizeProblem(10 * 60 * 16), 'church_too_big'); // 16 tracks of 10 minutes
});

test('decodeRate keeps the device rate (full treble) unless the song would take too much memory', () => {
    assert.equal(decodeRate(6 * 4.5 * 60, 48000), 48000); // 6 parts of 4.5 minutes
    assert.equal(decodeRate(6 * 8 * 60, 48000), 32000); // 6 parts of 8 minutes
    assert.equal(decodedSizeProblem(5 * 60 * 14, 48000), 'church_too_big', 'the budget counts the rate used');
});

test('mixToMono averages the channels', () => {
    const mono = mixToMono([Float32Array.from([1, 0, -1]), Float32Array.from([0, 0, 1])]);
    assert.deepEqual(Array.from(mono), [0.5, 0, 0]);
    assert.deepEqual(Array.from(mixToMono([Float32Array.from([0.25])])), [0.25]);
});
