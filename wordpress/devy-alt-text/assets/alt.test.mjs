import { test } from "node:test";
import assert from "node:assert/strict";
import { buildAlt } from "./alt.js";

test("drops filler and the trailing period, prefixes the title", () => {
  assert.equal(buildAlt("A picture of a vase with a black background.", "Ceramic Vase"), "Ceramic Vase: a vase with a black background");
  assert.equal(buildAlt("A silver watch with a white face.", ""), "A silver watch with a white face");
});

test("falls back to the title and caps the length at a word", () => {
  assert.equal(buildAlt("  ", "Blue Mug"), "Blue Mug");
  const long = buildAlt("A red backpack ".repeat(20), "Bag");
  assert.ok(long.length <= 125 && !long.endsWith(" "));
});
