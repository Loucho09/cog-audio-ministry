<?php

// Admin labels for practice songs (App\Filament\Resources\PracticeSongs, brain/Features/practice-songs.md).
// Mixer copy for members lives in lang/en/training.php under simulator.song.church_*.

return [
    'nav' => 'Practice songs',
    'model' => 'practice song',
    'plural' => 'practice songs',
    'new' => 'Add a song',
    'title' => 'Song title',
    'artist' => 'Artist',
    'artist_hint' => 'Optional.',
    'tracks' => 'Song files',
    'tracks_hint' => 'One full song: put it on Track. Separate instruments: one file per channel.',
    'add_track' => 'Add another file',
    'add_parts' => 'Add all parts at once',
    'add_parts_hint' => 'Pick every part of one song together. The channel is chosen from the file name, such as "07 El Gtr - Song.mp3" or "guitar.mp3". Check the channels, then save the song.',
    'add_parts_files' => 'Song parts',
    'add_parts_files_hint' => 'MP3 or M4A, up to 25 MB and 10 minutes each.',
    'add_parts_submit' => 'Add these parts',
    'file' => 'Audio file',
    'file_hint' => 'MP3 or M4A, up to 25 MB and 10 minutes. On edit, leave it to keep the current file.',
    'channel' => 'Plays on channel',
    'track_count' => 'Files',
    'uploader' => 'Added by',
    'created' => 'Added',
    'search' => 'Search songs',
    'empty_heading' => 'No practice songs yet',
    'empty_body' => 'Add a song and every member can play it in the mixer.',
];
