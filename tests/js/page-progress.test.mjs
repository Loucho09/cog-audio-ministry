import { test } from 'node:test';
import assert from 'node:assert/strict';
import { isFileUrl } from '../../resources/js/page-progress.js';

const u = (path) => new URL(path, 'https://cogaudioministry.online');

test('a link to a file does not start the page progress bar', () => {
    for (const path of ['/services/12/calendar.ics', '/downloads/cog-audio-5.apk', '/roster/export.PDF', '/x.xlsx']) {
        assert.equal(isFileUrl(u(path)), true, path);
    }
});

test('ordinary pages still start it', () => {
    for (const path of ['/dashboard', '/training/simulator', '/e/abc123', '/apk-help', '/services/12/calendar.ics/edit']) {
        assert.equal(isFileUrl(u(path)), false, path);
    }
});
