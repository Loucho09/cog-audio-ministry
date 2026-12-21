<?php

// Virtual basic training (brain/Features/virtual-basic-training.md). Lessons live in code: key => minutes.
// Titles, steps and questions are in lang/en/training.php; each lesson has resources/views/training/lessons/<key>.blade.php.
return [
    // A score at or above this marks a lesson done. TODO review: confirm with the Audio Head.
    'pass_mark' => 60,

    'lessons' => [
        'feedback' => ['minutes' => 5],
        'gain' => ['minutes' => 5],
        'mic' => ['minutes' => 4],
        'mute' => ['minutes' => 4],
        'signal-flow' => ['minutes' => 5],
        'eq' => ['minutes' => 6],
        'parametric-eq' => ['minutes' => 8], // a guided lesson: its page is training.guide (see 'guides')
        // Slice 5a guided lessons, added after the v1 ones so existing lesson numbers and progress stay as they are.
        'mixer-basics' => ['minutes' => 6],
        'gain-staging' => ['minutes' => 6],
        'feedback-killer' => ['minutes' => 8],
    ],

    // Guided lessons on the mixer simulator (resources/js/training/guide/engine.js). Each key is also a lesson above.
    // Text comes from lang training.guides.<key>: steps.<id>.say|why|hint, wrong.<say>. `target` = a data-ctl on the
    // mixer (or guide.ack, the coach panel button). `expect` / `when` are engine predicates (see engine.js).
    // `setup` = mixer values set at the start, so every step needs a real action. `rest` = a drag passes only once it is
    // let go in range (a sweep through the range and out again does not). TODO review: targets with the Audio Head.
    'guides' => [
        'parametric-eq' => [
            'channel' => 4, // Pulpit (simulator_channels)
            'setup' => ['ch4.eq.on' => false],
            'wrong' => [
                ['when' => ['type' => 'allOf', 'of' => [['type' => 'select'], ['type' => 'not', 'of' => ['type' => 'select', 'channel' => 4]]]], 'say' => 'stay_channel'],
            ],
            'steps' => [
                ['id' => 'select', 'target' => 'ch4.select', 'expect' => ['type' => 'select', 'channel' => 4]],
                ['id' => 'screen', 'target' => 'screen.eq', 'expect' => ['type' => 'screen', 'tab' => 'eq'], 'wrong' => [
                    ['when' => ['type' => 'screen'], 'say' => 'wrong_tab'],
                ]],
                ['id' => 'enable', 'target' => 'ch4.eq.on', 'expect' => ['type' => 'param', 'path' => 'ch4.eq.on', 'equals' => true], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band'], 'say' => 'eq_off'],
                ]],
                ['id' => 'low', 'target' => 'ch4.eq.band1.gain', 'expect' => ['type' => 'param', 'path' => 'ch4.eq.band1.gain', 'range' => [-12, -3]], 'wrong' => [
                    ['when' => ['type' => 'param', 'path' => 'ch4.eq.band1.gain', 'range' => [-15, -12.5]], 'say' => 'too_much_cut'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band1\.gain$', 'direction' => 'boost'], 'say' => 'low_boost'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band[234]\.'], 'say' => 'low_band'],
                ]],
                ['id' => 'mid', 'target' => 'ch4.eq.band2.gain', 'expect' => ['type' => 'param', 'path' => 'ch4.eq.band2.gain', 'range' => [-9, -2]], 'wrong' => [
                    ['when' => ['type' => 'param', 'path' => 'ch4.eq.band2.gain', 'range' => [-15, -9.5]], 'say' => 'too_much_cut'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band2\.gain$', 'direction' => 'boost'], 'say' => 'mid_boost'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band[34]\.'], 'say' => 'mid_band'],
                ]],
                ['id' => 'high', 'target' => 'ch4.eq.band4.gain', 'expect' => ['type' => 'param', 'path' => 'ch4.eq.band4.gain', 'range' => [1, 6]], 'wrong' => [
                    ['when' => ['type' => 'param', 'path' => 'ch4.eq.band4.gain', 'range' => [6.5, 15]], 'say' => 'high_too_much'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band4\.gain$', 'direction' => 'cut'], 'say' => 'high_cut'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band[12]\.'], 'say' => 'high_band'],
                ]],
                ['id' => 'review', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                // Practical: a boomy ring around 250 Hz. Lo-mid starts flat again; passes near 250 Hz and cut by 4 dB or more.
                ['id' => 'practice', 'target' => 'ch4.eq.band2.freq', 'setup' => ['ch4.eq.band2.gain' => 0, 'ch4.eq.band2.freq' => 400], 'expect' => ['type' => 'allOf', 'of' => [
                    ['type' => 'param', 'path' => 'ch4.eq.band2.freq', 'range' => [200, 320]],
                    ['type' => 'param', 'path' => 'ch4.eq.band2.gain', 'range' => [-15, -4]],
                ]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band2\.gain$', 'direction' => 'boost'], 'say' => 'ring_boost'],
                ]],
            ],
        ],

        // Faders, mute, solo and the main mix on the Pulpit channel. Practical: only the Pulpit is heard in the room.
        'mixer-basics' => [
            'channel' => 4,
            'steps' => [
                ['id' => 'select', 'target' => 'ch4.select', 'expect' => ['type' => 'select', 'channel' => 4], 'wrong' => [
                    ['when' => ['type' => 'select'], 'say' => 'stay_channel'],
                ]],
                ['id' => 'fader', 'target' => 'ch4.fader', 'rest' => true, 'expect' => ['type' => 'param', 'path' => 'ch4.fader', 'range' => [-2, 2]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.gain$'], 'say' => 'gain_not_fader'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch(?!4\.)\d+\.fader$'], 'say' => 'other_fader'],
                    ['when' => ['type' => 'param', 'path' => 'ch4.fader', 'range' => [2.1, 10]], 'say' => 'fader_too_high'],
                ]],
                ['id' => 'mute', 'target' => 'ch4.mute', 'expect' => ['type' => 'param', 'path' => 'ch4.mute', 'equals' => true], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.solo$'], 'say' => 'solo_not_mute'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch(?!4\.)\d+\.mute$'], 'say' => 'other_mute'],
                ]],
                ['id' => 'unmute', 'target' => 'ch4.mute', 'expect' => ['type' => 'param', 'path' => 'ch4.mute', 'equals' => false], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch(?!4\.)\d+\.mute$'], 'say' => 'other_mute'],
                ]],
                ['id' => 'solo', 'target' => 'ch4.solo', 'expect' => ['type' => 'param', 'path' => 'ch4.solo', 'equals' => true], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.mute$'], 'say' => 'mute_not_solo'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch(?!4\.)\d+\.solo$', 'direction' => 'boost'], 'say' => 'other_solo'],
                ]],
                ['id' => 'clear', 'target' => 'solo.clear', 'expect' => ['type' => 'param', 'path' => 'ch4.solo', 'equals' => false], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.mute$'], 'say' => 'mute_not_solo'],
                ]],
                ['id' => 'main', 'target' => 'main.fader', 'rest' => true, 'expect' => ['type' => 'param', 'path' => 'main.fader', 'range' => [-10, -3]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch\d+\.fader$'], 'say' => 'channel_not_main'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^main\.mute$', 'direction' => 'boost'], 'say' => 'main_mute'],
                ]],
                ['id' => 'review', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                // Practical: Vox 1 left soloed, Vox 1 and Choir open, Pulpit muted. Passes when only the Pulpit is heard.
                ['id' => 'practice', 'target' => 'ch4.mute',
                    'setup' => ['ch1.solo' => true, 'ch4.mute' => true] + array_fill_keys(array_map(fn (int $n) => "ch{$n}.mute", [2, 3, ...range(6, 16)]), true),
                    'expect' => ['type' => 'heard', 'channels' => [4]], 'wrong' => [
                        ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch\d+\.solo$', 'direction' => 'boost'], 'say' => 'solo_for_room'],
                        ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch(?!4\.)\d+\.mute$', 'direction' => 'cut'], 'say' => 'other_open'],
                        ['when' => ['type' => 'paramChange', 'pathMatch' => '^main\.mute$', 'direction' => 'boost'], 'say' => 'main_mute'],
                    ]],
            ],
        ],

        // Gain staging on the input meter. meterPeak = the channel's input meter peak in dBFS, held for a second.
        // TODO review: the safe zone (peaks between -18 and -6 dBFS) is a common rule of thumb, to be confirmed.
        'gain-staging' => [
            'channel' => 4,
            'setup' => ['ch4.gain' => 12], // Pulpit (speech) peaks near -26 dBFS: too quiet
            'steps' => [
                ['id' => 'select', 'target' => 'ch4.select', 'expect' => ['type' => 'select', 'channel' => 4], 'wrong' => [
                    ['when' => ['type' => 'select'], 'say' => 'stay_channel'],
                ]],
                ['id' => 'screen', 'target' => 'screen.config', 'expect' => ['type' => 'screen', 'tab' => 'config'], 'wrong' => [
                    ['when' => ['type' => 'screen'], 'say' => 'wrong_tab'],
                ]],
                ['id' => 'watch', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                ['id' => 'set', 'target' => 'ch4.gain', 'expect' => ['type' => 'meterPeak', 'channel' => 4, 'range' => [-18, -6], 'settle' => ['ch4.gain' => 26]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.fader$'], 'say' => 'fader_not_gain'],
                    ['when' => ['type' => 'meterPeak', 'channel' => 4, 'range' => [-5.9, 40]], 'say' => 'too_hot'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'select'], ['type' => 'not', 'of' => ['type' => 'select', 'channel' => 4]]]], 'say' => 'stay_channel'],
                ]],
                ['id' => 'level', 'target' => 'ch4.fader', 'rest' => true, 'expect' => ['type' => 'param', 'path' => 'ch4.fader', 'range' => [-3, 3]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.gain$'], 'say' => 'gain_for_level'],
                ]],
                // Someone steps close to the mic: the channel now clips (peaks near +6 dBFS).
                ['id' => 'hot', 'target' => 'ch4.gain', 'setup' => ['ch4.gain' => 44], 'expect' => ['type' => 'meterPeak', 'channel' => 4, 'range' => [-18, -6], 'settle' => ['ch4.gain' => 26]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.fader$', 'direction' => 'cut'], 'say' => 'fader_wont_fix'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'select'], ['type' => 'not', 'of' => ['type' => 'select', 'channel' => 4]]]], 'say' => 'stay_channel'],
                ]],
                ['id' => 'review', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                // Practical: Vox 1 (vocal) clips, peaks near +6 dBFS. The member finds it and brings it into the safe zone.
                ['id' => 'practice', 'target' => 'ch1.gain', 'setup' => ['ch1.gain' => 46], 'expect' => ['type' => 'meterPeak', 'channel' => 1, 'range' => [-18, -6]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch1\.fader$', 'direction' => 'cut'], 'say' => 'fader_wont_fix'],
                ]],
            ],
        ],

        // Simulated feedback (model ch<N>.ring, see dsp.js ringLoopDb): the ring stops once a narrow EQ cut sits on it.
        // TODO review: ring frequencies, the narrow Q (5 or more) and the cut depth (6 dB or more) with the Audio Head.
        'feedback-killer' => [
            'channel' => 4,
            'setup' => ['ch4.fader' => 0, 'ch4.ring' => 1250],
            'wrong' => [
                ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.(fader|gain)$', 'direction' => 'cut'], 'say' => 'level_only'],
                ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.mute$', 'direction' => 'boost'], 'say' => 'mute_only'],
            ],
            'steps' => [
                ['id' => 'hear', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                ['id' => 'select', 'target' => 'ch4.select', 'expect' => ['type' => 'select', 'channel' => 4], 'wrong' => [
                    ['when' => ['type' => 'select'], 'say' => 'stay_channel'],
                ]],
                ['id' => 'screen', 'target' => 'screen.eq', 'expect' => ['type' => 'screen', 'tab' => 'eq'], 'wrong' => [
                    ['when' => ['type' => 'screen'], 'say' => 'wrong_tab'],
                ]],
                ['id' => 'narrow', 'target' => 'ch4.eq.band3.q', 'expect' => ['type' => 'param', 'path' => 'ch4.eq.band3.q', 'range' => [5, 10]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.q$', 'direction' => 'cut'], 'say' => 'q_wider'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.(gain|freq)$'], 'say' => 'narrow_first'],
                ]],
                ['id' => 'find', 'target' => 'ch4.eq.band3.freq', 'rest' => true, 'expect' => ['type' => 'param', 'path' => 'ch4.eq.band3.freq', 'range' => [1190, 1310]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.gain$', 'direction' => 'boost'], 'say' => 'boost_ring'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band[124]\.'], 'say' => 'other_band'],
                ]],
                ['id' => 'cut', 'target' => 'ch4.eq.band3.gain', 'rest' => true, 'expect' => ['type' => 'allOf', 'of' => [
                    ['type' => 'param', 'path' => 'ch4.eq.band3.gain', 'range' => [-15, -6]],
                    ['type' => 'param', 'path' => 'ch4.eq.band3.freq', 'range' => [1125, 1375]],
                    ['type' => 'param', 'path' => 'ch4.eq.band3.q', 'range' => [5, 10]],
                    ['type' => 'ring', 'channel' => 4, 'on' => false],
                ]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.gain$', 'direction' => 'boost'], 'say' => 'boost_ring'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.freq$'], ['type' => 'not', 'of' => ['type' => 'param', 'path' => 'ch4.eq.band3.freq', 'range' => [1125, 1375]]]]], 'say' => 'wrong_freq'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.(q|gain)$'], ['type' => 'param', 'path' => 'ch4.eq.band3.q', 'range' => [0.3, 4.9]], ['type' => 'param', 'path' => 'ch4.eq.band3.gain', 'range' => [-15, -0.5]]]], 'say' => 'wide_q'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band3\.gain$', 'direction' => 'cut'], ['type' => 'param', 'path' => 'ch4.eq.band3.gain', 'range' => [-15, -6]], ['type' => 'ring', 'channel' => 4]]], 'say' => 'still_ringing'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch4\.eq\.band[124]\.'], 'say' => 'other_band'],
                ]],
                ['id' => 'review', 'target' => 'guide.ack', 'expect' => ['type' => 'ack']],
                // Practical: Vox 1 rings at another pitch. A narrow cut of 6 dB or more on Lo-mid or Hi-mid, and the ring stops.
                ['id' => 'practice', 'target' => 'ch1.eq.band2.freq', 'rest' => true, 'setup' => ['ch1.fader' => 0, 'ch1.ring' => 630], 'expect' => ['type' => 'allOf', 'of' => [
                    ['type' => 'ring', 'channel' => 1, 'on' => false],
                    ['type' => 'anyOf', 'of' => [
                        ['type' => 'allOf', 'of' => [
                            ['type' => 'param', 'path' => 'ch1.eq.band2.gain', 'range' => [-15, -6]],
                            ['type' => 'param', 'path' => 'ch1.eq.band2.freq', 'range' => [567, 693]],
                            ['type' => 'param', 'path' => 'ch1.eq.band2.q', 'range' => [5, 10]],
                        ]],
                        ['type' => 'allOf', 'of' => [
                            ['type' => 'param', 'path' => 'ch1.eq.band3.gain', 'range' => [-15, -6]],
                            ['type' => 'param', 'path' => 'ch1.eq.band3.freq', 'range' => [567, 693]],
                            ['type' => 'param', 'path' => 'ch1.eq.band3.q', 'range' => [5, 10]],
                        ]],
                    ]],
                ]], 'wrong' => [
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch1\.(fader|gain)$', 'direction' => 'cut'], 'say' => 'level_only'],
                    ['when' => ['type' => 'paramChange', 'pathMatch' => '^ch1\.mute$', 'direction' => 'boost'], 'say' => 'mute_only'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'paramChange', 'pathMatch' => '^ch1\.eq\.band2\.(q|gain)$'], ['type' => 'param', 'path' => 'ch1.eq.band2.q', 'range' => [0.3, 4.9]], ['type' => 'param', 'path' => 'ch1.eq.band2.gain', 'range' => [-15, -3]]]], 'say' => 'wide_q'],
                    ['when' => ['type' => 'allOf', 'of' => [['type' => 'paramChange', 'pathMatch' => '^ch1\.eq\.band3\.(q|gain)$'], ['type' => 'param', 'path' => 'ch1.eq.band3.q', 'range' => [0.3, 4.9]], ['type' => 'param', 'path' => 'ch1.eq.band3.gain', 'range' => [-15, -3]]]], 'say' => 'wide_q'],
                ]],
            ],
        ],
    ],

    // Mixer simulator (/training/simulator): one row per channel strip. source = a simulated sound in
    // resources/js/training/mixer/dsp.js (SOURCES); color = the scribble strip; names in lang training.simulator.channels.
    'simulator_channels' => [
        'vox1' => ['source' => 'vocal', 'color' => 'cyan'],
        'vox2' => ['source' => 'vocal', 'color' => 'cyan'],
        'vox3' => ['source' => 'vocal', 'color' => 'cyan'],
        'pulpit' => ['source' => 'speech', 'color' => 'white'],
        'choir' => ['source' => 'choir', 'color' => 'cyan'],
        'acgtr' => ['source' => 'guitar', 'color' => 'amber'],
        'elgtr' => ['source' => 'egtr', 'color' => 'amber'],
        'bass' => ['source' => 'bass', 'color' => 'amber'],
        'keys' => ['source' => 'keys', 'color' => 'magenta'],
        'kick' => ['source' => 'kick', 'color' => 'red'],
        'snare' => ['source' => 'snare', 'color' => 'red'],
        'hat' => ['source' => 'hat', 'color' => 'red'],
        'oh' => ['source' => 'overhead', 'color' => 'red'],
        'track' => ['source' => 'playback', 'color' => 'blue'],
        'laptop' => ['source' => 'playback', 'color' => 'blue'],
        'room' => ['source' => 'room', 'color' => 'white'],
    ],

    // Badges on the /training dashboard, worked out from progress (TrainingLessons::dashboard, no table).
    // type: orientation (passed) | lesson (key done) | lessons (count done, or 'all') | score (any lesson best score >= min).
    // Text in lang training.achievements.<key>. TODO review: names and choice of badges with the Audio Head.
    'achievements' => [
        'orientation' => ['type' => 'orientation'],
        'first-lesson' => ['type' => 'lessons', 'count' => 1],
        'gain-control' => ['type' => 'lesson', 'key' => 'gain-staging'],
        'feedback-fighter' => ['type' => 'lesson', 'key' => 'feedback-killer'],
        'mixer-ready' => ['type' => 'lesson', 'key' => 'mixer-basics'],
        'eq-shaper' => ['type' => 'lesson', 'key' => 'parametric-eq'],
        'all-lessons' => ['type' => 'lessons', 'count' => 'all'],
        'perfect' => ['type' => 'score', 'min' => 100],
    ],

    // Listed on /training only, no page yet.
    'coming_soon' => ['monitors', 'in-ear', 'livestream', 'recording'],

    // Stage 1 orientation: every member reads all sections and passes the quiz before the lessons open.
    // TODO review: pass mark to be confirmed with the Audio Head.
    'orientation_pass' => 70,

    // Letter => section key. Text lives in lang/en/training.php under orientation.sections.
    'orientation_sections' => [
        'a' => 'intro',
        'b' => 'equipment',
        'c' => 'audio-basics',
        'd' => 'safety',
        'e' => 'platform',
        'f' => 'guidelines',
    ],

    // Right option index per question; question text is in lang/en/training.php (orientation.quiz). Never sent to the browser.
    'orientation_quiz' => [0, 1, 1, 0, 2],
];
