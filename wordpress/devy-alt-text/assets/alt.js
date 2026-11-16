// Turns a model caption plus the image's page title into alt text.
const MAX = 125; // screen readers handle short alt text best

const FILLER = /^(an? )?(picture|photo|image|close-up) of /i;

/** @param {string} caption @param {string} title */
export function buildAlt(caption, title) {
  let text = caption.trim().replace(/\s+/g, " ").replace(FILLER, "").replace(/\.$/, "");
  if (!text) return title.trim();
  text = text[0].toUpperCase() + text.slice(1);
  if (title.trim()) text = `${title.trim()}: ${text[0].toLowerCase()}${text.slice(1)}`;
  if (text.length <= MAX) return text;
  const cut = text.slice(0, MAX + 1);
  return cut.slice(0, cut.lastIndexOf(" ")).replace(/[,;:]$/, "");
}
