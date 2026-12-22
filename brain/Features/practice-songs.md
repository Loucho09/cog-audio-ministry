# Practice songs (church songs in the mixer)
Status: in progress (built 2026-12-21 on `claude/mixer-admin-songs`, uncommitted; owner review and real-phone tests pending)
Phase: 7 (post-launch)
Goal: admins upload songs once, and every member can practise mixing them in the free-play mixer ([[virtual-basic-training]]), as one full song or as separate instruments, one file per channel.
Users: super-admin, branch-admin (upload and manage) | every signed-in account (play)

## Owner decisions (2026-12-21)
- Super-admins and branch admins may upload.
- Songs are shared with every branch: all signed-in members see all songs.
- Storage cost is accepted.

## Admin (`/admin/practice-songs`, Gear & Training)
- `PracticeSongResource`: title (120), artist (optional, 120), a repeater of files: audio file (MP3 or M4A/AAC: `audio/mpeg`, `audio/mp3`, `audio/mp4`, `audio/x-m4a`, `audio/aac`, plus `audio/x-hx-aac-adts`, which is what PHP reads from a plain `.aac`) up to 25 MB, and the channel it plays on (the 16 mixer channel keys, labelled "14 Track"). 1 to 16 files, each channel once. The first file starts on Track; helper text: "One full song: put it on Track. Separate instruments: one file per channel."
- "Add all parts at once" (2026-12-22): a button on the file list that takes every part of one song together. `PracticeSongs::rowsFromFiles` makes one row per file, in name order, and reads the channel from the name: the channel list's own label ("07 El Gtr - Song.mp3") or a song splitter's name (`vocals`, `guitar`, `bass`, `piano`, `drums`, `other`). An unknown name or a channel already used is left empty for the admin. Nothing is saved until the song is saved. Added rows show the file name instead of the upload box; to change one, delete the row and add it again.
- "Choose song folder" / "Choose files" (2026-12-22, owner request, Add a song page only): the admin picks one song's folder, or all its files on a phone, and the song is saved by itself. `filament/practice-song-folder.blade.php` keeps only MP3/M4A/AAC files and refuses several songs, more than 16 files or a file over 25 MB. `CreatePracticeSong::startFolder` checks every name before anything is sent and makes the song (title from the names, "07 El Gtr - yahweh-oh.mp3" gives "Yahweh Oh", or else the folder). Each file then goes to `POST /admin/practice-songs/{song}/parts` (`PracticeSongs::storePart`), three at a time, with one retry. `finishFolder` returns to the list; `cancelFolder` deletes the song when a part cannot be sent.
- Why not Livewire's upload (2026-12-22): it keeps files on the server's own disk until the form is saved. Laravel Cloud says that disk "may not persist across requests", is separate for each replica and is emptied by every deploy. A lost file gave a 500 and Filament's "Error while loading page". The parts route writes to the photo disk in the same request. The normal form and "Add all parts at once" still use Livewire's upload and can still hit this.
- Upload speed (measured 2026-12-22, 61 MB, 20 Mbit/s): 29 s for the folder, 31 s for the old picker's upload alone. The internet speed decides, not the server or the page. Multi-file songs play in mono, so 160 kbit/s mono MP3 parts are half the size of 320 kbit/s stereo ones for the same mixer sound.
- Table: title, artist, number of files, added by, date; edit and delete. A guide in Help (`AdminTutorials` key `practice-songs`).
- `PracticeSongPolicy`: viewAny/create for branch-admins (super-admin via `Gate::before`); update/delete for a branch-admin of the song's branch or the admin who uploaded it. Members: no admin access.
- `uploaded_by` and `branch_id` come from the signed-in admin on create, never from the form.

## Members (mixer, `training/simulator`)
- `GET /training/simulator/songs` (`training.simulator.songs`, `throttle:60,1,practice-songs`): `[{id, title, artist, tracks: [{id, channel, size, url}]}]`, newest first, only songs with at least one file. Relative URLs.
- `GET /training/simulator/songs/{song}/tracks/{track}` (`training.simulator.songs.track`, scoped binding, `throttle:240,1,practice-song-tracks`): streams the file from the photo disk with its stored type, `Cache-Control: private, max-age=3600`, `nosniff`. 404 for a track of another song or a missing file.
- Both: `auth` + `verified`, any role, no orientation check (the mixer page itself still needs the orientation).
- "Church songs" row in the song box (`mixer.blade.php`, free play only): a select filled from the JSON route and a Load button; hidden while the list is empty or does not load.
- One file: loaded exactly like a picked file ("Your song"), on the file's channel.
- Several files: fetched and decoded one at a time (mono, at the device's own rate so the treble stays whole; 32 kHz `DECODE_RATE` only when the song would take more than 350 MB, `church-songs.js` `decodeRate`), each checked with `songLengthProblem` (10 minutes), plus a 512 MB memory budget for all decoded tracks (about 70 track-minutes at 32 kHz; `church_too_big`). The previous song is released before the next one is decoded. All `AudioBufferSourceNode`s start at the same `AudioContext` time; each replaces its channel's practice sound like the single song. Play/Pause/Stop/Loop work on all of them; the "Play it on" channel select is disabled while a multi-file song is loaded. Every channel gets its practice sound back on Stop, when Sound is switched off, and when another song or file is loaded.
- Pure helpers in `resources/js/training/mixer/church-songs.js` (`churchSongList`, `trackPlan`, `songLabel`, `loadingMessage`, `decodedSizeProblem`, `mixToMono`), tested in `tests/js/church-songs.test.mjs`.

## Storage
- `practice_songs` (title, artist, uploaded_by, branch_id) and `practice_song_tracks` (practice_song_id, channel, path, original_name, size, mime, sort; unique song + channel). Additive migration `2026_12_25_100000_create_practice_songs_tables.php`.
- Files on the photo disk (`PHOTO_DISK`, `App\Support\PhotoDisk`) under `practice-songs/{song id}/`, 40 random characters + `.mp3`/`.m4a`/`.aac` (never the uploaded extension otherwise). No per-file visibility (bucket safe).
- The upload field does not store files (`storeFiles(false)`); `App\Services\PracticeSongs::trackData` stores them under the song's folder and records name, size and type. A file is removed when its track is deleted or replaced; deleting a song deletes its tracks one by one, then the folder.
- On the `public` disk the files are also reachable at `/storage/practice-songs/...` by their random name (like gallery photos); the app itself only links the signed-in route.

## Limits and launch notes
- 25 MB per file, 10 minutes, 16 files. Livewire's own upload cap is raised from 12 MB to 25 MB in `AppServiceProvider` (every Livewire upload field still has its own max).
- Files picked together are still sent one per request, so the server limits only have to fit one file: `upload_max_filesize` 26M, `post_max_size` 30M, web server body limit 30M (`DEPLOY.md`). The live server's own limits are not checked yet.

## Tests
`tests/Feature/PracticeSongs/PracticeSongTest.php` (admin access, adding all parts at once, saving a song from its folder, branch edit rights, validation, file cleanup, JSON list, streaming on the local disk and a bucket, mixer markup); `tests/Feature/Admin/AdminMenuTest.php` menu lists updated.

## Out of scope
Waveforms, per-track volume presets, Range requests (the mixer fetches whole files), seeding demo songs (no audio files in the repo).
Tagalog: drafts in `lang/tl/training.php` (church_* lines) and `lang/tl/practice_songs.php`, all TODO owner check.
