import { test } from "node:test";
import assert from "node:assert/strict";
import { rosterPicker } from "../../resources/js/roster-board.js";

const config = { spots: 2, t: { pick: "Pick someone", addOne: "Add :name", addMany: "Add :count people" } };
// The keys of <x-sheet>'s Alpine data (resources/js/sheet.js). The picker sits inside the sheet, so a key with the same name hides the
// sheet's one: an "open" here made the X button clear the picker instead of closing the sheet.
const SHEET_KEYS = ["open", "from", "lock", "settling", "panel", "show", "hide", "trap"];

test("the picker never shadows the sheet it sits in, so its X closes the sheet", () => {
    const keys = Object.keys(rosterPicker(config));
    assert.deepEqual(keys.filter((key) => SHEET_KEYS.includes(key)), []);
});

test("the picker is full once the open spots are picked", () => {
    const picker = rosterPicker(config);
    assert.equal(picker.full, false);
    picker.picked = [{ id: 1, name: "Ana" }];
    assert.equal(picker.full, false);
    picker.picked = [{ id: 1, name: "Ana" }, { id: 2, name: "Ben" }];
    assert.equal(picker.full, true);
});
