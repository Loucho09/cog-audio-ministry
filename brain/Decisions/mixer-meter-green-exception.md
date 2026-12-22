# Mixer meter green exception
Date: 2026-12-22
Status: decided (owner), built in commit cebe0962 (PR #102, open, not merged)

## Decision
- The mixer simulator's vertical strip meters (channel strips and Main LR) may be green up to 70%, yellow 70-90%, red above 90% (above -6 dBFS). Hard stops, no blending.
- Why: the owner asked for meters that look like real desk meters.
- Scope: mixer strip meters only ([[virtual-basic-training]] free-play mixer and the guided lessons that share its partial).
- Everywhere else the no-green rule stands, see [[console-hero-color-exception]]. The small horizontal meters (screen tiles, SENDS and MAIN pages) stay blue with a red top.
- The no-green rule is also restated in the header comment of `resources/css/mixer.css`.

Related: [[console-hero-color-exception]], [[virtual-basic-training]], [[mixer-song-sources]]
