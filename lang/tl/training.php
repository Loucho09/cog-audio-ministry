<?php

// Tagalog copy for the mixer song lines only (and church songs, brain/Features/practice-songs.md) (brain/Features/mixer-song-sources.md). English source: lang/en/training.php.
// Every other training line falls back to English. Every line: TODO owner check.

return [
    'simulator' => [
        'song' => [
            'target_on' => 'Ang :channel ang binabago ng mga knob ngayon. Para sa ibang channel, i-tap ang SEL nito.', // TODO owner check
            'target_off' => 'Hindi tumutugtog ang kanta sa :channel, kaya walang maririnig na pagbabago sa mga knob nito. I-tap ang SEL sa channel ng kanta: :channels.', // TODO owner check
            'where' => 'Gumamit ng kantang naka-save sa phone mo, gaya ng MP3. Sa Files, tingnan sa Audio o Music. Naka-lock ng Spotify, YouTube Music o Apple Music ang mga kanta nila, kaya hindi sila magagamit dito.', // TODO owner check
            'music' => 'Mula sa Music ko', // TODO owner check
            'locked' => 'Naka-lock ng Apple Music ang kantang iyan. Pumili ng kantang binili mo o kinopya sa iPhone mo.', // TODO owner check
            'denied' => 'Hindi pa puwedeng buksan ng COG Audio ang music mo. Payagan ito sa Settings ng iPhone mo, sa COG Audio, tapos subukan ulit.', // TODO owner check
            'share_again' => 'Buksan muna ang mixer, tapos i-share ulit ang kanta.', // TODO owner check
            'church' => 'Mga kanta ng church', // TODO owner check
            'church_choose' => 'Pumili ng kanta ng church', // TODO owner check
            'church_load' => 'I-load', // TODO owner check
            'church_loading' => 'Nilo-load ang :count track (:mb MB)...', // TODO owner check
            'church_loading_one' => 'Nilo-load ang kanta (:mb MB)...', // TODO owner check
            'church_ready' => 'Handa na: :title, :count track, bawat isa sa sariling channel. I-tap ang Play song.', // TODO owner check
            'church_playing' => 'Tumutugtog ang :title sa :count channel. I-tap ang SOLO sa isang channel para marinig ito nang mag-isa, tapos ayusin gamit ang knobs at fader nito.', // TODO owner check
            'church_failed' => 'Hindi ma-load ang kantang ito. Tingnan ang internet mo at subukan ulit.', // TODO owner check
            'church_too_big' => 'Masyadong marami at mahahaba ang track ng kantang ito para sa device na ito. Subukan sa computer.', // TODO owner check
        ],
    ],
];
