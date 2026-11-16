// Media > Devy Alt Text: writes alt text with Florence-2 running in this browser.
// Images never leave the site; only the model weights are downloaded (once, then cached).
import { env, Florence2ForConditionalGeneration, AutoProcessor, RawImage } from "./vendor/transformers.bundle.mjs";
import { buildAlt } from "./alt.js";

const MODEL = "onnx-community/Florence-2-base-ft";
const TASK = "<CAPTION>";
env.allowLocalModels = false;
env.backends.onnx.wasm.wasmPaths = new URL("./vendor/", import.meta.url).href;

const root = document.getElementById("devy-alt-text");
const status = root.querySelector("[data-status]");
const rows = [...root.querySelectorAll("tr[data-id]")];
const generateBtn = root.querySelector("[data-generate]");
const saveBtn = root.querySelector("[data-save]");
const say = (msg) => (status.textContent = msg);

let model, processor;

generateBtn.addEventListener("click", async () => {
  generateBtn.disabled = true;
  try {
    if (!model) {
      say("Downloading the AI model (about 260 MB, once per browser)…");
      model = await Florence2ForConditionalGeneration.from_pretrained(MODEL, { dtype: "q8" });
      processor = await AutoProcessor.from_pretrained(MODEL);
    }
    for (const [i, row] of rows.entries()) {
      const input = row.querySelector("input");
      if (input.value.trim()) continue; // keep what the user typed
      say(`Writing alt text ${i + 1} of ${rows.length}…`);
      const image = await RawImage.fromURL(row.dataset.url);
      const inputs = await processor(image, processor.construct_prompts(TASK));
      const ids = await model.generate({ ...inputs, max_new_tokens: 40 });
      const text = processor.batch_decode(ids, { skip_special_tokens: false })[0];
      input.value = buildAlt(processor.post_process_generation(text, TASK, image.size)[TASK], row.dataset.title);
    }
    say("Done. Check the suggestions, then save.");
    saveBtn.disabled = false;
  } catch (error) {
    console.error(error);
    say(`Could not run the model in this browser: ${error.message}`);
  } finally {
    generateBtn.disabled = false;
  }
});

saveBtn.addEventListener("click", async () => {
  saveBtn.disabled = true;
  let saved = 0;
  for (const row of rows) {
    const alt = row.querySelector("input").value.trim();
    if (!alt) continue;
    const res = await fetch(`${root.dataset.rest}wp/v2/media/${row.dataset.id}`, {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-WP-Nonce": root.dataset.nonce },
      body: JSON.stringify({ alt_text: alt }),
    });
    if (res.ok) {
      saved++;
      row.remove();
    }
  }
  say(`Saved alt text for ${saved} image(s).`);
  saveBtn.disabled = false;
});
